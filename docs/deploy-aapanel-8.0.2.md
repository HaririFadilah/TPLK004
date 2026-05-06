# Dokumentasi Deploy TPLK004 di aaPanel 8.0.2

Dokumen ini menjelaskan langkah deployment project TPLK004 ke VPS yang memakai aaPanel 8.0.2. Project ini adalah aplikasi Laravel 12 + Inertia React + Vite + MySQL, sehingga konfigurasi web server harus diarahkan ke folder `public`, dependency backend harus di-install dengan Composer, asset frontend harus di-build dengan Node.js, dan worker queue perlu dijalankan untuk proses background.

## 1. Ringkasan Stack Project

| Komponen | Kebutuhan |
| --- | --- |
| Backend | PHP 8.2 atau lebih baru, Laravel 12 |
| Frontend | Node.js 20 atau lebih baru, npm, Vite |
| Database | MySQL/MariaDB |
| Web server | Nginx dari aaPanel |
| Process background | Laravel queue worker, disarankan via Supervisor |
| Scheduler | Cron aaPanel setiap 1 menit |
| Document root | Folder project dengan running directory `public` |

Rekomendasi versi untuk aaPanel:

- aaPanel: 8.0.2
- Nginx: versi stabil terbaru yang tersedia di App Store aaPanel
- PHP: 8.2, 8.3, atau 8.4
- MySQL: 8.0 atau MariaDB setara
- Node.js: 20 LTS atau 22 LTS

## 2. Persiapan Server

### 2.1 Install paket dari aaPanel

Buka aaPanel lalu install paket berikut dari menu `App Store`:

1. Nginx
2. MySQL atau MariaDB
3. PHP 8.2/8.3/8.4
4. phpMyAdmin, opsional
5. Redis, opsional
6. Supervisor Manager, jika tersedia

Pada halaman PHP, buka `Install extensions` lalu pastikan extension berikut aktif:

- `fileinfo`
- `opcache`
- `intl`
- `mbstring`
- `openssl`
- `pdo_mysql`
- `curl`
- `xml`
- `zip`
- `gd`
- `bcmath`
- `exif`, opsional untuk metadata gambar

Catatan aaPanel: tidak semua extension muncul di daftar `Install extensions`. Extension seperti `xml`, `zip`, `gd`, dan `bcmath` kadang sudah ikut ter-compile di paket PHP aaPanel, sehingga tidak tampil sebagai tombol install/uninstall. Jangan langsung dianggap belum ada. Cek lewat terminal:

```bash
/www/server/php/83/bin/php -m | grep -E "xml|zip|gd|bcmath|dom|simplexml|xmlreader|xmlwriter"
```

Jika memakai PHP 8.2:

```bash
/www/server/php/82/bin/php -m | grep -E "xml|zip|gd|bcmath|dom|simplexml|xmlreader|xmlwriter"
```

Untuk cek kebutuhan Composer project:

```bash
/www/server/php/83/bin/php /usr/bin/composer check-platform-reqs
```

Jika command `php -m` menampilkan extension tersebut, berarti aman walaupun tidak muncul di UI aaPanel. Jika tidak muncul, install dari package manager OS atau compile ulang PHP lewat aaPanel.

Jika Composer mendeteksi extension kurang, install extension tersebut dari halaman PHP aaPanel lalu restart PHP-FPM.

### 2.2 Set PHP CLI

Di aaPanel, masuk ke:

```text
Website -> PHP Project -> PHP CLI
```

Pilih versi PHP yang sama dengan versi website, misalnya PHP 8.2 atau PHP 8.3.

Cek lewat terminal:

```bash
/www/server/php/82/bin/php -v
/www/server/php/82/bin/php -m
```

Jika memakai PHP 8.3, ganti path menjadi:

```bash
/www/server/php/83/bin/php
```

## 3. Upload atau Clone Project

Direktori umum aaPanel untuk website adalah:

```bash
/www/wwwroot/
```

Contoh nama domain:

```text
absensi.domainkamu.com
```

Contoh direktori project:

```bash
/www/wwwroot/absensi.domainkamu.com
```

### 3.1 Opsi Git clone

Masuk ke terminal VPS:

```bash
cd /www/wwwroot
git clone <URL_REPOSITORY_KAMU> absensi.domainkamu.com
cd /www/wwwroot/absensi.domainkamu.com
```

Jika repository private, set SSH key atau gunakan deploy token.

### 3.2 Opsi upload ZIP

1. Buka menu `Files` di aaPanel.
2. Masuk ke `/www/wwwroot/`.
3. Upload ZIP project.
4. Extract ke folder domain, misalnya `/www/wwwroot/absensi.domainkamu.com`.
5. Pastikan struktur folder langsung berisi `artisan`, `composer.json`, `package.json`, `public`, `app`, `routes`, dan `resources`.

Jangan upload `node_modules` dari lokal. Folder tersebut tidak diperlukan di production.

## 4. Buat Website di aaPanel

Masuk ke:

```text
Website -> Add site
```

Isi:

| Field | Nilai |
| --- | --- |
| Domain | `absensi.domainkamu.com` |
| Website Path | `/www/wwwroot/absensi.domainkamu.com` |
| PHP Version | PHP 8.2/8.3/8.4 |
| Database | Buat database MySQL baru, misalnya `tplk004` |

Setelah site dibuat, buka konfigurasi site:

```text
Website -> nama site -> Site directory
```

Set:

```text
Site directory: /www/wwwroot/absensi.domainkamu.com
Running directory: /public
```

Running directory harus `/public`. Jika tidak, Laravel akan menampilkan error, asset tidak terbaca, atau file source project dapat terekspos.

## 5. Konfigurasi Nginx URL Rewrite

Masuk ke:

```text
Website -> nama site -> URL rewrite
```

Pilih template Laravel jika tersedia. Jika tidak tersedia, isi manual:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ /\.(?!well-known).* {
    deny all;
}
```

Klik `Save`, lalu reload Nginx:

```text
App Store -> Nginx -> Service -> Reload
```

Catatan: jangan mengganti seluruh file konfigurasi Nginx aaPanel jika tidak perlu. Untuk Laravel, biasanya cukup isi bagian `URL rewrite`.

## 6. Konfigurasi Database

Jika database belum dibuat saat `Add site`, buat dari:

```text
Databases -> Add database
```

Contoh:

| Field | Nilai |
| --- | --- |
| Database name | `tplk004` |
| Username | `tplk004_user` |
| Password | password kuat |
| Access permission | Localhost |

Simpan credential database untuk file `.env`.

## 7. Buat File `.env` Production

Masuk ke folder project:

```bash
cd /www/wwwroot/absensi.domainkamu.com
cp .env.production.example .env
```

Edit `.env` dari aaPanel File Editor atau terminal:

```bash
nano .env
```

Contoh konfigurasi untuk aaPanel + MySQL:

```dotenv
APP_NAME="TPLK004 Attendance System"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://absensi.domainkamu.com
APP_TIMEZONE=Asia/Jakarta
APP_DISPLAY_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tplk004
DB_USERNAME=tplk004_user
DB_PASSWORD=PASSWORD_DATABASE_KAMU

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database

FILESYSTEM_DISK=public

MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@tplk004.com
MAIL_FROM_NAME="TPLK004 Attendance"

SEED_ADMIN_EMAIL=admin@tplk004.com
SEED_ADMIN_PASSWORD=GANTI_PASSWORD_ADMIN_KUAT
SEED_DOSEN_PASSWORD=GANTI_PASSWORD_DOSEN_KUAT

MAHASISWA_DEFAULT_PASSWORD_MODE=nim
MAHASISWA_DEFAULT_PASSWORD_PREFIX=
MAHASISWA_DEFAULT_PASSWORD_FIXED=
MAHASISWA_IMPORT_PASSWORD_MODE=
MAHASISWA_IMPORT_PASSWORD_PREFIX=
MAHASISWA_IMPORT_PASSWORD_FIXED=

VITE_APP_NAME="${APP_NAME}"
```

Catatan penting:

- `APP_URL` harus sesuai domain dan protocol final.
- Jika SSL belum aktif, sementara gunakan `http://domain`. Setelah SSL aktif, ubah ke `https://domain`.
- `SESSION_SECURE_COOKIE=true` hanya aman jika SSL sudah aktif.
- Untuk deployment awal, `MAIL_MAILER=log` boleh dipakai. Setelah SMTP siap, ganti ke SMTP.
- `MAHASISWA_DEFAULT_PASSWORD_MODE=nim` paling aman untuk deployment awal project ini karena tidak membutuhkan prefix kosong.

Generate app key:

```bash
/www/server/php/82/bin/php artisan key:generate --force
```

## 8. Install Dependency Backend

Masuk ke folder project:

```bash
cd /www/wwwroot/absensi.domainkamu.com
```

Jalankan Composer dengan PHP aaPanel:

```bash
/www/server/php/82/bin/php /usr/bin/composer install --no-dev --optimize-autoloader
```

Jika Composer tidak ada di `/usr/bin/composer`, cek:

```bash
which composer
composer --version
```

Alternatif:

```bash
composer install --no-dev --optimize-autoloader
```

Jika error memory Composer:

```bash
COMPOSER_MEMORY_LIMIT=-1 /www/server/php/82/bin/php /usr/bin/composer install --no-dev --optimize-autoloader
```

## 9. Build Asset Frontend

Install dependency Node:

```bash
cd /www/wwwroot/absensi.domainkamu.com
npm ci
```

Jika `npm ci` gagal karena lock file berbeda, gunakan:

```bash
npm install
```

Build production asset:

```bash
npm run build:ci
```

Jika RAM server cukup besar dan ingin build penuh:

```bash
npm run build
```

Hasil build harus membuat file:

```bash
public/build/manifest.json
```

Cek:

```bash
ls -lah public/build/manifest.json
```

Setelah build sukses, `node_modules` boleh dihapus untuk menghemat disk:

```bash
rm -rf node_modules
```

Jangan hapus `public/build`.

## 10. Permission Folder Laravel

Set ownership ke user web server aaPanel:

```bash
cd /www/wwwroot/absensi.domainkamu.com
chown -R www:www .
```

Set permission folder yang butuh tulis:

```bash
chmod -R 775 storage bootstrap/cache
chmod -R 775 public/build
```

Jika upload file/avatar dipakai, jalankan:

```bash
/www/server/php/82/bin/php artisan storage:link
```

Jika `public/storage` sudah ada dan error, hapus link lama lalu ulangi:

```bash
rm -rf public/storage
/www/server/php/82/bin/php artisan storage:link
```

## 11. Migrasi dan Seed Database

Jalankan migrasi:

```bash
cd /www/wwwroot/absensi.domainkamu.com
/www/server/php/82/bin/php artisan migrate --force
```

Jalankan seeder dasar jika ingin membuat admin, settings, dosen, mata kuliah, dan data awal dari `DatabaseSeeder`:

```bash
/www/server/php/82/bin/php artisan db:seed --force
```

Jika hanya ingin menambahkan mahasiswa TPLK004 yang sebelumnya dibuat:

```bash
/www/server/php/82/bin/php artisan db:seed --class=Tplk004MahasiswaSeeder --force
```

Cek status migrasi:

```bash
/www/server/php/82/bin/php artisan migrate:status
```

## 12. Cache Production Laravel

Setelah `.env`, database, dependency, dan asset selesai:

```bash
cd /www/wwwroot/absensi.domainkamu.com
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
/www/server/php/82/bin/php artisan route:cache
/www/server/php/82/bin/php artisan view:cache
```

Jika setelah update `.env` perubahan tidak terbaca, jalankan:

```bash
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
```

## 13. Setup SSL

Masuk ke:

```text
Website -> nama site -> SSL -> Let's Encrypt
```

Pilih metode verifikasi:

- `File verification` jika domain sudah mengarah ke VPS dan port 80 terbuka.
- `DNS verification` jika memakai wildcard atau file verification gagal.

Setelah SSL aktif:

1. Ubah `.env`:

```dotenv
APP_URL=https://absensi.domainkamu.com
SESSION_SECURE_COOKIE=true
```

2. Jalankan cache ulang:

```bash
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
```

3. Aktifkan force HTTPS dari fitur SSL/redirect aaPanel jika dibutuhkan.

## 14. Setup Queue Worker

Project ini menggunakan:

```dotenv
QUEUE_CONNECTION=database
```

Artinya job background disimpan di tabel `jobs` dan perlu worker.

### 14.1 Menggunakan Supervisor Manager aaPanel

Jika plugin Supervisor tersedia:

1. Buka `App Store`.
2. Install `Supervisor Manager`.
3. Tambah program baru.

Isi konfigurasi:

| Field | Nilai |
| --- | --- |
| Name | `tplk004-queue` |
| Run user | `www` |
| Run directory | `/www/wwwroot/absensi.domainkamu.com` |
| Command | `/www/server/php/82/bin/php artisan queue:work database --sleep=3 --tries=3 --timeout=90` |
| Process number | `1` atau `2` |
| Auto start | On |
| Auto restart | On |

Setelah disimpan, start program.

### 14.2 Jika tidak ada Supervisor Manager

Buat systemd service manual:

```bash
nano /etc/systemd/system/tplk004-queue.service
```

Isi:

```ini
[Unit]
Description=TPLK004 Laravel Queue Worker
After=network.target

[Service]
User=www
Group=www
Restart=always
WorkingDirectory=/www/wwwroot/absensi.domainkamu.com
ExecStart=/www/server/php/82/bin/php artisan queue:work database --sleep=3 --tries=3 --timeout=90

[Install]
WantedBy=multi-user.target
```

Aktifkan:

```bash
systemctl daemon-reload
systemctl enable tplk004-queue
systemctl start tplk004-queue
systemctl status tplk004-queue
```

Restart worker setelah deploy update:

```bash
/www/server/php/82/bin/php artisan queue:restart
```

## 15. Setup Scheduler Laravel

Masuk ke aaPanel:

```text
Cron -> Add task
```

Isi:

| Field | Nilai |
| --- | --- |
| Type of task | Shell Script |
| Name | `tplk004-scheduler` |
| Period | Every minute |
| Script | lihat di bawah |

Script:

```bash
cd /www/wwwroot/absensi.domainkamu.com && /www/server/php/82/bin/php artisan schedule:run >> /dev/null 2>&1
```

## 16. Optional: Setup Laravel Reverb

Project ini memiliki dependency Laravel Reverb. Jika fitur real-time/websocket dipakai, jalankan Reverb sebagai service terpisah.

Tambahkan `.env`:

```dotenv
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=tplk004
REVERB_APP_KEY=GANTI_KEY_REVERB
REVERB_APP_SECRET=GANTI_SECRET_REVERB
REVERB_HOST=absensi.domainkamu.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Contoh systemd:

```bash
nano /etc/systemd/system/tplk004-reverb.service
```

Isi:

```ini
[Unit]
Description=TPLK004 Laravel Reverb Server
After=network.target

[Service]
User=www
Group=www
Restart=always
WorkingDirectory=/www/wwwroot/absensi.domainkamu.com
ExecStart=/www/server/php/82/bin/php artisan reverb:start --host=127.0.0.1 --port=8080

[Install]
WantedBy=multi-user.target
```

Aktifkan:

```bash
systemctl daemon-reload
systemctl enable tplk004-reverb
systemctl start tplk004-reverb
```

Lalu buat reverse proxy websocket di Nginx jika fitur real-time benar-benar dipakai. Jika belum memakai real-time production, bagian ini boleh dilewati.

## 17. Checklist Setelah Deploy

Jalankan command berikut:

```bash
cd /www/wwwroot/absensi.domainkamu.com
/www/server/php/82/bin/php artisan about
/www/server/php/82/bin/php artisan migrate:status
ls -lah public/build/manifest.json
ls -lah public/storage
```

Test URL:

| URL | Hasil yang diharapkan |
| --- | --- |
| `https://absensi.domainkamu.com/login` | Halaman login tampil |
| `https://absensi.domainkamu.com/dashboard` | Redirect ke login jika belum login |
| `https://absensi.domainkamu.com/admin/mahasiswa` | Redirect ke login jika belum login |
| `https://absensi.domainkamu.com/user/dashboard` | Redirect ke login jika belum login |

Login admin:

```text
Email: sesuai SEED_ADMIN_EMAIL
Password: sesuai SEED_ADMIN_PASSWORD
```

Jika memakai `Tplk004MahasiswaSeeder` dengan password mode `nim`, mahasiswa dapat login dengan:

```text
NIM: 231011401636
Password: 231011401636
```

Ganti password setelah login jika aplikasi meminta perubahan password.

## 18. Alur Deploy Update Berikutnya

Jika project sudah pernah deploy dan ingin update kode:

```bash
cd /www/wwwroot/absensi.domainkamu.com
git pull origin main

/www/server/php/82/bin/php /usr/bin/composer install --no-dev --optimize-autoloader
npm ci
npm run build:ci
rm -rf node_modules

/www/server/php/82/bin/php artisan migrate --force
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
/www/server/php/82/bin/php artisan route:cache
/www/server/php/82/bin/php artisan view:cache
/www/server/php/82/bin/php artisan queue:restart

chown -R www:www .
chmod -R 775 storage bootstrap/cache public/build
```

Jika update hanya mengubah `.env`, cukup:

```bash
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
/www/server/php/82/bin/php artisan queue:restart
```

## 19. Backup dan Restore

### 19.1 Backup file project

aaPanel menyediakan backup site dari menu:

```text
Website -> nama site -> Back up
```

Backup manual:

```bash
cd /www/wwwroot
tar -czf /www/backup/tplk004-files-$(date +%F).tar.gz absensi.domainkamu.com
```

### 19.2 Backup database

Dari aaPanel:

```text
Databases -> database tplk004 -> Backup
```

Backup manual:

```bash
mysqldump -u tplk004_user -p tplk004 > /www/backup/tplk004-db-$(date +%F).sql
```

### 19.3 Restore database

```bash
mysql -u tplk004_user -p tplk004 < /www/backup/tplk004-db-YYYY-MM-DD.sql
```

Setelah restore:

```bash
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
```

## 20. Troubleshooting

### 20.1 Halaman selain `/` error 404

Penyebab umum:

- URL rewrite Laravel belum diset.
- Running directory belum `public`.

Solusi:

1. Set `Running directory` ke `/public`.
2. Isi URL rewrite:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

3. Reload Nginx.

### 20.2 Error 500

Cek log Laravel:

```bash
tail -n 100 storage/logs/laravel.log
```

Cek error log site di aaPanel:

```text
Website -> nama site -> Logs -> Error log
```

Penyebab umum:

- `.env` salah.
- `APP_KEY` belum dibuat.
- Permission `storage` atau `bootstrap/cache` salah.
- Dependency Composer belum lengkap.
- Cache config masih memakai setting lama.

Solusi umum:

```bash
chown -R www:www storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
/www/server/php/82/bin/php artisan optimize:clear
/www/server/php/82/bin/php artisan config:cache
```

### 20.3 Asset CSS/JS tidak muncul

Penyebab:

- `npm run build:ci` belum jalan.
- `public/build/manifest.json` tidak ada.
- `APP_URL` salah.

Solusi:

```bash
npm ci
npm run build:ci
ls -lah public/build/manifest.json
```

### 20.4 Login selalu balik ke halaman login

Penyebab:

- Session driver database belum termigrasi.
- Cookie secure aktif tetapi akses masih HTTP.
- Domain di `APP_URL` atau `SESSION_DOMAIN` salah.

Solusi:

```bash
/www/server/php/82/bin/php artisan migrate --force
/www/server/php/82/bin/php artisan optimize:clear
```

Jika belum pakai HTTPS:

```dotenv
SESSION_SECURE_COOKIE=false
```

Jika sudah pakai HTTPS:

```dotenv
SESSION_SECURE_COOKIE=true
```

### 20.5 Upload file gagal

Penyebab:

- Permission storage salah.
- `storage:link` belum jalan.
- `FILESYSTEM_DISK` tidak cocok.
- Limit upload PHP terlalu kecil.

Solusi:

```bash
chown -R www:www storage public/storage
chmod -R 775 storage
/www/server/php/82/bin/php artisan storage:link
```

Di aaPanel:

```text
App Store -> PHP -> Limit of upload
```

Naikkan sesuai kebutuhan, misalnya 20M atau 50M.

### 20.6 Queue tidak jalan

Cek jobs pending:

```bash
/www/server/php/82/bin/php artisan queue:failed
```

Restart worker:

```bash
/www/server/php/82/bin/php artisan queue:restart
systemctl restart tplk004-queue
```

Jika memakai Supervisor Manager, restart dari panel.

### 20.7 Composer gagal karena PHP version

Pastikan Composer dijalankan dengan PHP aaPanel yang benar:

```bash
/www/server/php/82/bin/php /usr/bin/composer install --no-dev --optimize-autoloader
```

Jangan memakai PHP CLI bawaan OS jika versinya lebih rendah dari 8.2.

## 21. Catatan Keamanan Production

1. Jangan commit file `.env`.
2. Gunakan password database kuat.
3. Aktifkan HTTPS.
4. Set `APP_DEBUG=false`.
5. Jangan arahkan document root ke root project tanpa running directory `public`.
6. Batasi akses database hanya localhost.
7. Backup file dan database secara berkala.
8. Hapus atau lindungi file debug/test yang tidak dipakai di production.
9. Setelah seeding, ganti password admin default.
10. Pantau `storage/logs/laravel.log` dan error log Nginx.

## 22. Referensi

- aaPanel PHP Project documentation: https://www.aapanel.com/docs/Function/php.html
- aaPanel Deployment documentation: https://www.aapanel.com/docs/Function/Deployment.html
- Laravel deployment optimization commands: https://laravel.com/docs/12.x/deployment
- Laravel queue documentation: https://laravel.com/docs/12.x/queues
- Laravel scheduler documentation: https://laravel.com/docs/12.x/scheduling
