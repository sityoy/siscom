#!/usr/bin/env bash
set -euo pipefail

if [[ $EUID != 0 || $# != 1 ]]; then
    echo "Pemakaian: sudo bash deploy/backup/install.sh /path/kunci-publik.txt" >&2
    exit 1
fi

backup_package="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
recipient_file="$1"

for tool in age python3 gzip sha256sum tar runuser systemctl; do
    command -v "$tool" >/dev/null || { echo "Program diperlukan: $tool" >&2; exit 1; }
done

if [[ ! -r "$recipient_file" ]] || ! grep -Eq '^age1[a-z0-9]+$' "$recipient_file" ||
   grep -q 'AGE-SECRET-KEY' "$recipient_file"; then
    echo "Pilih berkas yang berisi kunci publik age1..., dibuat dengan age-keygen -y." >&2
    exit 1
fi

age --recipients-file "$recipient_file" </dev/null >/dev/null

if [[ -e /etc/sis-data-backup/recipient.txt ]] &&
   ! cmp -s "$recipient_file" /etc/sis-data-backup/recipient.txt; then
    echo "Kunci backup sudah diatur. Gunakan file publik yang sama untuk pemasangan ulang." >&2
    exit 1
fi

install -d -m 0755 /usr/local/lib/sis-data-backup
install -d -m 0700 /etc/sis-data-backup /var/backups/sis-data
install -m 0755 "$backup_package/backup.py" /usr/local/lib/sis-data-backup/
install -m 0644 "$backup_package/database.php" /usr/local/lib/sis-data-backup/
install -m 0644 "$backup_package"/sis-data-backup.{service,timer} /etc/systemd/system/

if [[ ! -e /etc/sis-data-backup/config.json ]]; then
    install -m 0600 "$backup_package/config.example.json" /etc/sis-data-backup/config.json
fi

if [[ ! -e /etc/sis-data-backup/recipient.txt ]]; then
    install -m 0600 "$recipient_file" /etc/sis-data-backup/recipient.txt
fi

systemctl daemon-reload
systemctl start sis-data-backup.service
systemctl enable --now sis-data-backup.timer
systemctl list-timers sis-data-backup.timer --no-pager
