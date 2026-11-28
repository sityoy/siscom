#!/usr/bin/env python3
import argparse
from contextlib import closing
from datetime import datetime, timezone
import fcntl
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import shutil
import sqlite3
import subprocess
import sys
from tempfile import TemporaryDirectory


CONFIG = Path("/etc/sis-data-backup/config.json")
SNAPSHOT = re.compile(r"[0-9]{8}T[0-9]{12}Z")
SCHEMA = re.compile(r"[A-Za-z0-9_][A-Za-z0-9_-]{0,63}")
TENANT = re.compile(r"[a-z0-9]{8}")
APP_NAME = re.compile(r"[a-z0-9][a-z0-9-]{0,39}")
APP_DIRECTORIES = ("storage/app", "public/uploads")
TAR_EXCLUDES = ("./.provision.lock", "storage/app/backups", "*/storage/framework",
                "*/storage/logs", "*/storage/app/backups")


class BackupError(Exception):
    pass


def run(*command, **options):
    return subprocess.run(command, check=True, **options)


def encrypt(stream, target, recipient):
    run("age", "--recipients-file", str(recipient), "--output", str(target), stdin=stream)


def encrypted_pipeline(command, target, recipient, compress=False):
    with subprocess.Popen(command, stdout=subprocess.PIPE) as source:
        try:
            if compress:
                with subprocess.Popen(["gzip", "-1"], stdin=source.stdout, stdout=subprocess.PIPE) as gzip:
                    source.stdout.close()
                    try:
                        encrypt(gzip.stdout, target, recipient)
                    finally:
                        gzip.stdout.close()
                    if gzip.wait() != 0:
                        raise BackupError("Kompresi backup gagal.")
            else:
                encrypt(source.stdout, target, recipient)
        finally:
            source.stdout.close()
        if source.wait() != 0:
            raise BackupError("Proses pembacaan sumber gagal.")


def mysql_command():
    executable = shutil.which("mariadb-dump") or shutil.which("mysqldump")
    if not executable:
        raise BackupError("Pasang mariadb-dump atau mysqldump yang sesuai dengan server database.")
    version = run(executable, "--version", stdout=subprocess.PIPE, text=True).stdout
    options = [] if "mariadb" in version.lower() else ["--set-gtid-purged=OFF"]
    return [executable, "--no-defaults", "--protocol=socket", "--user=root", "--single-transaction",
            "--quick", "--skip-lock-tables", "--no-tablespaces", "--hex-blob",
            "--routines", "--events", "--triggers", "--no-create-db", *options]


def dump_mysql(database, socket, output, recipient):
    if not SCHEMA.fullmatch(database):
        raise BackupError("Nama skema MySQL tidak didukung.")
    if not Path(socket).is_socket():
        raise BackupError(f"Socket MySQL tidak tersedia di {socket}.")
    encrypted_pipeline([*mysql_command(), f"--socket={socket}", "--", database],
                       output / "db.sql.gz.age", recipient, compress=True)


def dump_sqlite(file, output, recipient):
    source = file.resolve(strict=True)
    with TemporaryDirectory(prefix="sis-sqlite-") as temporary:
        snapshot = Path(temporary) / "snapshot.sqlite"
        with closing(sqlite3.connect(source.as_uri() + "?mode=ro", uri=True)) as original:
            with closing(sqlite3.connect(snapshot)) as copy:
                original.backup(copy)
                if copy.execute("PRAGMA quick_check").fetchall() != [("ok",)]:
                    raise BackupError("Pemeriksaan integritas SQLite gagal.")
        encrypted_pipeline(["cat", str(snapshot)], output / "db.sqlite.gz.age", recipient, compress=True)


def archive_files(root, members, target, recipient):
    exclusions = [f"--exclude={pattern}" for pattern in TAR_EXCLUDES]
    encrypted_pipeline(["tar", "-czf", "-", *exclusions, "-C", str(root), "--", *members], target, recipient)


def laravel_database(root, config):
    if not (root / ".env").is_file() or not (root / "vendor/autoload.php").is_file():
        raise BackupError(f".env atau vendor Laravel tidak tersedia di {root}.")
    deploy_user = config["deploy_user"]
    if not deploy_user or pwd.getpwnam(deploy_user).pw_uid == 0:
        raise BackupError("Gunakan akun deploy biasa untuk membaca konfigurasi Laravel.")
    command = [config["php"], str(Path(__file__).resolve().with_name("database.php")), str(root)]
    if pwd.getpwuid(os.geteuid()).pw_name != deploy_user:
        command = ["runuser", "--user", deploy_user, "--", *command]
    return json.loads(run(*command, stdout=subprocess.PIPE, text=True).stdout)


def backup_laravel(root, output, config, recipient):
    database = laravel_database(root, config)
    driver = database["driver"]
    if driver in {"mysql", "mariadb"}:
        socket = database.get("unix_socket")
        if not socket and (database.get("host") not in {"localhost", "127.0.0.1", "::1"}
                           or str(database.get("port") or 3306) != "3306"):
            raise BackupError("Koneksi aplikasi tidak menunjuk ke MySQL lokal pada port standar atau socket.")
        dump_mysql(database["database"], socket or config["mysql_socket"], output, recipient)
    elif driver == "sqlite":
        dump_sqlite(root / database["database"], output, recipient)
    else:
        raise BackupError("Driver database yang didukung adalah MySQL, MariaDB, dan SQLite.")

    members = [name for name in APP_DIRECTORIES if (root / name).is_dir()]
    # A release may link .env to a shared file. Resolve only that entry.
    env = (root / ".env").resolve(strict=True)
    with env.open("rb") as stream:
        encrypt(stream, output / "app.env.age", recipient)
    if members:
        archive_files(root, members, output / "files.tar.gz.age", recipient)


def backup_cbt(config, output, recipient):
    school = config["cbt_school"]
    root = Path(school["root"])
    provision_config = Path(school["configuration"])
    if not root.is_dir() or not provision_config.is_file():
        raise BackupError("Direktori tenant atau provision.ini CBT Sekolah belum tersedia.")

    with (root / ".provision.lock").open("a") as provision_lock:
        fcntl.flock(provision_lock, fcntl.LOCK_EX)
        for marker in root.glob("*/initialized"):
            if not (marker.parent / "identity.json").is_file():
                raise BackupError(f"Identitas tenant hilang untuk {marker.parent.name}.")
        for identity in sorted(root.glob("*/identity.json")):
            info = json.loads(identity.read_text(encoding="utf-8"))
            npsn = identity.parent.name
            database = info["database"]
            if (not TENANT.fullmatch(npsn) or info["npsn"] != npsn
                    or not re.fullmatch(f"cbt{npsn}[a-f0-9]{{10}}", database)):
                raise BackupError(f"Identitas dan nama database tenant tidak cocok untuk {npsn}.")
            destination = output / "tenants" / npsn
            destination.mkdir(parents=True)
            dump_mysql(database, info.get("socket") or config["mysql_socket"], destination, recipient)
        archive_files(root, ["."], output / "tenant-files.tar.gz.age", recipient)
        with provision_config.open("rb") as stream:
            encrypt(stream, output / "provision.ini.age", recipient)


def compute_hash(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()


def write_checksums(directory):
    archives = sorted(directory.rglob("*.age"))
    if not archives or any(path.stat().st_size == 0 for path in archives):
        raise BackupError("Arsip backup kosong.")
    sums = "".join(f"{compute_hash(path)}  {path.relative_to(directory)}\n" for path in archives)
    (directory / "SHA256SUMS").write_text(sums, encoding="ascii")


def mirror_snapshot(snapshot, mount):
    if not mount.is_mount() or mount.stat().st_dev == snapshot.stat().st_dev:
        raise BackupError("Lokasi salinan kedua harus berupa mount pada penyimpanan berbeda.")
    parent = mount / "sis-data" / snapshot.parent.name
    parent.mkdir(parents=True, exist_ok=True)
    with TemporaryDirectory(prefix=".pending-", dir=parent) as temporary:
        stage = Path(temporary) / "snapshot"
        shutil.copytree(snapshot, stage)
        run("sha256sum", "--check", "--status", "SHA256SUMS", cwd=stage)
        stage.rename(parent / snapshot.name)


def backups(config, selected):
    backup_root = Path(config["backup_root"])
    recipient = Path(config["recipient_file"])
    keep = config["keep_snapshots"]
    apps = config["apps"]
    if (not isinstance(keep, int) or keep < 1 or not apps
            or "cbt-sekolah" in apps or any(not APP_NAME.fullmatch(name) for name in apps)):
        raise BackupError("Periksa nama aplikasi dan jumlah snapshot yang disimpan.")
    names = [*apps, "cbt-sekolah"]
    if selected != "all" and selected not in names:
        raise BackupError(f"Aplikasi tidak dikenal. Pilih dari {', '.join(names)}.")
    if not recipient.is_file() or not shutil.which("age"):
        raise BackupError("Program age atau file kunci publik backup belum tersedia.")

    backup_root.mkdir(parents=True, exist_ok=True)
    if backup_root.stat().st_uid != os.geteuid() or backup_root.stat().st_mode & 0o077:
        raise BackupError("Direktori hasil backup harus dimiliki akun layanan dengan mode 0700.")
    mount = Path(config["offsite_mount"]) if config.get("offsite_mount") else None
    failures = 0
    with (backup_root / ".backup.lock").open("a") as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise BackupError("Proses backup lain sedang berjalan.") from None
        for name in names if selected == "all" else [selected]:
            parent = backup_root / name
            parent.mkdir(exist_ok=True)
            timestamp = datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%S%fZ")
            snapshot = parent / timestamp
            print(f"[{name}] Memulai backup", flush=True)
            try:
                with TemporaryDirectory(prefix=".pending-", dir=parent) as temporary:
                    stage = Path(temporary) / "snapshot"
                    stage.mkdir()
                    if name == "cbt-sekolah":
                        backup_cbt(config, stage, recipient)
                    else:
                        backup_laravel(Path(apps[name]), stage, config, recipient)
                    write_checksums(stage)
                    stage.rename(snapshot)
                print(f"[{name}] Backup lokal siap di {snapshot}", flush=True)

                snapshots = sorted(path for path in parent.iterdir() if path.is_dir() and SNAPSHOT.fullmatch(path.name))
                for expired in snapshots[:-keep]:
                    shutil.rmtree(expired)

                if mount is not None:
                    mirror_snapshot(snapshot, mount)
                    print(f"[{name}] Salinan kedua telah diverifikasi", flush=True)
            except (BackupError, OSError, KeyError, ValueError, TypeError, sqlite3.Error, subprocess.CalledProcessError) as error:
                print(f"[{name}] Gagal: {error}", file=sys.stderr, flush=True)
                failures += 1
    return bool(failures)


def main():
    parser = argparse.ArgumentParser(description="Backup terenkripsi database aplikasi SIS")
    parser.add_argument("app", nargs="?", default="all")
    parser.add_argument("--config", type=Path, default=CONFIG)
    args = parser.parse_args()
    os.umask(0o077)
    try:
        config = json.loads(args.config.read_text(encoding="utf-8"))
        return backups(config, args.app)
    except (BackupError, OSError, KeyError, ValueError, TypeError) as error:
        print(f"Backup gagal: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
