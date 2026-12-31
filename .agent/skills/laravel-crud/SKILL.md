---
name: laravel-crud
description: Panduan standar implementasi Resource Controller, Form Request, Policy, Route Model Binding, Blade CRUD, dan Feature Test pada proyek TokoKita (Laravel 10).
---

# Skill: Laravel CRUD & Authorization (TokoKita)

Panduan ini menjadi standar resmi saat membangun modul CRUD pada proyek **TokoKita** (Laravel `10.x`, PHP `8.1+`, Blade + Tailwind CSS, MySQL `8.0+`).

## 1. Sumber Struktur Data

- Selalu gunakan **migration aktual** (`database/migrations/*.php`) sebagai acuan kolom, tipe data, panjang string, nullable, unique constraint, foreign key, enum, dan `SoftDeletes`.
- Jangan mengarang kolom atau mengubah migration tanpa persetujuan eksplisit.

## 2. Resource Controller & Route Model Binding

- Gunakan Resource Controller dengan pemisahan namespace peran (`Admin\*`, `Seller\*`, `Buyer\*`).
- Manfaatkan Route Model Binding untuk parameter entity (`Category $category`, `Store $store`, `StoreCategory $storeCategory`).
- Gunakan Eloquent dengan eager loading (`with(...)`) dan `withCount(...)` untuk menghindari N+1 query.
- Selalu gunakan pagination (`paginate(10)->withQueryString()`) pada halaman index.
- Kembalikan redirect disertai flash message (`with('success', ...)` atau `with('error', ...)`).

## 3. Form Request & Validation Rules

- Setiap operasi tulis (`store`, `update`) wajib menggunakan **Form Request** terpisah.
- Terapkan method `authorize(): bool` di Form Request (selain Policy di Controller).
- Gunakan `Rule::unique(...)` dengan `->ignore($model->id)` pada operasi update agar unique validation mempertimbangkan record aktif.
- Untuk unique komposit (contoh: `store_categories` per `(store_id, slug)`), gunakan `->where(fn ($q) => $q->where('store_id', $storeId))`.
- Jangan pernah menerima field sensitif/kepemilikan dari form pengguna (seperti `user_id`, `store_id`, `balance`, `status`, `verified_at` pada form Seller).

## 4. Policy & Ownership Authorization

- Daftarkan setiap Policy di `app/Providers/AuthServiceProvider.php`.
- Role middleware memastikan area peran; **Policy memastikan kepemilikan record** (`$this->authorize(...)`).
- Cegah akses lintas toko/pengguna meskipun sama-sama berperan `seller` atau `buyer`.

## 5. Mass Assignment, Delete & Soft Delete

- Isi data ke Model hanya dari `$request->validated()` ditambah field sistem yang ditetapkan server (seperti `user_id` dari `$request->user()->id` atau `slug` yang di-generate).
- Sebelum menghapus record induk yang memiliki foreign key `restrictOnDelete()` (seperti `categories` yang dirujuk `products`), periksa relasi (`$category->products()->exists()`) dan tolak dengan pesan error ramah (sarankan menonaktifkan jika tersedia `is_active`).
- Untuk Model dengan `SoftDeletes` (`Store`, `Product`, `User`), gunakan penghapusan lembut secara default; jangan `forceDelete()` tanpa alasan khusus.
- Gunakan `DB::transaction()` bila sebuah aksi mengubah lebih dari satu tabel secara atomik.

## 6. Standar Blade CRUD

- Gunakan layout Breeze (`<x-app-layout>`) dan utilitas Tailwind CSS lokal (tanpa CDN eksternal).
- Wajib menyertakan `@csrf`, `@method('PUT'|'PATCH'|'DELETE')`, `old(...)`, pesan error `@error(...)`, flash message sukses/gagal, pagination (`{{ $items->links() }}`), empty state, dan tombol kembali.
- Gunakan partial `_form.blade.php` yang reusable untuk `create` dan `edit`.
- Hanya tampilkan navigasi ke route yang benar-benar sudah terdaftar.

## 7. Standar Pengujian (Feature Test)

- Uji jalur sukses, validasi wajib & unique, pencarian/pagination, hak akses role (`403`/redirect `/login`), serta isolasi kepemilikan lintas pengguna.
- **Dilarang keras** menjalankan `RefreshDatabase` atau `migrate:fresh` terhadap database utama `tokokita_db`. Gunakan `DatabaseTransactions` agar setiap test selalu di-*rollback* otomatis atau gunakan database testing terpisah.
