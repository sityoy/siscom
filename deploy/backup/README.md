# Backup data PT SITYOY IT SOLUTIONS

Gunakan satu layanan backup pada VPS yang menjalankan aplikasi. GitHub menyimpan kode. Backup produksi disimpan sebagai arsip terenkripsi di `/var/backups/sis-data`.

| Aplikasi | Sumber database | Berkas pemulihan yang ikut dicadangkan |
| --- | --- | --- |
| SISCOM | Koneksi bawaan Laravel di `/var/www/siscom` | `.env`, `storage/app` dan `public/uploads` jika tersedia |
| Portal | Koneksi bawaan Laravel di `/var/www/sityoyitsolutions` | `.env`, `storage/app` dan `public/uploads` jika tersedia |
| UJIANSMK | Koneksi bawaan Laravel di `/var/www/ujiansmk` | `.env`, `storage/app` dan `public/uploads` jika tersedia |
| CBT Sekolah | Satu arsip SQL per identitas NPSN yang disimpan provisioner | `/var/lib/sis-cbt` dan konfigurasi `/etc/sis-cbt/provision.ini` |

Koneksi Laravel dibaca dengan akun deploy. Pada VPS ini, backup MySQL/MariaDB menggunakan autentikasi administrator lokal melalui Unix socket. SQLite berbasis berkas menggunakan API backup SQLite. Jadwalkan di luar waktu ujian dan perubahan struktur database. Dump SQL menyertakan objek aplikasi seperti trigger, routine, dan event. Akun SQL dan hak akses perlu dibuat kembali ketika pindah server.

Unggahan yang berada di layanan eksternal atau ditautkan ke direktori di luar sumber di atas perlu dicadangkan di tempat penyimpanannya. Layanan ini mengambil database dan berkas secara berurutan. Untuk salinan yang harus konsisten lintas aplikasi, ambil backup ketika aktivitas penulisan dihentikan.

## Pemasangan satu kali

1. Di komputer yang Bapak kuasai, pasang `age`. Buat pasangan kunci dan simpan salinan kunci privat di tempat yang aman dan terpisah dari VPS.

   ~~~bash
   age-keygen -o sis-data-private.agekey
   age-keygen -y sis-data-private.agekey > sis-data-public.txt
   ~~~

   Kirim hanya `sis-data-public.txt` ke direktori home akun `siscom` di VPS, misalnya melalui SFTP. Kunci privat diperlukan untuk membaca arsip. Simpan kunci lama selama masih menyimpan arsip yang dibuat dengan kunci tersebut.

2. Di VPS, jalankan sebagai akun deploy. Gunakan program dump dari keluarga yang sama dengan server MySQL atau MariaDB yang berjalan. Jika sudah tersedia dari instalasi database, cukup tambahkan `age`. Skrip membutuhkan Python 3.11 atau lebih baru.

   ~~~bash
   (
     set -e
     sudo apt-get install age
     cd /var/www/siscom
     test "$(git branch --show-current)" = master
     git pull --ff-only origin master
     sudo bash deploy/backup/install.sh "$HOME/sis-data-public.txt"
   )
   ~~~

   Pemasang menjalankan backup pertama dan mengaktifkan jadwal pada pukul **02.30 WIB** setelah semua sumber berhasil diproses. Backup pertama dapat berlangsung beberapa menit. Jika checkout Git tidak bisa maju, simpan perubahan lokal dan selesaikan konflik sesuai prosedur deploy yang biasa.

3. Periksa hasil dan jadwal.

   ~~~bash
   sudo systemctl list-timers sis-data-backup.timer --no-pager
   sudo journalctl -u sis-data-backup.service -n 60 --no-pager
   sudo du -h --max-depth=1 /var/backups/sis-data
   ~~~

   Jika letak aplikasi, akun deploy, program PHP CLI atau socket berbeda, sesuaikan `/etc/sis-data-backup/config.json`, lalu ulangi perintah pemasangan. Jika aplikasi berada pada VPS yang berbeda, gunakan konfigurasi yang sesuai per VPS. Jalankan backup manual sebelum migrasi yang penting dan periksa bahwa hasilnya sukses.

## Backup manual dan salinan kedua

Backup semua aplikasi dengan `sudo systemctl start sis-data-backup.service`. Untuk satu aplikasi, jalankan perintah berikut dengan nama `siscom`, `portal`, `ujiansmk`, atau `cbt-sekolah`.

~~~bash
sudo python3 /usr/local/lib/sis-data-backup/backup.py siscom
~~~

Tujuh snapshot berhasil terakhir disimpan untuk setiap aplikasi. Direktori yang namanya dimulai dengan `.pending-` merupakan hasil yang belum selesai. Gunakan direktori snapshot bernama waktu UTC yang sudah memiliki `SHA256SUMS`.

Simpan salinan di luar VPS. Direktori backup dapat dibaca oleh root. Untuk mengunduh melalui SFTP sebagai akun deploy, buat paket sementara di direktori home. Ganti nilai `snapshot` dengan nama direktori sukses dari jurnal.

~~~bash
umask 077
snapshot='GANTI-DENGAN-NAMA-SNAPSHOT'
sudo tar -C /var/backups/sis-data/siscom -cf - "$snapshot" > "$HOME/siscom-${snapshot}.tar"
~~~

Unduh paket, ekstrak, verifikasi checksum pada salinan kedua, lalu hapus paket sementara dari direktori home VPS. Ulangi untuk aplikasi lainnya.

Jika sudah memiliki penyimpanan kedua yang terpasang sebagai mount berbeda, isi `offsite_mount` di konfigurasi dengan path mount tersebut. Layanan akan menyalin arsip terenkripsi ke subdirektori `sis-data` dan memeriksa checksum. Jika mount hilang, arsip lokal tetap ditulis dan kegagalan salinan kedua dicatat. Atur kapasitas dan retensi lokasi kedua sesuai kebijakan perusahaan. Selama `offsite_mount` kosong, salinan kedua perlu disalin terpisah.

## Uji pemulihan di staging

Lakukan di mesin uji. Pilih snapshot dengan tanggal yang diinginkan dan salin direktori lengkap. Verifikasi hash dan integritas arsip sebelum impor.

~~~bash
sha256sum -c SHA256SUMS
set -o pipefail
age -d -i /lokasi-aman/sis-data-private.agekey db.sql.gz.age | gzip -t
~~~

Buat database staging kosong. Contoh untuk MariaDB, memakai klien dengan versi yang kompatibel dengan pembuat dump. Untuk MySQL, gunakan perintah `mysql` yang sesuai.

~~~bash
(
  set -euo pipefail
  sha256sum -c SHA256SUMS
  age -d -i /lokasi-aman/sis-data-private.agekey db.sql.gz.age | gzip -t
  sudo mariadb -e 'CREATE DATABASE restore_siscom_uji CHARACTER SET utf8mb4'
  age -d -i /lokasi-aman/sis-data-private.agekey db.sql.gz.age | gzip -dc | sudo mariadb restore_siscom_uji
  sudo mariadb restore_siscom_uji -e 'SHOW TABLES'
)
~~~

Untuk SQLite, dekripsi `db.sqlite.gz.age` ke berkas baru di staging dan jalankan `PRAGMA quick_check;`. Untuk satu sekolah, gunakan `tenants/<npsn>/db.sql.gz.age` dan identitas serta unggahan sekolah tersebut dari `tenant-files.tar.gz.age`. Dekripsi arsip berkas ke direktori staging dengan izin terbatas. Konfigurasi aplikasi asli mengandung kredensial dan APP_KEY. Pertahankan kunci untuk pengujian data terenkripsi, lalu arahkan koneksi, kirim email, WhatsApp, antrean, dan timer ke konfigurasi uji sebelum aplikasi dijalankan.

Cek jumlah baris tabel penting dan buka beberapa data representatif. Untuk CBT, verifikasi sekolah, peserta, soal, hasil ujian, dan lampiran. Untuk pemulihan CBT lintas database, hentikan sementara `sis-cbt-provision.timer` dan tunggu proses provisioner yang sedang aktif selesai sebelum melakukan pemulihan pada server tujuan. Uji pemulihan di staging sebelum menjadwalkan pemulihan produksi.
