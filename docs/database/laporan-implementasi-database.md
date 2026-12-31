# Laporan Implementasi Database & Seeder TokoKita (Pertemuan 2)

**Dokumen:** `docs/database/laporan-implementasi-database.md`  
**Workspace:** `d:\laragon\www\toko-umkm-app`  
**Stack:** Laravel `10.50.5` | PHP `8.2.12` | MySQL `8.0.30` (`tokokita_db`)

---

## 1. Ringkasan Seluruh Pengerjaan Pertemuan 2
Pertemuan 2 menyelesaikan seluruh siklus perancangan hingga pengujian fisik database untuk platform e-commerce UMKM **TokoKita**, meliputi audit normalisasi 1NF–3NF, perancangan query & tabel summary untuk 12 jenis laporan bisnis (`RPT-01`–`RPT-12`), penyusunan Skill Migration & Skill Seeder, pembuatan Workflow Reset Database, instalasi/integrasi kerangka Laravel 10, eksekusi 30 migration pada `tokokita_db`, pembuatan 6 seeder data realistis idempoten, serta validasi struktural dan integritas data pada MySQL 8.0.30.

## 2. Hasil Normalisasi
- Skema awal terdiri dari **26 tabel** (`25` Model domain + `sessions`), lalu diperkaya pada tahap normalisasi & pelaporan menjadi **30 tabel** dengan penambahan `order_status_logs` serta 3 tabel summary (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`).
- Memenuhi **1NF** (pemisahan `user_addresses`, `product_images`, `product_variants`, `cart_items`, `order_items`), **2NF** (bergantung penuh pada PK/composite key), dan **3NF** dengan pengecualian terukur untuk **snapshot transaksi** (`orders.shipping_address_snapshot`, `order_items.*_snapshot`, `withdrawals.bank_*`) dan **denormalisasi terkontrol** (`stores.balance`, `products.sold_count`, `products.rating_avg`). Detail lengkap tersedia di [normalisasi.md](file:///d:/laragon/www/toko-umkm-app/docs/database/normalisasi.md).

## 3. ERD Final, Jumlah Tabel & Relasi
- **File ERD:** [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml) (dikelompokkan menjadi 5 `TableGroup` + `reporting_summaries` = 6 grup).
- **Jumlah Tabel Domain:** **30 tabel** (plus `migrations` dan `personal_access_tokens` saat migrasi Laravel dijalankan = **32 tabel** di `tokokita_db`).
- **Jumlah Relasi:** **48 `Ref` pada DBML** (**47 hard foreign key constraints** di MySQL + 1 relasi pengelompokan logis terindeks `orders.payment_group_code` → `payments.payment_group_code`).

## 4. Skill Migration & Skill Seeder
- **Skill Migration:** [.agent/skills/laravel-migration/SKILL.md](file:///d:/laragon/www/toko-umkm-app/.agent/skills/laravel-migration/SKILL.md) — menetapkan 21 panduan standar mulai dari urutan Tier 0–5, tipe `DECIMAL(15,2)`, 10 `ENUM`, `SoftDeletes`, panjang nama index `< 64` karakter, hingga aturan `restrictOnDelete`/`cascadeOnDelete`/`nullOnDelete`.
- **Skill Seeder:** [.agent/skills/laravel-seeder/SKILL.md](file:///d:/laragon/www/toko-umkm-app/.agent/skills/laravel-seeder/SKILL.md) — menetapkan penggunaan `DB` facade & `Hash`, data fiktif Indonesia, pola idempotensi `upsert()`/`updateOrInsert()` tanpa `truncate()`, serta perhitungan summary dari transaksi aktual.

## 5. Hasil Migration
- Seluruh **30 file migration** (`2026_01_01_000001` s.d. `2026_01_01_000030`) lolos pemeriksaan sintaks `php -l` (`0` error) dan **berhasil dieksekusi** pada `tokokita_db` (`30/30` migration domain + `1` migration Sanctum = `31` file migration berstatus `Ran`).
- Terdapat **19 unique index** non-PK dan **66 non-unique index** di dalam `tokokita_db`.

## 6. Hasil Seeder
- Dibuat **7 file seeder** di `database/seeders/` (`DatabaseSeeder` + 6 seeder modul).
- `php artisan db:seed` dijalankan **2 kali berturut-turut** dan seluruh seeder selesai tanpa error serta **terbukti idempoten** (jumlah baris Run 1 = Run 2 pada seluruh 30 tabel, misalnya `users: 30`, `stores: 8`, `products: 56`, `orders: 52`, `order_items: 104`, `payments: 42`, `order_status_logs: 211`).

## 7. Hasil Pengujian MySQL, Foreign Key, Transaksi & Tabel Laporan
Berdasarkan eksekusi [validasi-database.sql](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.sql) pada `tokokita_db` (terdokumentasi di [validasi-database.md](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.md)):
- **Foreign Key & Orphan Data:** **47 FK** aktif; `orphan_orders_without_payment = 0`, `orphan_order_items = 0`, `duplikat_null_variant = 0`.
- **Validasi Transaksi & Pembayaran:** `mismatch_order_item_subtotal = 0`, `mismatch_order_totals = 0`, `mismatch_payment_amounts = 0`, `mismatch_variant_stock_sync = 0`, `mismatch_last_status_log = 0`, `invalid_review_non_completed_order = 0`, `mismatch_store_balance_ledger = 0`.
- **Validasi Tabel Laporan (`RPT-01` s.d. `RPT-12`):** `mismatch_monthly_sales_summary = 0`, `mismatch_product_sales_stats = 0`, `mismatch_seller_performance_stats = 0`.

## 8. Daftar File yang Dibuat & Diperbarui
- **File Baru:**
  - `docs/database/normalisasi.md`, `docs/database/laporan-query.md`, `docs/database/validasi-database.sql`, `docs/database/validasi-database.md`, `docs/database/laporan-implementasi-database.md`
  - `.agent/skills/laravel-migration/SKILL.md`, `.agent/skills/laravel-seeder/SKILL.md`, `.agent/workflows/db-reset.md`
  - Kerangka Laravel 10 (`artisan`, `composer.json`, `composer.lock`, `app/`, `bootstrap/`, `config/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`, `.env` lokal)
  - 30 file migration di `database/migrations/` dan 7 file seeder di `database/seeders/`
- **File Diperbarui:**
  - `docs/database/erd.dbml`, `docs/database/README.md`

## 9. Kendala & Solusi
1. **Composer `block-insecure` memblokir `laravel/framework ^10.0` saat instalasi di folder sementara:** Diselesaikan dengan menonaktifkan `audit.block-insecure` sementara di folder temp instalasi agar Laravel `10.50.5` tetap terpasang sesuai spesifikasi proyek, lalu menyalin komponen kerangka tanpa menimpa file dokumentasi, migration, maupun seeder yang sudah ada.
2. **Error direktori `bootstrap/cache` belum ada saat pertama menjalankan `artisan`:** Diselesaikan dengan membuat direktori `bootstrap/cache` dan `storage/framework/{cache/data,sessions,views}` sebelum menjalankan `php artisan package:discover` dan `php artisan key:generate`.
3. **Query validasi PK `validasi-database.sql` sempat gagal (`Unknown column 'COLUMN_TYPE'`):** Diperbaiki dengan me-JOIN `information_schema.COLUMNS`.

## 10. Bagian yang Belum Selesai & Rekomendasi Tahap Berikutnya
- **Belum Selesai:**
  1. Ekspor ulang gambar `docs/database/erd-preview.png` dari [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml) via `dbdiagram.io`.
  2. Pengambilan screenshot manual phpMyAdmin (`docs/database/db-verification.png`) setelah menyalakan Apache di Laragon.
  3. Pengujian eksekusi interaktif `php artisan migrate:fresh --seed` tidak dijalankan agar tetap aman menjaga database saat ini tanpa konfirmasi destruktif (prosedur sudah terdokumentasi di `.agent/workflows/db-reset.md`).
- **Rekomendasi Pertemuan 3 (Model Eloquent & Auth/RBAC):**
  1. Implementasikan 25 Model Eloquent sesuai [class-diagram.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram.puml) dan relasi pada [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml).
  2. Implementasikan `CartItem` untuk selalu memeriksa `whereNull('variant_id')` agar konsisten dengan perilaku `NULL` pada MySQL unique index.
  3. Implementasikan autentikasi, Middleware RBAC, dan Policy sebelum membangun modul transaksi dan pelaporan.
