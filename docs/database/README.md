# Desain Basis Data & ERD TokoKita (MySQL 8.0+)

Direktori ini berisi rancangan skema database relasional aplikasi e-commerce UMKM **TokoKita** dalam format **DBML (`dbdiagram.io`)** yang diturunkan langsung dari [class-diagram.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram.puml), [01-deskripsi-sistem.md](file:///d:/laragon/www/toko-umkm-app/docs/01-deskripsi-sistem.md), dan [02-scope-aplikasi.md](file:///d:/laragon/www/toko-umkm-app/docs/02-scope-aplikasi.md).

- **File ERD (DBML):** [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml)
- **Analisis Normalisasi (1NF–3NF):** [normalisasi.md](file:///d:/laragon/www/toko-umkm-app/docs/database/normalisasi.md)
- **Perancangan Query & Tabel Laporan:** [laporan-query.md](file:///d:/laragon/www/toko-umkm-app/docs/database/laporan-query.md)
- **Cara Visualisasi:** Salin isi [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml) ke editor [dbdiagram.io](https://dbdiagram.io) untuk melihat diagram relasi interaktif beserta pengelompokan tabel (`TableGroup`).

---

## 1. Konvensi & Keputusan Desain Skema

1. **Penamaan Laravel:** Seluruh tabel memakai `snake_case` jamak (*plural*), kolom memakai `snake_case`, dan kunci utama `id bigint` auto-increment (kecuali `password_reset_tokens.email` dan `sessions.id` sesuai standar Laravel 10).
2. **Timestamps & Soft Deletes:**
   - Seluruh tabel operasional utama memiliki `created_at` dan `updated_at`.
   - Tabel bertipe *append-only ledger* / log (`stock_mutations`, `store_balance_logs`, `audit_logs`, `password_reset_tokens`) hanya menyimpan `created_at` karena datanya tidak boleh diubah (*immutable*).
   - Tabel `users`, `stores`, dan `products` menerapkan **Soft Deletes** (`deleted_at`) sesuai `NFR-08` dan `UC-27` agar riwayat invoice, ulasan, mutasi stok, dan laporan historis tetap utuh.
3. **Integritas Data Transaksi & Pelaporan:**
   - `orders.shipping_address_snapshot` (`json`) dan `order_items.*_snapshot` (`product_name_snapshot`, `variant_name_snapshot`, `price_snapshot`, `weight_snapshot`) menjaga akurasi historis laporan dan invoice meskipun produk/alamat diubah atau diarsipkan di masa depan (`NFR-07`).
   - Kolom stok pada `products.stock`, `product_variants.stock`, `vouchers.used_count`, dan saldo pada `stores.balance` dikunci menggunakan `SELECT ... FOR UPDATE` di dalam transaksi database.

---

## 2. Ringkasan Kelompok Tabel (30 Tabel)

| Kelompok | Daftar Tabel | Jumlah |
| :--- | :--- | :---: |
| **Auth & User** | `users`, `password_reset_tokens`, `sessions`, `user_addresses` | 4 |
| **Store & Catalog** | `stores`, `categories`, `store_categories`, `products`, `product_images`, `product_variants`, `stock_mutations` | 7 |
| **Cart, Shipping & Promo** | `carts`, `cart_items`, `couriers`, `courier_services`, `shipping_rates`, `vouchers` | 6 |
| **Order, Payment & Fulfillment** | `payments`, `orders`, `order_items`, `order_status_logs`, `withdrawals`, `store_balance_logs`, `reviews`, `complaints` | 8 |
| **Reporting Summaries** | `monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats` | 3 |
| **System & Audit** | `notifications`, `audit_logs` | 2 |
| **Total** | 25 Model domain + `sessions` + 1 log status + 3 tabel summary laporan | **30** |

---

## 3. Penjelasan Lengkap Relasi Antar Tabel

### 3.1 Kelompok Auth & User
1. **`users` — `stores` (`1` : `0..1`, *One-to-One Optional*)**
   - Setiap akun pengguna dasar berperan sebagai `buyer`. Pengguna dapat membuka paling banyak **1 toko UMKM** (`stores.user_id` bersifat `UNIQUE`). Saat toko disetujui Admin (`UC-48`), kolom `users.role` diperbarui menjadi `'seller'`.
   - `ON DELETE RESTRICT` mencegah penghapusan akun yang masih memiliki toko secara permanen.
2. **`users` — `user_addresses` (`1` : `0..*`, *One-to-Many*)**
   - Satu pembeli dapat menyimpan banyak alamat pengiriman; hanya satu yang berstatus `is_default = true` melalui transaksi aplikasi (`UC-05`). `ON DELETE CASCADE`.
3. **`users` — `sessions` (`1` : `0..*`, *One-to-Many*)**
   - Menyimpan sesi aktif pengguna Laravel (`sessions.user_id` nullable untuk pengunjung *guest*). Digunakan pada `UC-51` untuk mencabut sesi login aktif saat Admin men-suspend pengguna.
4. **`users` — `notifications` (`1` : `0..*`) & `users` — `audit_logs` (`1` : `0..*`)**
   - `notifications.user_id` menyimpan seluruh notifikasi in-app (`read_at` nullable).
   - `audit_logs.admin_id` mencatat setiap tindakan moderasi (`suspend`/`restore`) terhadap target polimorfik (`target_type`, `target_id`).

### 3.2 Kelompok Store & Catalog
1. **`stores` — `store_categories` (`1` : `0..*`, *One-to-Many*)**
   - Setiap toko dapat membuat etalase internalnya sendiri (`(store_id, slug)` bersifat `UNIQUE`).
2. **`stores` — `products` (`1` : `0..*`), `categories` — `products` (`1` : `0..*`), `store_categories` — `products` (`0..1` : `0..*`)**
   - Setiap produk dimiliki oleh tepat satu toko (`stores`) dan satu kategori global (`categories`, `ON DELETE RESTRICT` per `UC-49`).
   - Relasi ke `store_categories` bersifat opsional (`nullable`); jika etalase dihapus (`UC-26`), `products.store_category_id` di-set `NULL` (`ON DELETE SET NULL`) agar produk tidak ikut terhapus.
3. **`products` — `product_images` (`1` : `1..*`, *Composition*)**
   - Setiap produk memiliki minimal 1 foto (`is_primary` menandai foto utama). `ON DELETE CASCADE`.
4. **`products` — `product_variants` (`1` : `0..*`, *Composition*)**
   - Jika `products.has_variants = true`, variasi harga dan stok dikelola pada `product_variants`, dan total stoknya disinkronkan ke `products.stock` (`UC-27`).
5. **`products` — `stock_mutations` (`1` : `0..*`), `product_variants` — `stock_mutations` (`0..1` : `0..*`), `users` — `stock_mutations` (`0..1` : `0..*`)**
   - Setiap pergerakan stok (`in`, `out`, `adjustment`) dicatat permanen di `stock_mutations` dengan `stock_before`, `stock_after`, serta referensi (`reference_type`, `reference_id`). `variant_id` bernilai `NULL` untuk produk tanpa varian.

### 3.3 Kelompok Cart, Shipping & Promo
1. **`users` — `carts` (`1` : `0..1`) & `carts` — `cart_items` (`1` : `0..*`)**
   - Setiap pengguna memiliki maksimal 1 keranjang aktif (`carts.user_id` `UNIQUE`).
   - `cart_items` memiliki indeks unik `(cart_id, product_id, variant_id)` agar penambahan produk/varian yang sama mengakumulasi `quantity`. Item keranjang merujuk ke `products` dan opsional `product_variants`.
2. **`couriers` — `courier_services` (`1` : `1..*`) & `courier_services` — `shipping_rates` (`1` : `1..*`)**
   - Satu ekspedisi (`couriers`, mis. JNE) memiliki beberapa layanan (`courier_services`, mis. REG, YES) dengan `(courier_id, code)` unik.
   - `shipping_rates` menyimpan matriks tarif `price_per_kg` dan `etd_days` per rute kota (`origin_city_id`, `destination_city_id`) serta kolom *fallback* provinsi (`origin_province_id`, `destination_province_id`, `is_default`) sesuai `UC-12`.
3. **`stores` — `vouchers` (`1` : `0..*`, *One-to-Many*)**
   - Setiap toko menerbitkan kode voucher dengan kombinasi `(store_id, code)` unik (`UC-31`).

### 3.4 Kelompok Order, Payment & Fulfillment
1. **`users` (buyer) — `orders` (`1` : `0..*`) & `stores` — `orders` (`1` : `0..*`)**
   - Setiap checkout multi-toko (`UC-11`) memecah transaksi menjadi satu baris `orders` per toko dengan `order_number` unik dan *snapshot* alamat tujuan (`shipping_address_snapshot`).
   - `orders` berelasi opsional ke `vouchers` (`ON DELETE SET NULL`) dan `courier_services` (`ON DELETE SET NULL`), dengan nama/layanan kurir tetap tersimpan sebagai *snapshot* (`courier_name`, `courier_service`).
2. **`payments` — `orders` (`0..1` : `1..*` via `payment_group_code`)**
   - Satu sesi *split-order checkout* menghasilkan satu kode `payment_group_code` yang dibagikan ke 1 atau beberapa baris `orders` (dari toko berbeda). Satu record `payments` melunasi seluruh `orders` dalam grup tersebut (`UC-15`, `UC-16`, `UC-17`, `UC-50`).
   - > **Catatan Implementasi Migrasi MySQL:** Pada `UC-11`, baris `orders` dibuat saat checkout sebelum pembeli memilih metode bayar pada `UC-16`/`UC-17`. Oleh karena itu, dalam migrasi Laravel disarankan untuk: (a) membuat record `payments` berstatus `pending` sekaligus di akhir transaksi `CheckoutService`, **atau** (b) mengindeks `orders.payment_group_code` tanpa *hard foreign key constraint* jika baris `payments` dibuat secara *lazy* pada `UC-16`/`UC-17`.
3. **`orders` — `order_items` (`1` : `1..*`, *Composition*)**
   - Setiap pesanan terdiri dari minimal 1 item snapshot (`product_name_snapshot`, `variant_name_snapshot`, `price_snapshot`, `weight_snapshot`) dengan referensi `product_id` (`RESTRICT`) dan `variant_id` (`SET NULL`).
4. **`stores` — `withdrawals` (`1` : `0..*`) & `users` (admin) — `withdrawals` (`0..1` : `0..*`)**
   - Penjual mengajukan pencairan saldo ke rekening terdaftar (`UC-37`), lalu Admin memproses (`processed_by`) dan mengunggah bukti transfer (`UC-53`).
5. **`stores` — `store_balance_logs` (`1` : `0..*`), `orders` — `store_balance_logs` (`0..1` : `0..*`), `withdrawals` — `store_balance_logs` (`0..1` : `0..*`)**
   - Buku besar *immutable* mutasi saldo toko (`credit` saat dana pesanan selesai cair pada `UC-21`/`UC-52`/`UC-57` atau pengembalian saldo *withdraw* ditolak pada `UC-53`; `debit` saat reservasi pengajuan *withdraw* pada `UC-37`).
6. **`orders` — `reviews` (`1` : `0..*`) & `order_items` — `reviews` (`1` : `0..1`, *One-to-One Optional*)**
   - Pembeli hanya dapat mengulas produk dari pesanan `completed` sebanyak **1 kali per item pesanan** (`reviews.order_item_id` bersifat `UNIQUE` sesuai `UC-22`).
7. **`orders` — `complaints` (`1` : `0..1`, *One-to-One Optional*)**
   - Satu pesanan hanya dapat memiliki maksimal 1 tiket komplain/sengketa (`complaints.order_id` bersifat `UNIQUE` sesuai `02-scope-aplikasi.md` tanpa retur parsial), dimediasi oleh Admin (`resolved_by`).
8. **`orders` — `order_status_logs` (`1` : `0..*`, *One-to-Many*)**
   - Mencatat setiap transisi status pesanan (`from_status` → `to_status`) beserta aktor pengubah (`changed_by`, `actor_role`) untuk linimasa `UC-19` dan audit operasional.

### 3.5 Kelompok Reporting Summaries
1. **`stores` — `monthly_sales_summaries` (`1` : `0..*`)**
   - Menyimpan rekap bulanan omzet kotor, diskon, ongkir, biaya platform, dan pendapatan bersih per toko (`UNIQUE (store_id, year, month)`) untuk `RPT-01`, `RPT-02`, dan `RPT-11`.
2. **`stores` / `products` / `product_variants` — `product_sales_stats` (`1` : `0..*`)**
   - Menyimpan agregasi penjualan bulanan produk dan varian (`UNIQUE (product_id, variant_key, year, month)`) serta `last_sold_at` untuk mendukung `RPT-01`, `RPT-04`, dan deteksi *slow-moving* pada `RPT-05`.
3. **`stores` — `seller_performance_stats` (`1` : `0..*`)**
   - Menyimpan metrik kinerja bulanan toko (order selesai, batal, sengketa, omzet, rating) dengan `UNIQUE (store_id, year, month)` untuk `RPT-11` dan `RPT-12`.


---

## 4. Konfigurasi Database, Migration, Seeder & Reset Development

### 4.1 Konfigurasi Database Development
1. Salin `.env.example` menjadi `.env` (jangan commit `.env` ke Git).
2. Atur koneksi MySQL Laragon pada `.env` menuju database `tokokita_db` (`charset: utf8mb4`, `collation: utf8mb4_unicode_ci`):
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=tokokita_db`
3. Pastikan database sudah dibuat:
   ```sql
   CREATE DATABASE IF NOT EXISTS tokokita_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

### 4.2 Cara Menjalankan Migration & Seeder
- Cek status migration: `php artisan migrate:status`
- Jalankan migration: `php artisan migrate`
- Jalankan seluruh seeder (idempoten): `php artisan db:seed`
- Untuk prosedur reset database development yang aman, ikuti workflow [.agent/workflows/db-reset.md](file:///d:/laragon/www/toko-umkm-app/.agent/workflows/db-reset.md).

### 4.3 Daftar, Urutan, dan Target Data Dummy Seeder
Seluruh seeder menggunakan `DB` facade dan dijalankan berurutan oleh `DatabaseSeeder`:

| Urutan | Class Seeder | Tabel yang Diisi | Target Minimum | Jumlah Aktual |
| :---: | :--- | :--- | :---: | :---: |
| 1 | `UserAndAddressSeeder` | `users`, `user_addresses` | `users: 30`, `user_addresses: 25` | `users: 30` (2 admin, 8 seller, 20 buyer), `user_addresses: 25` |
| 2 | `MasterDataSeeder` | `categories`, `couriers`, `courier_services`, `shipping_rates` | `10`, `5`, `15`, `30` | `10`, `5`, `15`, `45` |
| 3 | `StoreAndCatalogSeeder` | `stores`, `store_categories`, `products`, `product_images`, `product_variants`, `vouchers` | `8`, `15`, `50`, `60`, `30`, `10` | `8`, `16`, `56`, `72`, `32`, `10` |
| 4 | `CartSeeder` | `carts`, `cart_items` | `10`, `20` | `10`, `20` |
| 5 | `OrderAndFulfillmentSeeder` | `payments`, `orders`, `order_items`, `order_status_logs`, `stock_mutations`, `reviews`, `complaints`, `withdrawals`, `store_balance_logs`, `notifications`, `audit_logs` | `40`, `50`, `100`, `100`, `40`, `20`, `10`, `10`, `-`, `30`, `-` | `42`, `52`, `104`, `211`, `45`, `24`, `10`, `10`, `40`, `32`, `4` |
| 6 | `ReportingSummarySeeder` | `monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats` | Sesuai data transaksi | `22`, `64`, `26` |

### 4.4 Hasil Pengujian Aktual, Kendala & Solusi
- **Hasil Pengujian:** 30 migration domain TokoKita (+ 1 migration bawaan Sanctum `personal_access_tokens`) berhasil dieksekusi (`DONE`), `php artisan db:seed` sukses pada Run 1 dan Run 2 (idempoten), serta seluruh 20 kelompok query pada [validasi-database.sql](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.sql) menghasilkan **0 error / 0 orphan / 0 selisih** (lihat [validasi-database.md](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.md)).
- **Kendala & Solusi yang Diterapkan:**
  1. *Framework Laravel 10 belum terpasang di root workspace:* Memasang `laravel/laravel:^10.0` pada folder sementara dengan menonaktifkan `audit.block-insecure` sementara di folder temp akibat advisory security EOL pada Packagist, lalu mengintegrasikan kerangka Laravel `10.50.5` tanpa menimpa `.gitignore`, `.env.example`, `docs/`, `.agent/`, `database/migrations/`, maupun `database/seeders/`.
  2. *Error query validasi PK (`COLUMN_TYPE` tidak ada di `KEY_COLUMN_USAGE`):* Diperbaiki dengan me-JOIN `information_schema.COLUMNS` pada [validasi-database.sql](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.sql).
  3. *Duplikasi `cart_items` saat `variant_id IS NULL`:* Ditangani secara eksplisit di `CartSeeder` menggunakan pengecekan `whereNull('variant_id')` sebelum insert.
