---
name: laravel-setup
description: Panduan standar setup proyek Laravel 10 TokoKita, konfigurasi environment & database, instalasi Laravel Breeze (Blade + Tailwind CSS), serta prosedur pengujian autentikasi tanpa merusak migration dan seeder yang sudah ada.
---

# Skill: Laravel Setup & Autentikasi (TokoKita)

Panduan ini digunakan sebagai standar resmi ketika melakukan setup, integrasi frontend, atau pemasangan autentikasi (**Laravel Breeze**) pada proyek **TokoKita** yang sudah berjalan.

## 1. Standar Laravel 10 Proyek TokoKita

- **Framework:** Laravel `10.x` (PHP `8.1+`, kompatibel dengan PHP `8.2.x`).
- **Arsitektur:** MVC dengan pemisahan layer `Controller`, `FormRequest`, `Service`, `Policy`, dan `Model`.
- **Database:** MySQL `8.0+` (`tokokita_db`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`).
- **Autentikasi:** Laravel Breeze `1.x` (kompatibel dengan Laravel 10; **jangan** menginstal Breeze `2.x` yang membutuhkan Laravel 11+).
- **Stack Frontend:** Blade + Tailwind CSS + Vite + Alpine.js.
- **Konvensi:** Mengikuti `.agent/rules/laravel-conventions.md` dan `.agent/rules/documentation-standards.md`.
- **Bahasa UI & Pesan:** Bahasa Indonesia untuk antarmuka pengguna dan komentar kode.

## 2. Persyaratan Tools

| Tool | Versi Minimum | Catatan |
| :--- | :--- | :--- |
| **PHP** | `>= 8.1` (8.1 atau 8.2) | Ekstensi wajib: `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` |
| **Composer** | `>= 2.0` | Gunakan `--no-interaction` untuk instalasi otomatis |
| **Node.js** | `>= 18.0` (LTS) | Dibutuhkan untuk Vite dan kompilasi Tailwind CSS |
| **npm** | `>= 9.0` | Untuk instalasi `package.json` dan `npm run build` |
| **MySQL / MariaDB** | MySQL `8.0+` | Database development: `tokokita_db` |

## 3. Konfigurasi Environment dan Database

1. Pastikan file `.env` sudah ada di root proyek dan tidak di-commit ke Git (`.gitignore` harus memuat `.env`).
2. Pastikan parameter database pada `.env` mengarah ke database development lokal:
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=tokokita_db`
3. Jangan pernah menampilkan nilai `DB_PASSWORD`, `APP_KEY`, atau secret lainnya pada log, dokumentasi, maupun commit.
4. Pastikan `APP_KEY` sudah terisi (`php artisan key:generate` hanya jika masih kosong).
5. Jangan mengubah atau menimpa `.env.example` kecuali untuk menambahkan variabel konfigurasi baru tanpa nilai rahasia.

## 4. Laravel Breeze (Stack Blade & Tailwind CSS)

- Gunakan versi yang kompatibel dengan Laravel 10:
  ```bash
  composer require laravel/breeze:^1.29 --dev
  ```
- Install dengan stack Blade:
  ```bash
  php artisan breeze:install blade --no-interaction
  ```
- **Perhatian khusus setelah `breeze:install`:**
  - Breeze dapat menghasilkan atau menimpa file berikut: `app/Http/Controllers/Auth/*`, `app/Http/Controllers/ProfileController.php`, `app/Http/Requests/*`, `app/View/Components/*`, `resources/views/*`, `routes/auth.php`, `routes/web.php`, `tailwind.config.js`, `postcss.config.js`, `vite.config.js`, dan `package.json`.
  - Periksa `git status` dan `git diff` segera setelah instalasi untuk memastikan tidak ada migration, seeder, atau file dokumentasi TokoKita yang tertimpa atau terhapus.
  - Breeze menambahkan pengujian Feature/Auth di `tests/Feature/`.

## 5. Blade dan Tailwind CSS

- Konfigurasi Tailwind CSS berada di `tailwind.config.js` dan `postcss.config.js`.
- Entry point aset frontend berada di `resources/css/app.css` dan `resources/js/app.js`, dikelola oleh `vite.config.js`.
- Kompilasi aset produksi/verifikasi:
  ```bash
  npm install
  npm run build
  ```
- Pastikan direktori `public/build/manifest.json` terbentuk setelah `npm run build`.
- Untuk pengembangan interaktif dengan HMR dapat menggunakan `npm run dev`.

## 6. Prosedur Setup Proyek yang Sudah Tersedia

Gunakan urutan ini pada clone atau environment lokal baru (**jangan** menjalankan `composer create-project`):

1. Periksa versi PHP, Composer, Node.js, npm, dan status Git (`git status`).
2. Pasang dependensi PHP jika `vendor/` belum ada: `composer install`.
3. Salin `.env.example` ke `.env` (hanya jika `.env` belum ada) dan sesuaikan konfigurasi database development.
4. Pastikan `APP_KEY` terisi (`php artisan key:generate` jika kosong).
5. Periksa status migration (`php artisan migrate:status`) sebelum menjalankan migration apapun.
6. Sesuaikan `app/Models/User.php`, `RegisteredUserController`, dan `ProfileController` agar selaras dengan skema tabel `users` TokoKita (misalnya kolom `role`, `phone`, `avatar`, `is_active`, serta `SoftDeletes`).
7. Pasang aset frontend: `npm install && npm run build`.
8. Bersihkan cache jika diperlukan: `php artisan optimize:clear`.

## 7. Prosedur Pengujian Autentikasi

1. Pastikan server lokal dapat dijalankan (`php artisan serve`).
2. Verifikasi route autentikasi terdaftar (`php artisan route:list --path=login`, `register`, `logout`, `dashboard`, `profile`).
3. Uji halaman `GET /login` dan `GET /register` menghasilkan HTTP `200` dan memuat aset CSS Tailwind hasil build Vite (`public/build/assets/*.css`).
4. Uji **register** pengguna baru melalui form/HTTP dengan CSRF token yang valid:
   - Pastikan default `role` diset ke `buyer` (bukan `admin`/`seller`).
   - Pastikan akun baru tersimpan ke tabel `users` dengan password di-hash.
   - Bersihkan kembali data uji jika tidak ingin mengotori data seeder.
5. Uji **login** menggunakan akun seeder (role `buyer`, `seller`, atau `admin`):
   - Pastikan sesi terbentuk dan user diarahkan ke halaman setelah login (`/dashboard`).
6. Uji **logout** via `POST /logout`:
   - Pastikan sesi diinvalidasi dan user diarahkan kembali ke halaman utama/login.
   - Pastikan route `/dashboard` tidak dapat diakses setelah logout (redirect ke `/login`).
7. Verifikasi keamanan database setelah pengujian: jumlah tabel dan baris data seeder tetap utuh.

## 8. Larangan Keras

- **DILARANG** menjalankan `composer create-project` pada workspace proyek yang sudah ada.
- **DILARANG** menimpa, menghapus, atau mengubah migration yang sudah ada (termasuk `create_users_table.php`) tanpa persetujuan eksplisit pengguna.
- **DILARANG** menjalankan `php artisan migrate:fresh`, `migrate:reset`, `truncate`, atau `DROP DATABASE` tanpa persetujuan eksplisit pengguna.
- **DILARANG** menghapus atau merusak seeder yang sudah ada di `database/seeders/`.
- **DILARANG** menghapus folder dokumentasi (`docs/`), UML (`docs/uml/`), atau skill/rule (`.agent/`).
- **DILARANG** melakukan `git commit` atau `git push` tanpa instruksi pengguna.
