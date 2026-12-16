# VPN Panel

Panel admin dan API untuk aplikasi klien OpenVPN, dibuat dengan Laravel 13, Blade dan Tailwind CSS 4.
Panel ini menyimpan konfigurasi `.ovpn` dan membagikannya ke satu atau beberapa aplikasi lewat endpoint yang sama. Server OpenVPN-nya sendiri tidak ikut terpasang.

## Instalasi di aaPanel

Butuh **PHP 8.3 atau lebih baru**. Untuk versi selain 8.3, ganti `83` pada path PHP di bawah.

### 1. Siapkan PHP

Di **App Store**, pasang Nginx, MySQL/MariaDB dan PHP 8.3. Buka pengaturan PHP 8.3:

- **Install extensions**: pasang `fileinfo`
- **Disabled functions**: hapus `putenv` dan `proc_open` dari daftar (dibutuhkan Composer)

Composer minimal versi 2.2. Cek dengan `composer --version`. Kalau lebih lama, perbarui dengan:

```bash
/www/server/php/83/bin/php $(which composer) self-update --2
```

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
- **SSL > Let's Encrypt**: aktifkan sebelum menambah server, karena alamat gambar bendera ikut tersimpan memakai `https`

### 4. Konfigurasi aplikasi

```bash
cd /www/wwwroot/servervpn
PHP=/www/server/php/83/bin/php

cp .env.example .env
nano .env    # isi APP_NAME (nama yang tampil di panel), APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD

COMPOSER_ALLOW_SUPERUSER=1 $PHP $(which composer) install --no-dev --optimize-autoloader
$PHP artisan key:generate --force
$PHP artisan migrate --force
$PHP artisan admin:create anda@domainanda.com
$PHP artisan config:cache

chown root:www .env && chmod 640 .env
chown -R www:www storage bootstrap/cache
```

Panel bisa dibuka di `https://domain-anda/admin`. Node.js tidak dibutuhkan di server, hasil build Tailwind sudah ada di `public/build`.

Kalau domain memakai Cloudflare (awan oranye), isi `TRUSTED_PROXIES=*` di `.env` lalu jalankan lagi `$PHP artisan config:cache`.

## Memperbarui

Dari versi Laravel 8 maupun versi sesudahnya, langkahnya sama. Data server dan akun admin tetap ada. Backup database dulu, dan pastikan website sudah memakai PHP 8.3.

```bash
cd /www/wwwroot/servervpn
PHP=/www/server/php/83/bin/php

git pull
COMPOSER_ALLOW_SUPERUSER=1 $PHP $(which composer) install --no-dev --optimize-autoloader
$PHP artisan migrate --force
$PHP artisan optimize:clear
$PHP artisan config:cache
chown -R www:www storage bootstrap/cache
```

## API

| Alamat | Isi |
| --- | --- |
| `/api/allservers` | Semua server (`/free` dan `/pro` untuk menyaring, `?page=1` untuk 10 per halaman) |
| `/api/detail/{slug}` | Detail server, termasuk username, password dan config. `?protocol=udp` atau `tcp` |
| `/api/detail/random` | Satu server gratis secara acak |
| `/prefrences`, `/api/prefrences` | Preferensi aplikasi |
| `/api/preference` | Isi yang sama, untuk aplikasi yang memanggil nama ini |

> API bisa diakses tanpa login. Siapa pun yang tahu alamatnya bisa mengambil kredensial VPN, termasuk milik server Pro.

### Preferensi

Diatur dari menu **Preferensi** di panel dan berlaku untuk semua aplikasi. Nilai yang belum diisi dikirim sebagai `null`.

| Kunci | Tipe | Keterangan |
| --- | --- | --- |
| `show_ads` | boolean | `false` membuat semua ID iklan dikirim sebagai `null` |
| `banner_ad`, `interstitial_ad`, `open_ad`, `native_ad`, `rewarded_ad` | string | ID unit AdMob |
| `banner_ad2`, `interstitial_ad2`, `open_ad2`, `native_ad2`, `rewarded_ad2` | string | ID cadangan |
| `redirect_app` | string `"true"` / `"false"` | Mengunci aplikasi dan mengarahkan pengguna ke `redirect_url` |
| `redirect_url` | string | URL tujuan |
| `keywords` | string | Kata kunci, dipisah koma |

## Fitur panel

- **Ganti akun massal**: mengganti username atau password VPN di banyak server sekaligus. Kolom yang kosong tidak mengubah nilai lama.
- **Template bendera**: 250 bendera siap pakai di form server, disajikan dari domain sendiri.
- **Clear cache**: menjalankan `php artisan optimize:clear` dari tombol di kanan atas. Pakai setelah mengubah `.env`.

## Pemeliharaan

```bash
# Menambah admin, atau mengganti password admin yang sudah ada
/www/server/php/83/bin/php artisan admin:create anda@domainanda.com
```

Jika muncul error 500, lihat `storage/logs/`. Penyebab paling umum adalah folder `storage` yang bukan milik user `www`.

Setelah mengubah tampilan di `resources/`, jalankan `npm install && npm run build` di komputer lokal lalu commit isi `public/build`. Tes dijalankan dengan `composer install && php artisan test`.
