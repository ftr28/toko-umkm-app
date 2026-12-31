# Hasil Pengujian & Validasi Database Fisik: TokoKita

**Dokumen:** `docs/database/validasi-database.md`  
**Skrip SQL:** [validasi-database.sql](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.sql)  
**Target Database:** `tokokita_db` (MySQL `8.0.30`, `utf8mb4` / `utf8mb4_unicode_ci`)  
**Laravel Framework:** `10.50.5` | **PHP:** `8.2.12` (CLI)

---

## 1. Ringkasan Hasil Validasi Struktural (`tokokita_db`)

| Aspek Pemeriksaan | Hasil Aktual | Status |
| :--- | :--- | :---: |
| **`SHOW TABLES`** | **32 tabel** terpasang (`30` tabel domain & summary TokoKita + `2` tabel tambahan Laravel: `migrations` dan `personal_access_tokens` dari Sanctum). | Lolos |
| **Primary Key** | Seluruh 32 tabel memiliki PK (`bigint unsigned` pada 29 tabel domain + `personal_access_tokens`; `int unsigned` pada `migrations`; `varchar(255)` pada `password_reset_tokens.email` & `sessions.id`). | Lolos |
| **Foreign Key (`REFERENTIAL_CONSTRAINTS`)** | **47 hard foreign key constraints** terpasang sesuai `erd.dbml`, dengan aturan `RESTRICT` (21 FK), `CASCADE` (16 FK), dan `SET NULL` (10 FK). | Lolos |
| **Unique Constraint** | **19 unique index** non-PK terpasang (`uq_users_email`, `uq_stores_slug`, `uq_stores_user_id`, `uq_products_slug`, `uq_orders_order_number`, `uq_payments_group_code`, `uq_cart_items_product_variant`, `uq_monthly_sales_store_period`, `uq_prod_stats_item_period`, `uq_seller_perf_store_period`, dll.). | Lolos |
| **Index Non-Unique** | **66 index non-unique** (termasuk index filter status, tanggal, user, toko, SKU, dan laporan). | Lolos |
| **Tipe Data Keuangan (`DECIMAL`)** | **30 kolom `decimal`** (`decimal(15,2)`, `decimal(12,2)`, `decimal(3,2)`); **0 kolom `float`/`double`**. | Lolos |
| **Kolom `ENUM`** | **11 kolom `enum`** pada 10 tabel (`users.role`, `stores.status`, `stock_mutations.type`, `vouchers.type`, `orders.status`, `order_status_logs.to_status`, `payments.method`, `payments.status`, `store_balance_logs.type`, `withdrawals.status`, `complaints.status`). | Lolos |
| **Timestamps & Soft Deletes** | Tabel operasional memakai `created_at` & `updated_at`; ledger *append-only* (`stock_mutations`, `order_status_logs`, `store_balance_logs`, `audit_logs`) memakai `created_at` saja; `users`, `stores`, dan `products` memiliki `deleted_at`. | Lolos |

---

## 2. Jumlah Baris Data Aktual Hasil Seeding (Run 1 & Idempotensi Run 2)

Setelah menjalankan `php artisan db:seed` sebanyak **2 kali berturut-turut**, jumlah baris data tetap konsisten tanpa duplikasi:

| No | Tabel | Target Minimum | Jumlah Aktual (Run 1 & Run 2) | Keterangan |
| :---: | :--- | :---: | :---: | :--- |
| 1 | `users` | 30 | **30** | `2` admin, `8` seller, `20` buyer |
| 2 | `password_reset_tokens` | - | **0** | Tabel token reset kata sandi |
| 3 | `sessions` | - | **0** | Tabel sesi runtime Laravel |
| 4 | `user_addresses` | 25 | **25** | Alamat pengiriman fiktif Indonesia |
| 5 | `stores` | 8 | **8** | 8 toko UMKM berstatus `active` |
| 6 | `categories` | 10 | **10** | Kategori produk global |
| 7 | `store_categories` | 15 | **16** | Etalase internal (2 per toko) |
| 8 | `products` | 50 | **56** | 7 produk per toko UMKM |
| 9 | `product_images` | 60 | **72** | 56 foto utama + 16 foto tambahan |
| 10 | `product_variants` | 30 | **32** | 2 varian pada 16 produk bervarian |
| 11 | `stock_mutations` | 40 | **45** | Mutasi stok keluar & pengembalian batal |
| 12 | `carts` | 10 | **10** | Keranjang aktif pembeli |
| 13 | `cart_items` | 20 | **20** | 10 non-varian (`NULL`) + 10 varian |
| 14 | `couriers` | 5 | **5** | JNE, J&T, SiCepat, POS, AnterAja |
| 15 | `courier_services` | 15 | **15** | 3 layanan per kurir |
| 16 | `shipping_rates` | 30 | **45** | 30 rute kota + 15 fallback default |
| 17 | `vouchers` | 10 | **10** | Voucher toko aktif |
| 18 | `payments` | 40 | **42** | 10 gabungan *split checkout* + 32 tunggal |
| 19 | `orders` | 50 | **52** | Lintas 4 bulan & seluruh 9 status |
| 20 | `order_items` | 100 | **104** | 2 item snapshot per pesanan |
| 21 | `order_status_logs` | 100 | **211** | Jejak transisi hingga status akhir |
| 22 | `withdrawals` | 10 | **10** | 6 `approved`, 2 `pending`, 2 `rejected` |
| 23 | `store_balance_logs` | - | **40** | 28 kredit order + 10 debit + 2 kredit refund |
| 24 | `reviews` | 20 | **24** | Hanya pada pesanan `completed` |
| 25 | `complaints` | 10 | **10** | `open`, `under_review`, `resolved_refund`, `resolved_seller` |
| 26 | `notifications` | 30 | **32** | Low-stock alert & update pesanan |
| 27 | `audit_logs` | - | **4** | Log verifikasi toko UMKM |
| 28 | `monthly_sales_summaries` | Sesuai transaksi | **22** | Dihitung dari `orders` valid |
| 29 | `product_sales_stats` | Sesuai transaksi | **64** | Dihitung dari `order_items` valid |
| 30 | `seller_performance_stats` | Sesuai transaksi | **26** | Dihitung dari `orders` & `reviews` |

---

## 3. Hasil Pengujian Integritas & Konsistensi Data (Query #11–#20)

| Pengujian | Query Cek | Hasil Aktual |
| :--- | :--- | :---: |
| Orphan `orders` tanpa `payments` | `orphan_orders_without_payment` | **0** |
| Orphan `order_items` tanpa `orders` | `orphan_order_items` | **0** |
| Duplikasi `cart_items` dengan `variant_id IS NULL` | `duplikat_null_variant` | **0 baris (kosong)** |
| Selisih `order_items.subtotal` vs `price_snapshot * quantity` | `mismatch_order_item_subtotal` | **0** |
| Selisih `orders.subtotal` & `total_amount` | `mismatch_order_totals` | **0** |
| Selisih `payments.amount` vs `SUM(orders.total_amount)` per grup | `mismatch_payment_amounts` | **0** |
| Selisih `products.stock` vs `SUM(product_variants.stock)` | `mismatch_variant_stock_sync` | **0** |
| Ketidaksesuaian status akhir `orders.status` vs `order_status_logs` | `mismatch_last_status_log` | **0** |
| Ulasan (`reviews`) pada order non-`completed` | `invalid_review_non_completed_order` | **0** |
| Selisih `stores.balance` vs ledger `store_balance_logs` | `mismatch_store_balance_ledger` | **0** |
| Selisih `monthly_sales_summaries` vs agregasi `orders` | `mismatch_monthly_sales_summary` | **0** |
| Selisih `product_sales_stats` vs agregasi `order_items` | `mismatch_product_sales_stats` | **0** |
| Selisih `seller_performance_stats` vs agregasi `orders` | `mismatch_seller_performance_stats` | **0** |

---

## 4. Status Bukti Screenshot phpMyAdmin (`db-verification.png`)

Saat pengujian dijalankan, web server Apache/Nginx Laragon pada port `80` tidak aktif sehingga **screenshot grafis phpMyAdmin belum dapat diambil secara otomatis** (`docs/database/db-verification.png` belum dibuat; tidak ada gambar palsu yang dibuat).

### Instruksi Pengambilan Screenshot Manual di phpMyAdmin
1. Buka aplikasi **Laragon** lalu klik **Start All** (memastikan Apache dan MySQL berjalan).
2. Buka browser dan akses `http://localhost/phpmyadmin`.
3. Pilih database **`tokokita_db`** di panel kiri untuk menampilkan daftar seluruh 32 tabel dan jumlah barisnya (*Structure* view).
4. Buka tab **SQL** pada `tokokita_db` dan jalankan query ringkas berikut untuk dokumentasi:
   ```sql
   SHOW TABLES;
   SELECT COUNT(*) AS total_tabel FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'tokokita_db';
   ```
5. Ambil screenshot tampilan daftar tabel / hasil query tersebut dan simpan ke `docs/database/db-verification.png`.
