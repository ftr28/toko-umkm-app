# Workflow: Generate CRUD Modul TokoKita

**File:** `.agent/workflows/generate-crud.md`  
**Deskripsi:** Workflow reusable Antigravity untuk menghasilkan CRUD modul baru secara konsisten pada proyek Laravel 10 TokoKita (backend, authorization, Blade Emerald, dan Feature Test terisolasi).

> [!NOTE]
> **Contoh pemanggilan:**  
> `/generate-crud nama=Supplier`  
> Nama `Supplier` di atas **hanya contoh** penggunaan workflow dan bukan perintah untuk membuat modul Supplier saat workflow ini dibaca/divalidasi.

---

## Parameter Input

| Parameter | Wajib | Contoh | Keterangan |
|---|---|---|---|
| `nama` | Ya | `Supplier` | Nama entitas tunggal dalam PascalCase (atau akan dinormalisasi). |
| `role` | Opsional | `admin` / `seller` / `buyer` | Aktor pemilik akses modul. Jika tidak diberikan, tanyakan/tentukan dari Use Case sebelum menulis kode. |

### Aturan Konversi Nama
Dari `nama=Supplier`, turunkan secara konsisten:
- **PascalCase (singular):** `Supplier` → Model `App\Models\Supplier`, Controller `SupplierController`, Policy `SupplierPolicy`, FormRequest `StoreSupplierRequest` & `UpdateSupplierRequest`.
- **camelCase (singular / plural):** `$supplier` / `$suppliers`.
- **snake_case (plural):** `suppliers` → nama tabel database & prefix route/view.
- **kebab-case (plural):** `suppliers` → URI route.

## Prasyarat

- Workspace: `d:\laragon\www\toko-umkm-app` (Laravel 10.50.5, PHP 8.2, MySQL, Breeze, Blade + Tailwind CSS).
- Database utama: `tokokita_db` (jangan disentuh oleh testing).
- Database testing: `tokokita_test` (dilindungi guard di `tests/TestCase.php`).
- Layout master tersedia di `resources/views/layouts/app.blade.php` dengan tema **Emerald** (`rounded-xl`, border/shadow ringan).
- Komponen dashboard/status tersedia di `resources/views/components/dashboard/`.

---

## Instruksi Langkah Demi Langkah

### A. Validasi Input Entitas
1. Pastikan parameter `nama` tersedia.
2. Normalisasi nama ke PascalCase, camelCase, snake_case plural, dan kebab-case plural sesuai konvensi Laravel.
3. Tentukan target:
   - Migration: `database/migrations/YYYY_MM_DD_HHMMSS_create_{table}_table.php`
   - Model: `app/Models/{Entity}.php`
   - Controller: `app/Http/Controllers/{Role}/{Entity}Controller.php`
   - Form Request: `app/Http/Requests/{Role}/Store{Entity}Request.php` & `Update{Entity}Request.php`
   - Policy: `app/Policies/{Entity}Policy.php`
   - View: `resources/views/{role}/{plural}/` (`index`, `create`, `edit`, `show`, `_form`)
   - Feature Test: `tests/Feature/{Role}{Entity}CrudTest.php`
4. Jika parameter, role, atau kebutuhan bisnis belum jelas, **minta klarifikasi** kepada pengguna sebelum menulis kode.

### B. Audit Duplikasi
1. Periksa apakah file berikut sudah ada untuk entitas terkait:
   - `database/migrations/*create_{table}_table.php`
   - `app/Models/{Entity}.php`
   - `app/Http/Controllers/**/{Entity}Controller.php`
   - `app/Http/Requests/**/*{Entity}Request.php`
   - `app/Policies/{Entity}Policy.php`
   - `routes/web.php` (prefix/name `{plural}`)
   - `resources/views/**/{plural}/`
2. Jika entitas sudah ada:
   - **Jangan menimpa** atau menggandakan file.
   - Laporkan daftar file yang ditemukan.
   - Tanyakan kepada pengguna apakah ingin melengkapi modul yang sudah ada.
   - **Jangan membuat migration duplikat.**

### C. Analisis Kebutuhan & Skema
1. Baca referensi proyek jika tersedia:
   - `docs/uml/use-case.puml`
   - `docs/uml/class-diagram.puml`
   - `docs/database/erd.dbml`
2. Identifikasi kolom, tipe data, nullable, default, unique, index, foreign key, soft delete, status/enum, dan relasi.
3. Jika skema entitas belum tersedia di dokumentasi maupun permintaan pengguna, **jangan mengarang kolom bisnis secara otomatis** — minta spesifikasi terlebih dahulu.
4. Tentukan hak akses secara eksplisit per role (`admin`, `seller`, `buyer`). Jangan memberi akses ke semua role secara default.

### D. Generate Migration
1. Buat migration baru dengan `php artisan make:migration create_{table}_table` sesuai skema yang sudah dikonfirmasi.
2. Gunakan `foreignId()->constrained()` untuk FK, index pada kolom filter/pencarian, `unique()` bila relevan, dan `softDeletes()` hanya jika aturan bisnis membutuhkannya.
3. **Jangan mengedit migration lama** yang sudah berjalan.
4. **Jangan menjalankan** `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `db:seed` secara otomatis.

### E. Generate Model
1. Buat `app/Models/{Entity}.php` dengan trait `HasFactory` (dan `SoftDeletes` jika tabel mendukung).
2. Definisikan `$fillable` secara eksplisit (hindari field sensitif/internal yang tidak boleh diisi user).
3. Lengkapi `$casts`, relasi Eloquent (`belongsTo`, `hasMany`, dll.), dan query scope jika diperlukan.
4. Ikuti konvensi model proyek di `.agent/skills/laravel-model/SKILL.md`.

### F. Generate Form Request
1. Buat `Store{Entity}Request` dan `Update{Entity}Request` pada namespace role terkait.
2. Implementasikan `authorize()` sesuai Policy/role dan `rules()` sesuai migration aktual (required, tipe data, panjang maks., `unique` dengan ignore ID saat update, `exists` untuk FK).
3. Gunakan pesan validasi Bahasa Indonesia yang jelas.
4. Jangan menduplikasi logika validasi di controller.

### G. Generate Policy & Daftarkan Route
1. Buat `app/Policies/{Entity}Policy.php` bila diperlukan (terutama isolasi kepemilikan data Seller/Buyer) dan daftarkan di `app/Providers/AuthServiceProvider.php`.
2. Tambahkan route ke `routes/web.php` di dalam grup middleware yang sesuai (`['auth', 'active', 'role:{role}']`).
3. Gunakan nama route konsisten (`{role}.{plural}.index|create|store|show|edit|update|destroy`).
4. Jangan membuat route `destroy` bila aturan bisnis melarang penghapusan.
5. Pastikan tidak ada konflik URI, nama route duplikat, atau perubahan pada route modul lama.

### H. Generate Controller
1. Buat Resource Controller mengikuti pola `.agent/skills/laravel-crud/SKILL.md`.
2. Gunakan Form Request, authorization (`$this->authorize()` / `authorizeResource()`), eager loading (`with()` / `withCount()`), dan `paginate()`.
3. Gunakan `DB::transaction()` untuk operasi multi-tabel.
4. Gunakan redirect dengan flash message Bahasa Indonesia (`->with('success', ...)` / `->with('error', ...)`).
5. Jangan menggunakan `$request->all()` untuk mass assignment; selalu gunakan `$request->validated()`.

### I. Generate Blade View (Tema Emerald)
1. Buat view di `resources/views/{role}/{plural}/`:
   - `index.blade.php` — header + deskripsi + tombol tambah, form filter/pencarian (bila diperlukan), tabel responsif (`overflow-x-auto`), badge status, aksi Detail/Edit/Hapus dengan konfirmasi, empty state informatif, dan pagination kondisional (`@if ($items->hasPages())`).
   - `create.blade.php` & `edit.blade.php` — card `rounded-xl` dengan `border border-gray-100 shadow-sm`, `@csrf`, `@method('PUT')` pada edit, tombol primary Emerald (`bg-emerald-600 hover:bg-emerald-700`) dan secondary (`Batal`).
   - `_form.blade.php` — input dengan `old()`, `@error(...)`, label jelas, fokus `focus:border-emerald-500 focus:ring-emerald-500`.
   - `show.blade.php` — card detail (`dl` grid), tombol Edit/Kembali sesuai authorization.
2. Gunakan `<x-app-layout>` dan manfaatkan komponen yang sudah ada di `resources/views/components/dashboard/`.
3. Pastikan responsif desktop, tablet, dan mobile; jangan menambahkan CDN atau library baru.
4. Perbarui navigasi/sidebar (`resources/views/components/sidebar.blade.php`) **hanya** untuk role yang berhak.

### J. Generate Feature Test
1. Buat `tests/Feature/{Role}{Entity}CrudTest.php`.
2. Gunakan `UserFactory` dan strategi database testing yang aman (`DatabaseTransactions` atau `RefreshDatabase` hanya pada `tokokita_test`).
3. Uji:
   - Redirect guest ke `/login`.
   - Penolakan user tidak aktif dan role lain (`403`).
   - Isolasi kepemilikan data (jika relevan).
   - List, search/filter, pagination, create, show, update, delete (bila tersedia).
   - Validasi field wajib dan unique constraint.
4. **Jangan pernah** mem-bypass pengamanan database `tokokita_test` di `tests/TestCase.php`.

### K. Validasi Akhir
Setelah modul nyata selesai dibuat, jalankan:
```powershell
php artisan route:list --except-vendor
php artisan view:clear
php artisan view:cache
npm run build
php artisan test --filter={Role}{Entity}CrudTest
php artisan test
git status --short
git diff --check
```
Periksa:
- Tidak ada duplicate route atau konflik URI.
- Seluruh variabel controller cocok dengan Blade.
- Seluruh `route()` di Blade valid.
- Middleware dan Policy aktif sesuai role.
- Tidak ada perubahan tidak sengaja pada modul lain.

---

## Pemeriksaan Keamanan Wajib

- **DILARANG** menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `db:seed` pada `tokokita_db`.
- **DILARANG** mengubah `.env`, kredensial database, atau pengaman `tests/TestCase.php`.
- **DILARANG** menyembunyikan tombol di Blade sebagai satu-satunya pengamanan — wajib gunakan middleware dan Policy di backend.
- **DILARANG** melakukan `git commit` atau `git push` tanpa persetujuan pengguna.

---

## Format Laporan Akhir

Setelah menjalankan workflow pada sebuah entitas, laporkan:
1. Nama entitas & normalisasi penamaan.
2. File yang dibuat.
3. File yang diubah.
4. Route yang dihasilkan.
5. Hak akses setiap role (`admin`, `seller`, `buyer`, `guest`).
6. Ringkasan kolom dan relasi database.
7. Hasil validasi (`route:list`, `view:cache`, `npm run build`).
8. Hasil testing (modul terkait & full test pada `tokokita_test`).
9. Fitur yang belum dibuat / ditunda.
10. Potensi konflik atau hal yang memerlukan persetujuan.
11. Status Git (`git status --short`).
