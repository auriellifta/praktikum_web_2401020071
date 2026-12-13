# Katalog Buku Laboratorium (`praktikum_web_2401020071`)

Aplikasi web katalog buku laboratorium berbasis Laravel untuk Praktikum Pemrograman Web (INF11197), dikembangkan bertahap dari Modul 10 sampai Modul 15.

- **Nama:** Auriel Lifta Ekeriana G
- **NIM:** 2401020071
- **Dokumen Perencanaan (Modul 13):** [docs/modul-13-perencanaan.md](docs/modul-13-perencanaan.md)

## Fitur Utama
- Autentikasi login/logout dengan sesi terproteksi (`auth` middleware).
- Otorisasi dua peran (`admin` dan `pembaca`) menggunakan Gate `kelola-buku` dan middleware `can:kelola-buku`.
- Pengelolaan buku (CRUD: tambah, ubah, hapus) khusus `admin` dengan relasi ke tabel `kategoris`, validasi input, dan proteksi CSRF.
- Pencarian judul (`cari`) dan filter kategori (`kategori_id`) berbasis query `GET` pada `/buku` untuk kedua peran, dengan tampilan HTML standar tanpa CSS.
- Pengujian fitur otomatis pada `tests/Feature/AksesBukuTest.php` dan `tests/Feature/KatalogBukuTest.php`.

## Prasyarat Lingkungan
- PHP `>= 8.3` (teruji pada PHP `8.5.13`)
- Composer (teruji pada Composer `2.11.3`)
- MySQL / MariaDB (misalnya melalui LAMPP)

## Cara Menjalankan Secara Lokal
1. Salin konfigurasi lingkungan dan sesuaikan koneksi database lokal (jangan pernah mengunggah file `.env` ke repository):
   ```bash
   cp .env.example .env
   ```
2. Pasang dependensi dan buat kunci aplikasi (hanya untuk instalasi baru):
   ```bash
   composer install
   php artisan key:generate
   ```
3. Jalankan migrasi tabel (`users`, `kategoris`, `bukus`):
   ```bash
   php artisan migrate
   ```
4. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000/login` pada browser.

## Akun Uji Lokal
Aplikasi menggunakan dua akun uji lokal dengan peran berbeda:
- **Admin:** `auriel@example.test` (akses baca, cari/filter, serta tambah/ubah/hapus buku).
- **Pembaca:** `pembaca@example.test` (akses baca dan cari/filter; akses tulis mengembalikan HTTP `403`).

*Kata sandi akun uji tidak dicantumkan di repository demi keamanan dan disampaikan secara terpisah kepada dosen saat demonstrasi.*

## Menjalankan Pengujian Otomatis
Pengujian menggunakan basis data uji SQLite `:memory:` (dikonfigurasi pada `phpunit.xml`), sehingga tidak mengubah data MySQL lokal:
```bash
php artisan test
php artisan test --filter=AksesBukuTest
```
Catatan: pengujian CSRF dilakukan secara manual melalui HTTP client (`curl`) pada server yang berjalan karena middleware CSRF dinonaktifkan secara bawaan saat menjalankan HTTP test Laravel.

## Status Deployment
- **Status saat ini:** **Belum dideploy** ke hosting/staging eksternal (tidak ada layanan hosting yang disediakan pada perkuliahan). Aplikasi dijalankan dan didemonstrasikan secara lokal melalui `php artisan serve`.
- **Keterbatasan:** `php artisan serve` hanya untuk pengembangan dan demonstrasi lokal, bukan untuk layanan produksi.
- **Checklist bila dideploy ke staging/produksi:**
  1. Backup database sebelum migrasi dan catat versi PHP/Composer.
  2. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai domain; simpan `.env` secara privat (tidak di repository).
  3. Arahkan document root web server ke direktori `public/`, serta pastikan `storage/` dan `bootstrap/cache/` dapat ditulis web server.
  4. Jalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` (setelah backup), dan `php artisan optimize`.
