---
name: laravel-model
description: Panduan standar pembuatan dan pemeliharaan Model Eloquent Laravel 10 untuk proyek TokoKita berdasarkan struktur migration aktual, class diagram UML, dan kompatibilitas autentikasi Breeze.
---

# Skill: Laravel Model Eloquent (TokoKita)

Panduan ini digunakan saat membuat, memperbarui, atau memvalidasi Model Eloquent pada proyek **TokoKita** (Laravel `10.x`, MySQL `8.0+`).

## 1. Sumber Kebenaran (Single Source of Truth)

1. **Migration (`database/migrations/*.php`)** adalah sumber utama untuk nama tabel, kolom, tipe data, nullable, default, foreign key, index, `timestamps()`, dan `softDeletes()`.
2. **Class Diagram (`docs/uml/class-diagram.puml`)** dan Sequence Diagram menjadi acuan untuk nama method bisnis, tanggung jawab domain, dan konvensi relasi.
3. Jika ditemukan perbedaan antara UML dan migration, **ikuti struktur aktual migration**, lalu catat ketidaksesuaian tersebut di laporan.
4. **Dilarang keras** mengarang kolom, tabel, atau relasi yang tidak didukung oleh foreign key / struktur tabel aktual.

## 2. Konvensi Penamaan Model & Relasi

- **Model:** `PascalCase` singular (contoh: `User`, `Store`, `OrderItem`, `ProductVariant`, `MonthlySalesSummary`).
- **Nama tabel:** `snake_case` plural (ditentukan otomatis oleh Laravel atau eksplisit `$table` bila perlu, misalnya `protected $table = 'sessions';`).
- **Foreign key:** sesuai kolom aktual di migration (umumnya `snake_case` singular + `_id`, misalnya `store_id`, `buyer_id`, `processed_by`).
- **Relasi tunggal (`belongsTo`, `hasOne`):** `camelCase` singular (`store()`, `buyer()`, `payment()`, `voucher()`).
- **Relasi jamak (`hasMany`, `belongsToMany`):** `camelCase` plural (`products()`, `orderItems()`, `reviews()`, `statusLogs()`).
- **Query Scope:** prefix `scope` + `PascalCase` (`scopeActive()`, `scopePaid()`, `scopeByStatus()`).

## 3. Standar Atribut Model

- **`$table`:** tulis eksplisit bila non-standar atau untuk kejelasan pada tabel khusus.
- **`$fillable`:** daftar seluruh kolom yang boleh di-mass-assign (kecuali PK `id`, `created_at`, `updated_at`, `deleted_at`).
- **`$hidden`:** untuk kolom sensitif seperti `password`, `remember_token`, atau `payload` bila relevan.
- **`$casts`:**
  - Nominal uang `decimal(15,2)` / `decimal(12,2)` → `'decimal:2'`
  - Boolean → `'boolean'`
  - Integer/count → `'integer'`
  - Tanggal/timestamp → `'date'` atau `'datetime'`
  - JSON → `'array'`
  - Password pada `User` → `'hashed'`
- **`public $timestamps = false;`** untuk tabel *append-only* yang **tidak** memiliki `updated_at` (`stock_mutations`, `order_status_logs`, `store_balance_logs`, `audit_logs`), serta tabel khusus Laravel seperti `password_reset_tokens` dan `sessions`.
- **`const UPDATED_AT = null;`** dapat digunakan jika tabel hanya memiliki `created_at`, atau definisikan `'created_at' => 'datetime'` pada `$casts` dengan `public $timestamps = false;`.
- **`SoftDeletes`:** gunakan `use SoftDeletes;` **hanya** pada tabel yang memiliki kolom `deleted_at` (`users`, `stores`, `products`).

## 4. Standar Relasi Eloquent

- Gunakan tipe kembalian eksplisit PHP 8.1+ (`BelongsTo`, `HasMany`, `HasOne`, `BelongsToMany`).
- Selalu tentukan foreign key dan local/owner key bila tidak mengikuti default Laravel (contoh: `orders.buyer_id` → `belongsTo(User::class, 'buyer_id')`, `orders.payment_group_code` → `belongsTo(Payment::class, 'payment_group_code', 'payment_group_code')`).
- Hindari relasi duplikat atau melingkar yang tidak diperlukan.

## 5. Standar Scope Query & Method Bisnis

- Scope query harus ringkas, dapat dirangkai (*chainable*), dan hanya memfilter kolom yang benar-benar ada.
- Method bisnis di Model harus berupa helper domain murni (pengecekan status, kalkulasi sederhana, atau representasi atribut), misalnya `isActive()`, `isPaid()`, `isExpired()`, `canBeReviewed()`.
- Logika transaksi kompleks yang melibatkan banyak Model, database transaction, payment gateway, atau mutasi saldo **tetap menjadi tanggung jawab Service Layer** (jangan dipindah ke Controller dan jangan membuat Service Pertemuan 4 pada tahap Model).

## 6. Kompatibilitas Autentikasi Breeze & File Existing

- Pada `app/Models/User.php`, **jangan** menghapus atau menimpa:
  - `extends Authenticatable`
  - `HasApiTokens, HasFactory, Notifiable, SoftDeletes`
  - `$fillable` autentikasi (`name`, `email`, `password`, `phone`, `role`, `avatar`, `is_active`)
  - `$hidden` (`password`, `remember_token`)
  - `$casts` (`email_verified_at`, `is_active`, `password => hashed`)
  - `isAdmin()`, `isSeller()`, `isBuyer()`
- Jangan mengubah file migration maupun seeder pada tahap pembuatan Model.

## 7. Prosedur Validasi Model

1. Jalankan `php -l` pada seluruh file di `app/Models/`.
2. Jalankan `composer dump-autoload` agar classmap & PSR-4 bersih.
3. Uji pemuatan seluruh Model dan eksekusi relasi utama secara *read-only* menggunakan `php artisan tinker`.
4. Verifikasi jumlah baris tabel utama sebelum dan sesudah pengujian tidak berubah.
5. Jangan menjalankan `migrate:fresh`, `db-reset`, `db:seed`, `truncate`, atau query hapus/ubah data saat validasi.
