---
name: laravel-authorization
description: Panduan standar implementasi Role Middleware, status akun aktif, Authorization (RBAC & ownership), routing dashboard, dan pengujian hak akses pada proyek TokoKita (Laravel 10).
---

# Skill: Laravel Authorization & Role Middleware (TokoKita)

Panduan ini menjadi standar resmi untuk implementasi **Role-Based Access Control (RBAC)**, middleware status akun, pemisahan dashboard per role, dan otorisasi data pada proyek **TokoKita** (Laravel `10.x`, Blade + Tailwind CSS, MySQL `8.0+`).

## 1. Peran Pengguna (Roles)

Nilai `users.role` sesuai migration aktual (`enum('admin', 'seller', 'buyer')`, default `'buyer'`):

- **Admin (`admin`):** Pengelola platform (dashboard platform, verifikasi toko, pembayaran manual, komplain, pencairan dana, master data).
- **Seller (`seller`):** Pemilik toko UMKM (dashboard toko, kelola toko/produk/pesanan/voucher/saldo miliknya sendiri).
- **Buyer (`buyer`):** Pembeli umum (dashboard pembeli, alamat, keranjang, pesanan, ulasan, komplain miliknya sendiri).

Gunakan helper yang sudah tersedia pada `App\Models\User`: `isAdmin()`, `isSeller()`, `isBuyer()`, dan `dashboardRouteName()`. Jangan pernah menentukan role dengan hardcode email.

## 2. Role Middleware & Akun Aktif

- **`auth`:** Memastikan pengguna sudah terautentikasi via session Breeze.
- **`active` (`App\Http\Middleware\EnsureUserIsActive`):** Memastikan `users.is_active === true`. Jika akun dinonaktifkan saat sesi masih terbuka, paksa logout, invalidasi sesi, regenerasi CSRF token, lalu redirect ke `/login`.
- **`role` (`App\Http\Middleware\CheckRole`):** Menerima satu atau lebih role (`role:admin`, `role:seller`, `role:buyer`, atau `role:admin,seller`). Jika role pengguna tidak cocok, kembalikan `403 Forbidden`.
- Kedua alias (`role` dan `active`) wajib didaftarkan pada `$middlewareAliases` di `app/Http/Kernel.php`.

## 3. Prinsip Authorization & Kepemilikan Data

1. **Authentication** (`auth`) memastikan identitas pengguna.
2. **Role Middleware** (`role:*`) memastikan pengguna hanya masuk ke area perannya; jangan mengandalkan penyembunyian menu Blade sebagai keamanan.
3. **Ownership / Policy:** Saat fitur CRUD ditambahkan pada tahap berikutnya, gunakan Laravel **Policy** (`$this->authorize(...)`) untuk memastikan Seller hanya mengubah data tokonya sendiri dan Buyer hanya mengakses data miliknya sendiri.
4. **Form Request:** Validasi input dan otorisasi awal request (`authorize(): bool`) dilakukan di Form Request, bukan menumpuk logika di Controller.

## 4. Pemisahan Tanggung Jawab (MVC + Service)

- **Controller:** Mengambil request terotorisasi, memanggil Model/Service, dan mengembalikan View atau Redirect. Dashboard Controller bersifat **read-only** dan tidak boleh mengubah database.
- **Model:** Relasi Eloquent, `$fillable`, `$casts`, query scope, dan helper domain murni.
- **Service Layer:** Logika transaksi kompleks lintas-tabel menggunakan `DB::transaction()` (mis. checkout *split-order*, mutasi stok & saldo atomik) pada tahap berikutnya.

## 5. Konvensi Route & Blade

- Kelompokkan route berdasarkan area peran dengan prefix dan name konsisten:
  - `admin.*` (`/admin/...`) → `middleware(['auth', 'active', 'role:admin'])`
  - `seller.*` (`/seller/...`) → `middleware(['auth', 'active', 'role:seller'])`
  - `buyer.*` (`/buyer/...`) → `middleware(['auth', 'active', 'role:buyer'])`
- Pertahankan `/dashboard` (`name('dashboard')`) sebagai redirector umum berdasarkan `dashboardRouteName()` agar kompatibel dengan Laravel Breeze.
- Pada navigasi Blade, tampilkan **hanya** menu yang route-nya sudah tersedia; jangan menautkan route fiktif.
- Selalu sediakan *empty state* ketika relasi opsional (mis. Seller belum memiliki toko atau Buyer belum memiliki pesanan) bernilai kosong.

## 6. Standar Pengujian (Feature Test) & Keamanan

- Uji akses Guest (redirect `/login`), akses sesuai role (`200`), akses lintas role (`403`), redirect pasca-login, logout, registrasi (`role = buyer`, `is_active = true`), akun tidak aktif, serta isolasi data Seller & Buyer.
- **Dilarang keras** menjalankan `RefreshDatabase` atau `migrate:fresh` terhadap database utama `tokokita_db`. Gunakan `DatabaseTransactions` (yang selalu di-*rollback*) atau database testing terpisah.
- Jangan pernah menampilkan password asli, `APP_KEY`, atau isi rahasia `.env` di log, dokumentasi, maupun laporan.
