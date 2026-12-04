# Panduan Deploy PIST & CO ke VPS Ubuntu

Panduan ini memasang PIST & CO di **satu VPS Ubuntu 24.04 LTS** (22.04 juga bisa) dengan:

- **Nginx** sebagai web server
- **PHP 8.3-FPM** bawaan Ubuntu 24.04 (`composer.json` dikunci ke platform PHP 8.3.6, jadi tidak perlu PPA)
- **MySQL 8** di VPS yang sama, **hanya bisa diakses dari localhost**
- **Node.js 22 LTS** untuk build Tailwind/Vite
- **SSL gratis** dari Let's Encrypt (certbot)
- **Firewall ufw**: hanya port **22, 80, 443** yang terbuka

> Di semua perintah, ganti:
> - `domainkamu.com` → domain kamu
> - `/var/www/pistco` → folder aplikasi (boleh dibiarkan)
> - `PASSWORD_DB` / `PASSWORD_ADMIN` → password kuat buatanmu sendiri

---

## Daftar isi

0. [Persiapan](#0-persiapan)
1. [Update sistem & zona waktu](#1-update-sistem--zona-waktu)
2. [Firewall ufw](#2-firewall-ufw)
3. [Install Nginx](#3-install-nginx)
4. [Install PHP 8.3-FPM](#4-install-php-83-fpm)
5. [Install Composer](#5-install-composer)
6. [Install MySQL & buat database](#6-install-mysql--buat-database)
7. [Install Node.js](#7-install-nodejs)
8. [Upload kode aplikasi](#8-upload-kode-aplikasi)
9. [Konfigurasi `.env` produksi](#9-konfigurasi-env-produksi)
10. [Install dependensi & build aset](#10-install-dependensi--build-aset)
11. [Permission folder](#11-permission-folder)
12. [Migrate, seed, storage link & cache](#12-migrate-seed-storage-link--cache)
13. [Konfigurasi Nginx](#13-konfigurasi-nginx)
14. [SSL dengan certbot](#14-ssl-dengan-certbot)
15. [Cek akhir (checklist)](#15-cek-akhir-checklist)
16. [Update aplikasi di kemudian hari](#16-update-aplikasi-di-kemudian-hari)
17. [Backup database](#17-backup-database)
18. [Troubleshooting](#18-troubleshooting)

---

## 0. Persiapan

- VPS Ubuntu 24.04 dengan minimal **1 GB RAM** (build Vite butuh memori; jika RAM 512 MB, buat swap — lihat [Troubleshooting](#18-troubleshooting)).
- Akses SSH ke VPS dengan user yang punya `sudo` (bukan login sebagai `root` terus-menerus).
- Domain yang **record A**-nya (dan `www` jika dipakai) sudah diarahkan ke **IP publik VPS**. Cek dari laptop:

  ```bash
  nslookup domainkamu.com
  ```

Login ke VPS:

```bash
ssh namauser@IP_VPS
```

> Jika masih hanya punya akun `root`, buat user biasa dulu:
> ```bash
> adduser pistco
> usermod -aG sudo pistco
> # lalu logout dan login lagi sebagai pistco
> ```

---

## 1. Update sistem & zona waktu

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git unzip curl ca-certificates software-properties-common
sudo timedatectl set-timezone Asia/Jakarta
timedatectl   # pastikan "Time zone: Asia/Jakarta"
```

---

## 2. Firewall ufw

Buka **hanya** SSH (22), HTTP (80), dan HTTPS (443). **Port MySQL 3306 tidak dibuka.**

```bash
sudo apt install -y ufw
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp        # SSH — WAJIB sebelum enable, supaya tidak terkunci dari VPS
sudo ufw allow 80/tcp        # HTTP (dibutuhkan juga oleh certbot)
sudo ufw allow 443/tcp       # HTTPS
sudo ufw enable
sudo ufw status verbose
```

Hasil yang diharapkan:

```
Status: active
Default: deny (incoming), allow (outgoing), disabled (routed)
To                         Action      From
--                         ------      ----
22/tcp                     ALLOW IN    Anywhere
80/tcp                     ALLOW IN    Anywhere
443/tcp                    ALLOW IN    Anywhere
...
```

> Beberapa penyedia VPS juga punya *cloud firewall* di panel web — samakan aturannya (22, 80, 443).

---

## 3. Install Nginx

```bash
sudo apt install -y nginx
sudo systemctl enable --now nginx
```

Buka `http://IP_VPS` di browser → harus muncul halaman "Welcome to nginx!".

---

## 4. Install PHP 8.3-FPM

PHP 8.3 dipasang langsung dari repositori resmi Ubuntu 24.04. `composer.json` sudah mengunci `config.platform.php` ke **8.3.6** sehingga semua dependensi (termasuk Symfony 7.4) kompatibel — tidak perlu PPA tambahan (di beberapa VPS, server PPA Launchpad bahkan tidak bisa diakses):

```bash
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
    php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
php -v   # harus PHP 8.3.x
```

Atur batas upload foto menu (aplikasi membatasi 2 MB, server diberi sedikit ruang) dan zona waktu:

```bash
sudo sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 5M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/^post_max_size = .*/post_max_size = 8M/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/^;\?date.timezone =.*/date.timezone = Asia\/Jakarta/' /etc/php/8.3/fpm/php.ini
sudo sed -i 's/^expose_php = .*/expose_php = Off/' /etc/php/8.3/fpm/php.ini
sudo systemctl restart php8.3-fpm
sudo systemctl enable php8.3-fpm
```

---

## 5. Install Composer

Installer resmi dengan verifikasi checksum:

```bash
cd ~
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
ACTUAL="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"
if [ "$EXPECTED" = "$ACTUAL" ]; then
  sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
else
  echo "Checksum Composer TIDAK cocok, instalasi dibatalkan"
fi
rm composer-setup.php
composer --version
```

---

## 6. Install MySQL & buat database

```bash
sudo apt install -y mysql-server
sudo systemctl enable --now mysql
sudo mysql_secure_installation
```

Jawaban yang disarankan untuk `mysql_secure_installation`: aktifkan *VALIDATE PASSWORD* (level MEDIUM), hapus anonymous user **(Y)**, larang login root dari jarak jauh **(Y)**, hapus database test **(Y)**, reload privilege **(Y)**.

### Buat database & user khusus aplikasi

Buat password acak untuk user database:

```bash
openssl rand -base64 24    # salin hasilnya sebagai PASSWORD_DB
```

Masuk ke MySQL sebagai root (Ubuntu memakai autentikasi `auth_socket`, jadi cukup `sudo`):

```bash
sudo mysql
```

```sql
CREATE DATABASE pist_co CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pist'@'localhost' IDENTIFIED BY 'PASSWORD_DB';
GRANT ALL PRIVILEGES ON pist_co.* TO 'pist'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

> User `pist` **hanya** punya akses ke database `pist_co` dan **hanya dari localhost** — bukan root.

### Pastikan MySQL tidak terbuka ke publik

```bash
grep -E "^bind-address" /etc/mysql/mysql.conf.d/mysqld.cnf   # harus 127.0.0.1
sudo ss -tlnp | grep 3306                                     # harus 127.0.0.1:3306, BUKAN 0.0.0.0
```

Jika `bind-address` bukan `127.0.0.1`, ubah lalu `sudo systemctl restart mysql`. Ditambah ufw yang tidak membuka port 3306, database aman dari akses luar.

---

## 7. Install Node.js

Vite 8 membutuhkan Node.js ≥ 20.19. Pasang **Node.js 22 LTS** dari NodeSource:

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x -o nodesource_setup.sh
sudo -E bash nodesource_setup.sh
sudo apt install -y nodejs
rm nodesource_setup.sh
node -v && npm -v
```

---

## 8. Upload kode aplikasi

Siapkan folder aplikasi milik user kamu, dengan grup `www-data` (user yang dipakai Nginx & PHP-FPM):

```bash
sudo mkdir -p /var/www/pistco
sudo chown -R $USER:www-data /var/www/pistco
```

Pilih **salah satu** cara:

### Cara A — lewat Git (disarankan)

Di laptop (folder proyek), jika belum memakai Git:

```bash
git init
git add .
git commit -m "PIST & CO"
# buat repository PRIVATE di GitHub, lalu:
git remote add origin https://github.com/USERNAME/pistco.git
git branch -M main
git push -u origin main
```

> `.gitignore` bawaan Laravel sudah mengecualikan `.env`, `vendor/`, `node_modules/`, `public/build/`, dan `public/storage` — **file `.env` tidak ikut ter-upload**.

Di VPS:

```bash
git clone https://github.com/USERNAME/pistco.git /var/www/pistco
# repo private: login memakai GitHub username + Personal Access Token (bukan password akun)
```

### Cara B — upload arsip dari laptop (tanpa Git)

Di laptop, buka **Git Bash** di folder proyek:

```bash
tar --exclude=./vendor --exclude=./node_modules --exclude=./.env \
    --exclude=./public/build --exclude=./public/storage --exclude=./storage/logs/*.log \
    --exclude=./gambar -czf ../pistco.tar.gz .
scp ../pistco.tar.gz namauser@IP_VPS:~
```

Di VPS:

```bash
tar -xzf ~/pistco.tar.gz -C /var/www/pistco
rm ~/pistco.tar.gz
```

---

## 9. Konfigurasi `.env` produksi

```bash
cd /var/www/pistco
cp .env.example .env
nano .env
```

Ubah bagian berikut (sisanya biarkan sesuai `.env.example`):

```dotenv
APP_NAME="PIST & CO"
APP_ENV=production
APP_DEBUG=false                 # WAJIB false di server publik
APP_URL=https://domainkamu.com  # pakai https, tanpa garis miring di akhir
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pist_co
DB_USERNAME=pist
DB_PASSWORD=PASSWORD_DB

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true      # cookie session hanya dikirim lewat HTTPS

ADMIN_NAME="Admin PIST"
ADMIN_USERNAME=admin
ADMIN_EMAIL=admin@domainkamu.com
ADMIN_PASSWORD=PASSWORD_ADMIN   # password kuat, BEDA dari password demo lokal

TOKO_NAMA="Telkom University"
TOKO_LAT=-6.9734
TOKO_LNG=107.6303
ONGKIR_GRATIS_KM=2
ONGKIR_PER_KM=5000
ONGKIR_MAX_KM=10
```

Batasi siapa yang bisa membaca `.env` (berisi password):

```bash
chmod 640 .env
```

> `APP_KEY` diisi otomatis di langkah berikutnya (`php artisan key:generate`).

---

## 10. Install dependensi & build aset

```bash
cd /var/www/pistco
composer install --no-dev --optimize-autoloader
php artisan key:generate --force

npm ci
npm run build          # menghasilkan public/build (CSS Tailwind, JS, font)
rm -rf node_modules    # opsional: tidak dibutuhkan lagi setelah build
```

---

## 11. Permission folder

Laravel perlu menulis ke `storage/` (log, session file, foto upload) dan `bootstrap/cache/`.

```bash
cd /var/www/pistco
sudo chown -R $USER:www-data /var/www/pistco
sudo find /var/www/pistco -type d -exec chmod 755 {} \;
sudo find /var/www/pistco -type f -exec chmod 644 {} \;
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod 640 .env
```

Ringkasnya: kode dimiliki user kamu dan hanya bisa **dibaca** oleh `www-data`; hanya `storage/` dan `bootstrap/cache/` yang bisa **ditulis** oleh `www-data`.

---

## 12. Migrate, seed, storage link & cache

```bash
cd /var/www/pistco

# Membuat semua tabel + data awal:
#   - 1 akun admin (dari ADMIN_EMAIL / ADMIN_PASSWORD di .env)
#   - 6 menu lengkap dengan foto
#   - 1 periode PO aktif (buka hari ini, tutup +7 hari, kirim +10 hari, kuota 100 porsi)
php artisan migrate --seed --force

# Link public/storage → storage/app/public (supaya foto menu bisa diakses browser)
php artisan storage:link

# Cache konfigurasi, route, view, dan event untuk performa produksi
php artisan optimize
```

> `--force` diperlukan karena Laravel meminta konfirmasi saat menjalankan migrasi di `APP_ENV=production`.
>
> Setelah migrate, foto menu disalin seeder ke `storage/app/public/menus`. Jika file itu dibuat oleh user kamu, pastikan `www-data` tetap bisa menulis (untuk upload foto dari admin):
> ```bash
> sudo chown -R $USER:www-data storage && sudo chmod -R ug+rwX storage
> ```

---

## 13. Konfigurasi Nginx

Buat file konfigurasi situs:

```bash
sudo nano /etc/nginx/sites-available/pistco
```

Isi dengan (ganti `domainkamu.com`):

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name domainkamu.com www.domainkamu.com;

    root /var/www/pistco/public;
    index index.php;
    charset utf-8;

    # Foto menu maks. 2 MB (diberi ruang sedikit)
    client_max_body_size 5M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Aset hasil build Vite: nama file sudah mengandung hash, aman di-cache lama
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Tolak akses ke file tersembunyi (.env, .git, dll) kecuali .well-known (untuk certbot)
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan situs, matikan situs default, lalu uji konfigurasi:

```bash
sudo ln -s /etc/nginx/sites-available/pistco /etc/nginx/sites-enabled/pistco
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t                  # harus: syntax is ok / test is successful
sudo systemctl reload nginx
```

Buka `http://domainkamu.com` → beranda PIST & CO harus tampil.

---

## 14. SSL dengan certbot

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d domainkamu.com -d www.domainkamu.com
```

- Masukkan email untuk notifikasi kedaluwarsa, setujui syarat layanan.
- certbot otomatis menambahkan blok HTTPS (port 443) ke konfigurasi Nginx dan **redirect HTTP → HTTPS**.

Sertifikat berlaku 90 hari dan **diperpanjang otomatis** oleh timer systemd. Uji perpanjangannya:

```bash
sudo certbot renew --dry-run
systemctl list-timers | grep certbot
```

Setelah SSL aktif, pastikan `APP_URL` di `.env` memakai `https://`, lalu:

```bash
cd /var/www/pistco && php artisan optimize
```

> HTTPS juga **wajib** agar tombol **"Gunakan lokasi saya"** (GPS) di halaman checkout berfungsi — browser hanya mengizinkan geolokasi di HTTPS.

---

## 15. Cek akhir (checklist)

| Cek | Perintah / cara | Hasil yang benar |
|---|---|---|
| Situs HTTPS | buka `https://domainkamu.com` | gembok 🔒, beranda tampil, foto menu muncul |
| Redirect HTTP | buka `http://domainkamu.com` | otomatis pindah ke `https://` |
| Login admin | `https://domainkamu.com/admin` | bisa login dengan `ADMIN_USERNAME` (atau `ADMIN_EMAIL`) / `ADMIN_PASSWORD` |
| Alur pesanan | checkout → QRIS simulasi → Sudah Bayar → cek status | semua berjalan |
| Upload foto | Admin → Menu → Edit → Foto | foto baru tampil |
| Debug mati | buka `https://domainkamu.com/halaman-ngawur` | halaman 404 PIST & CO, **bukan** stack trace |
| `.env` tidak bisa diakses | buka `https://domainkamu.com/.env` | 403/404 |
| Firewall | `sudo ufw status` | hanya 22, 80, 443 |
| MySQL lokal saja | `sudo ss -tlnp \| grep 3306` | `127.0.0.1:3306` |
| Port 3306 tertutup dari luar | dari laptop: `Test-NetConnection IP_VPS -Port 3306` (PowerShell) | `TcpTestSucceeded : False` |

---

## 16. Update aplikasi di kemudian hari

```bash
cd /var/www/pistco
php artisan down                         # tampilkan halaman "Sedang perawatan" (503)

git pull                                 # atau upload ulang arsip (Cara B)
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules
php artisan migrate --force              # TANPA --seed agar data tidak tertimpa
php artisan optimize

sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo systemctl reload php8.3-fpm

php artisan up
```

> Ganti password admin: ubah `ADMIN_PASSWORD` di `.env`, lalu `php artisan optimize:clear && php artisan db:seed --class=AdminSeeder --force && php artisan optimize`.

---

## 17. Backup database

Backup manual:

```bash
mkdir -p ~/backup
sudo mysqldump --single-transaction pist_co | gzip > ~/backup/pist_co-$(date +%F).sql.gz
```

Backup otomatis setiap hari pukul 02.00 dan hapus backup lebih dari 14 hari:

```bash
sudo crontab -e
```

Tambahkan baris (ganti `namauser`):

```cron
0 2 * * * mysqldump --single-transaction pist_co | gzip > /home/namauser/backup/pist_co-$(date +\%F).sql.gz && find /home/namauser/backup -name "pist_co-*.sql.gz" -mtime +14 -delete
```

Restore:

```bash
gunzip < ~/backup/pist_co-2026-12-05.sql.gz | sudo mysql pist_co
```

---

## 18. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| **500 Server Error** | permission `storage/` atau `.env` salah | lihat log: `tail -n 50 storage/logs/laravel.log`; ulangi [langkah 11](#11-permission-folder) |
| **502 Bad Gateway** | PHP-FPM mati / nama socket salah | `sudo systemctl status php8.3-fpm`; cek `ls /run/php/` cocok dengan `fastcgi_pass` |
| Halaman tampil **tanpa CSS** | `npm run build` belum dijalankan | jalankan `npm ci && npm run build` |
| **Foto menu tidak muncul** | `storage:link` belum dibuat atau `APP_URL` salah | `php artisan storage:link`; pastikan `APP_URL` = domain https; `php artisan optimize` |
| Link bayar / "Sudah Bayar" **403** | `APP_URL` tidak sama dengan alamat yang dibuka (http vs https, www vs non-www) | samakan `APP_URL`, lalu `php artisan optimize` |
| **419 Page Expired** | session kedaluwarsa / cookie secure di HTTP | muat ulang halaman; pastikan situs dibuka lewat HTTPS bila `SESSION_SECURE_COOKIE=true` |
| `SQLSTATE[HY000] [1045] Access denied` | password DB di `.env` salah | cek `DB_USERNAME`/`DB_PASSWORD`, lalu `php artisan optimize` |
| Perubahan `.env` tidak berefek | config masih ter-cache | `php artisan optimize:clear && php artisan optimize` |
| `composer install` gagal "requires php >=8.x" | versi PHP di VPS lebih rendah dari `config.platform.php` | pasang PHP 8.3 ([langkah 4](#4-install-php-83-fpm)); cek `php -v` |
| `npm run build` gagal / killed (RAM kecil) | memori habis | buat swap 1 GB: `sudo fallocate -l 1G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile` |
| Upload foto gagal "413 Request Entity Too Large" | batas Nginx | pastikan `client_max_body_size 5M;` lalu `sudo systemctl reload nginx` |

Log yang berguna:

```bash
tail -f /var/www/pistco/storage/logs/laravel.log     # error aplikasi
sudo tail -f /var/log/nginx/error.log                # error Nginx
sudo journalctl -u php8.3-fpm -n 50                  # error PHP-FPM
```
