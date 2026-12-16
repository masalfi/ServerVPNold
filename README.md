# ServerVPN

Panel admin dan API untuk mengelola daftar server OpenVPN, dibuat dengan Laravel 8.
Aplikasi ini menyimpan konfigurasi `.ovpn` dan membagikannya ke aplikasi klien. Server OpenVPN-nya sendiri tidak ikut terpasang.

## Instalasi di aaPanel

Contoh di bawah memakai PHP 8.3. Untuk versi lain (minimal 8.1), ganti `83` pada path PHP.

### 1. Siapkan PHP

Di **App Store**, pasang Nginx, MySQL/MariaDB dan PHP 8.3. Buka pengaturan PHP 8.3:

- **Install extensions**: pasang `fileinfo`
- **Disabled functions**: hapus `putenv` dan `proc_open` dari daftar (dibutuhkan Composer)

### 2. Ambil kode

Di Terminal aaPanel, sebagai root:

```bash
cd /www/wwwroot
git clone https://github.com/masalfi/ServerVPNold.git servervpn
```

### 3. Buat website

Di **Website > Add site**:

- Domain: domain atau IP VM
- Path: `/www/wwwroot/servervpn`
- Database: MySQL, `utf8mb4`. Catat nama, user dan password-nya
- PHP: 8.3

Lalu buka pengaturan website tersebut:

- **Site directory > Running directory**: `/public` (wajib, supaya `.env` tidak bisa diunduh publik)
- **URL rewrite**: pilih template `laravel5`

### 4. Konfigurasi aplikasi

```bash
cd /www/wwwroot/servervpn
PHP=/www/server/php/83/bin/php

cp .env.example .env
nano .env    # isi APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD

COMPOSER_ALLOW_SUPERUSER=1 $PHP $(which composer) install --no-dev --optimize-autoloader
$PHP artisan key:generate --force
$PHP artisan migrate --force
$PHP artisan admin:create anda@domainanda.com
$PHP artisan config:cache

chown root:www .env && chmod 640 .env
chown -R www:www storage bootstrap/cache
```

Panel bisa dibuka di `http://domain-anda/admin`.

### 5. HTTPS

Di pengaturan website, buka **SSL > Let's Encrypt**. Setelah aktif, ubah `APP_URL` di `.env` menjadi `https://...` dan jalankan lagi `$PHP artisan config:cache`.

## Alamat

| Alamat | Isi |
| --- | --- |
| `/admin` | Panel admin |
| `/api/allservers` | Semua server (`/free` dan `/pro` untuk menyaring) |
| `/api/detail/{slug}` | Detail server, termasuk username, password dan config |
| `/api/detail/random` | Satu server gratis secara acak |

> `/api/detail` bisa diakses tanpa login. Siapa pun yang tahu alamatnya bisa mengambil kredensial VPN, termasuk milik server Pro.

## Pemeliharaan

```bash
cd /www/wwwroot/servervpn
PHP=/www/server/php/83/bin/php

# Memperbarui aplikasi
git pull
COMPOSER_ALLOW_SUPERUSER=1 $PHP $(which composer) install --no-dev --optimize-autoloader
$PHP artisan migrate --force
$PHP artisan config:cache
$PHP artisan view:clear
chown -R www:www storage bootstrap/cache

# Menambah admin, atau mengganti password admin yang sudah ada
$PHP artisan admin:create anda@domainanda.com
```

Pendaftaran akun lewat web dimatikan karena setiap akun punya akses admin penuh.

Jika muncul error 500, lihat `storage/logs/`. Penyebab paling umum adalah folder `storage` yang bukan milik user `www`.
