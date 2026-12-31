# Perancangan Query & Tabel Summary Laporan Bisnis: TokoKita

**Dokumen:** `docs/database/laporan-query.md`  
**Referensi:** [use-case.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/use-case.puml), [02-scope-aplikasi.md](file:///d:/laragon/www/toko-umkm-app/docs/02-scope-aplikasi.md), [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml), [README.md](file:///d:/laragon/www/toko-umkm-app/docs/database/README.md)

---

## 1. Pemetaan Use Case Laporan TokoKita

Pada `02-scope-aplikasi.md` dan `use-case.puml`, kebutuhan pelaporan TokoKita dikodekan sebagai **`RPT-01` s.d. `RPT-12`** (atau ekuivalen `UCR-01` s.d. `UCR-12` pada modul pelaporan) yang terpetakan ke **13 Use Case** (`UC-18`, `UC-33`, `UC-38`–`UC-46`, `UC-54`, `UC-55`) ditambah 1 Use Case ekspor terpusat (`UC-47` Ekspor PDF/Excel):

| Kode Laporan | ID Use Case | Nama Laporan | Aktor | Strategi Data |
| :--- | :--- | :--- | :--- | :--- |
| `RPT-01` | `UC-38` | Dashboard Kinerja & Grafik Toko | Pemilik Toko | Kombinasi **Query Langsung** (hari berjalan/status live) + **Summary Tables** (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`) |
| `RPT-02` | `UC-39` | Laporan Penjualan & Pendapatan Periodik | Pemilik Toko | **Query Langsung** (harian/custom range) + **Summary Table** `monthly_sales_summaries` (rekap bulanan) |
| `RPT-03` | `UC-40` | Laporan Rincian Transaksi Pesanan | Pemilik Toko | **Query Langsung** (detail per invoice) |
| `RPT-04` | `UC-41` | Laporan Produk Terlaris & Performa Katalog | Pemilik Toko | **Summary Table** `product_sales_stats` (bulanan) + **Query Langsung** (rentang tanggal kustom) |
| `RPT-05` | `UC-42` | Laporan Inventaris, Valuasi Stok & Slow-Moving | Pemilik Toko | **Query Langsung** (`products`, `product_variants`) + `product_sales_stats.last_sold_at` / `order_items` |
| `RPT-06` | `UC-43` | Laporan Mutasi / Kartu Stok (*Stock Ledger*) | Pemilik Toko | **Query Langsung** (`stock_mutations`) |
| `RPT-07` | `UC-44` | Laporan Pelanggan & Loyalitas Pembeli | Pemilik Toko | **Query Langsung** (`orders` + `users`) |
| `RPT-08` | `UC-45` | Laporan Efektivitas Voucher & Promosi | Pemilik Toko | **Query Langsung** (`vouchers` + `orders`) |
| `RPT-09` | `UC-46` | Laporan Keuangan, Arus Saldo & Pencairan Dana | Pemilik Toko | **Query Langsung** (`stores`, `orders`, `store_balance_logs`, `withdrawals`) |
| `RPT-10` | `UC-18`, `UC-33` | Dokumen Cetak Operasional (Invoice & Label Pengiriman) | Pembeli & Pemilik Toko | **Query Langsung** (`orders`, `order_items`, `stores`, `payments`) |
| `RPT-11` | `UC-54` | Dashboard & Laporan Pertumbuhan Platform (GMV) | Admin Platform | **Summary Tables** (`monthly_sales_summaries`, `seller_performance_stats`) + **Query Langsung** (sebaran kategori/kota) |
| `RPT-12` | `UC-55` | Laporan Rekonsiliasi Pembayaran, Komisi & Komplain | Admin Platform | **Query Langsung** (`payments`, `orders`, `withdrawals`, `complaints`) |

---

## 2. Evaluasi Kebutuhan Tabel Summary & Log Tambahan

Berdasarkan kandidat tabel pada instruksi perancangan database:

| Kandidat Tabel | Keputusan | Alasan Teknis & Bisnis |
| :--- | :---: | :--- |
| **`monthly_sales_summaries`** | **Dibutuhkan (Ditambahkan)** | Menyimpan rekap bulanan per toko (`total_orders`, `total_items_sold`, `gross_sales`, `total_discount`, `total_shipping`, `total_platform_fee`, `net_revenue`). Mempercepat `RPT-01`, `RPT-02` mode bulanan, dan agregasi tren GMV platform `RPT-11` tanpa pemindaian ulang seluruh historis `orders`. |
| **`product_sales_stats`** | **Dibutuhkan (Ditambahkan)** | Menyimpan statistik penjualan per produk/varian per bulan (`quantity_sold`, `total_revenue`, `order_count`, `last_sold_at`). Mempercepat `RPT-01` (Top-5 produk), `RPT-04` (Produk Terlaris), dan deteksi *slow-moving* pada `RPT-05`. |
| **`seller_performance_stats`** | **Dibutuhkan (Ditambahkan)** | Menyimpan metrik kinerja toko UMKM per bulan (`total_orders`, `completed_orders`, `cancelled_orders`, `disputed_orders`, `gross_revenue`, `net_revenue`, `avg_rating`, `total_reviews`). Sangat berguna untuk pemeringkatan UMKM terbaik pada `RPT-11` dan evaluasi komplain pada `RPT-12`. |
| **`order_status_logs`** | **Dibutuhkan (Ditambahkan)** | Mencatat riwayat transisi seluruh status `orders` (`from_status`, `to_status`, `changed_by`, `actor_role`, `notes`, `created_at`). Mengatasi keterbatasan tabel `orders` yang tidak menyimpan timestamp untuk `awaiting_verification`, `processing`, `disputed`, `refunded`, serta mendukung linimasa `UC-19`. |
| **`voucher_usage_stats`** | **Tidak Ditambahkan** | Tidak diperlukan sebagai tabel terpisah karena volume voucher per toko UMKM relatif kecil, kolom `quota` dan `used_count` sudah ada di `vouchers`, dan agregasi `RPT-08` sangat efisien melalui indeks `orders(voucher_id, status, paid_at)`. |

---

## 3. Analisis Detail Setiap Laporan (`RPT-01` s.d. `RPT-12`)

### 3.1 `RPT-01` (`UC-38`) — Dashboard Kinerja & Grafik Toko
1. **ID & Nama Use Case:** `UC-38` — Dashboard Kinerja & Grafik Toko (`RPT-01`)
2. **Tujuan Laporan:** Memberikan ringkasan eksekutif real-time kesehatan bisnis toko (omzet, pesanan aktif, rating, tren penjualan 7/30 hari, komposisi status pesanan, dan stok kritis).
3. **Aktor Pengguna:** Pemilik Toko (*Seller UMKM*).
4. **Tabel Sumber Data:** `stores`, `orders`, `order_items`, `products`, `reviews`, `monthly_sales_summaries`, `product_sales_stats`.
5. **Kolom yang Dibutuhkan:** `orders(id, store_id, status, total_amount, paid_at)`, `reviews(rating)`, `products(id, name, stock, min_stock, sold_count)`, `monthly_sales_summaries(gross_sales, net_revenue)`.
6. **Relasi Antar Tabel:** `stores (1) -> (0..*) orders -> (1..*) order_items`, `stores (1) -> (0..*) products -> (0..*) reviews`.
7. **Filter Data:** `store_id` (wajib dari auth user), periode (`7d`, `30d`, `month`).
8. **Bentuk Output:** Kartu KPI Dashboard, Line Chart tren omzet harian, Donut Chart komposisi status pesanan, Widget Top-5 produk & Low-Stock Alert.
9. **Contoh Query SQL:**
```sql
SELECT DATE(paid_at) AS tanggal, COUNT(*) AS jumlah_order, SUM(total_amount) AS total_omzet
FROM orders
WHERE store_id = :store_id
  AND status IN ('paid', 'processing', 'shipped', 'completed')
  AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(paid_at)
ORDER BY tanggal ASC;
```
10. **Index yang Diperlukan:** `idx_orders_store_status_paid (store_id, status, paid_at)`, `idx_products_store_low_stock (store_id, stock, min_stock)`.
11. **Summary vs Query Langsung:** Kombinasi — metrik operasional real-time (pesanan perlu dikirim, stok kritis, tren 7/30 hari) menggunakan query langsung; perbandingan omzet lintas bulan menggunakan `monthly_sales_summaries` dan Top-5 produk menggunakan `product_sales_stats`.
12. **Alasan Pemilihan Struktur:** Dashboard sering diakses penjual setiap hari; memadukan query langsung untuk metrik *live* dan tabel summary untuk histori bulanan menjaga respons dashboard tetap cepat.

### 3.2 `RPT-02` (`UC-39`) — Laporan Penjualan & Pendapatan Periodik
1. **ID & Nama Use Case:** `UC-39` — Laporan Penjualan & Pendapatan Periodik (`RPT-02`)
2. **Tujuan Laporan:** Menyajikan rekap pendapatan kotor (*gross sales*), potongan voucher, ongkos kirim, biaya admin platform, dan pendapatan bersih (*net revenue*) per hari atau per bulan.
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `orders`, `monthly_sales_summaries`.
5. **Kolom yang Dibutuhkan:** `paid_at`, `subtotal`, `discount_amount`, `shipping_cost`, `platform_fee`, `total_amount`, `status`, serta kolom agregat pada `monthly_sales_summaries`.
6. **Relasi Antar Tabel:** `stores (1) -> (0..*) orders`, `stores (1) -> (0..*) monthly_sales_summaries`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `group_by` (`day` / `month`).
8. **Bentuk Output:** Tabel Web, Bar/Line Chart (Chart.js), PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
-- Mode Harian (Query Langsung):
SELECT DATE(paid_at) AS periode, COUNT(*) AS jumlah_order,
       SUM(subtotal) AS gross_sales, SUM(discount_amount) AS total_diskon,
       SUM(shipping_cost) AS total_ongkir, SUM(platform_fee) AS total_fee,
       SUM(subtotal - discount_amount + shipping_cost - platform_fee) AS net_revenue
FROM orders
WHERE store_id = :store_id
  AND status IN ('paid', 'processing', 'shipped', 'completed')
  AND paid_at BETWEEN :start_date AND :end_date
GROUP BY DATE(paid_at)
ORDER BY periode ASC;
```
10. **Index yang Diperlukan:** `idx_orders_store_status_paid (store_id, status, paid_at)`, `uq_monthly_sales_store_period (store_id, year, month)`.
11. **Summary vs Query Langsung:** Mode bulanan memakai `monthly_sales_summaries`; mode harian / rentang tanggal kustom memakai query langsung pada `orders`.
12. **Alasan Pemilihan Struktur:** Query rentang tanggal kustom memerlukan granularitas per hari, sedangkan rekap tahunan/bulanan lebih optimal membaca `monthly_sales_summaries`.

### 3.3 `RPT-03` (`UC-40`) — Laporan Rincian Transaksi Pesanan
1. **ID & Nama Use Case:** `UC-40` — Laporan Rincian Transaksi Pesanan (`RPT-03`)
2. **Tujuan Laporan:** Menampilkan daftar rincian transaksi per nomor invoice sebagai dokumen audit penjualan toko.
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `orders`, `users`, `payments`, `order_items`.
5. **Kolom yang Dibutuhkan:** `orders(order_number, created_at, courier_name, tracking_number, subtotal, discount_amount, total_amount, status)`, `users(name)`, `payments(method, channel)`.
6. **Relasi Antar Tabel:** `orders -> users (buyer_id)`, `orders -> payments (payment_group_code)`, `orders -> order_items`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `status`, `payment_method`.
8. **Bentuk Output:** Tabel Web (terpaginasi), PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT o.order_number, o.created_at, u.name AS nama_pembeli, p.method,
       o.courier_name, o.tracking_number, o.subtotal, o.discount_amount,
       o.total_amount, o.status
FROM orders o
INNER JOIN users u ON u.id = o.buyer_id
LEFT JOIN payments p ON p.payment_group_code = o.payment_group_code
WHERE o.store_id = :store_id
  AND o.created_at BETWEEN :start_date AND :end_date
ORDER BY o.created_at DESC;
```
10. **Index yang Diperlukan:** `idx_orders_store_status_date (store_id, status, created_at)`, `idx_orders_payment_group (payment_group_code)`.
11. **Summary vs Query Langsung:** Query langsung (wajib menampilkan level baris per invoice).
12. **Alasan Pemilihan Struktur:** Laporan detail transaksional tidak dapat diringkas menjadi tabel summary karena membutuhkan data atomik setiap invoice.

### 3.4 `RPT-04` (`UC-41`) — Laporan Produk Terlaris & Performa Katalog
1. **ID & Nama Use Case:** `UC-41` — Laporan Produk Terlaris & Performa Katalog (`RPT-04`)
2. **Tujuan Laporan:** Mengurutkan produk/varian berdasarkan kuantitas terjual, kontribusi pendapatan (%), dan rating untuk keputusan *restock* dan promosi.
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `product_sales_stats`, `order_items`, `orders`, `products`, `reviews`.
5. **Kolom yang Dibutuhkan:** `order_items(product_id, variant_id, product_name_snapshot, variant_name_snapshot, quantity, subtotal)`, `products(rating_avg, category_id, store_category_id)`, `product_sales_stats(quantity_sold, total_revenue)`.
6. **Relasi Antar Tabel:** `orders -> order_items -> products`, `product_sales_stats -> products/product_variants`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `category_id`/`store_category_id`, `limit` (Top-N).
8. **Bentuk Output:** Dashboard Widget, Horizontal Bar Chart, Tabel Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT oi.product_id, oi.variant_id, oi.product_name_snapshot, oi.variant_name_snapshot,
       SUM(oi.quantity) AS total_terjual, SUM(oi.subtotal) AS total_omzet,
       p.rating_avg
FROM order_items oi
INNER JOIN orders o ON o.id = oi.order_id
INNER JOIN products p ON p.id = oi.product_id
WHERE o.store_id = :store_id
  AND o.status IN ('paid', 'processing', 'shipped', 'completed')
  AND o.paid_at BETWEEN :start_date AND :end_date
GROUP BY oi.product_id, oi.variant_id, oi.product_name_snapshot, oi.variant_name_snapshot, p.rating_avg
ORDER BY total_terjual DESC
LIMIT 20;
```
10. **Index yang Diperlukan:** `idx_order_items_order_prod (order_id, product_id, variant_id)`, `idx_orders_store_status_paid`, `idx_prod_stats_store_period (store_id, year, month, quantity_sold)`.
11. **Summary vs Query Langsung:** Memanfaatkan `product_sales_stats` untuk filter bulanan/Top-N cepat, dan query langsung `order_items` untuk rentang tanggal harian kustom.
12. **Alasan Pemilihan Struktur:** Snapshot nama pada `order_items` memastikan produk yang telah diubah namanya/di-soft-delete tetap muncul akurat, sementara `product_sales_stats` mempercepat ranking bulanan.

### 3.5 `RPT-05` (`UC-42`) — Laporan Inventaris, Valuasi Stok & Slow-Moving
1. **ID & Nama Use Case:** `UC-42` — Laporan Inventaris, Valuasi Stok & Slow-Moving (`RPT-05`)
2. **Tujuan Laporan:** Memantau posisi stok akhir, total nilai aset persediaan (`stok × harga efektif`), serta mengidentifikasi produk yang tidak terjual dalam $N$ hari terakhir (*slow-moving*).
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `products`, `product_variants`, `product_sales_stats`, `order_items`, `orders`.
5. **Kolom yang Dibutuhkan:** `products(id, name, sku, price, discount_price, stock, min_stock, has_variants)`, `product_variants(id, name, sku, price, stock)`, `product_sales_stats(last_sold_at)`.
6. **Relasi Antar Tabel:** `products (1) -> (0..*) product_variants`, `products (1) -> (0..*) product_sales_stats`.
7. **Filter Data:** `store_id`, `category_id`/`store_category_id`, `stock_status` (`all`/`safe`/`low`/`empty`), `slow_days` (mis. 30 hari).
8. **Bentuk Output:** Grafik Status Stok (Donut/Bar), Tabel Web + Tab Slow-Moving, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT p.id, p.name, p.sku, p.stock, p.min_stock,
       COALESCE(p.discount_price, p.price) AS harga_efektif,
       (p.stock * COALESCE(p.discount_price, p.price)) AS nilai_valuasi,
       COALESCE(SUM(oi.quantity), 0) AS terjual_n_hari
FROM products p
LEFT JOIN order_items oi ON oi.product_id = p.id
LEFT JOIN orders o ON o.id = oi.order_id
  AND o.status IN ('paid', 'processing', 'shipped', 'completed')
  AND o.paid_at >= DATE_SUB(NOW(), INTERVAL :slow_days DAY)
WHERE p.store_id = :store_id AND p.deleted_at IS NULL AND p.is_active = 1
GROUP BY p.id, p.name, p.sku, p.stock, p.min_stock, harga_efektif;
```
10. **Index yang Diperlukan:** `idx_products_store_low_stock (store_id, stock, min_stock)`, `idx_products_store_active (store_id, is_active)`, `idx_prod_stats_last_sold (store_id, last_sold_at)`.
11. **Summary vs Query Langsung:** Query langsung pada `products`/`product_variants` untuk posisi stok real-time, dibantu `last_sold_at` pada `product_sales_stats` atau agregasi `order_items`.
12. **Alasan Pemilihan Struktur:** Posisi stok harus selalu real-time dari tabel master produk/varian agar sesuai dengan kondisi gudang terkini.

### 3.6 `RPT-06` (`UC-43`) — Laporan Mutasi / Kartu Stok (*Stock Ledger*)
1. **ID & Nama Use Case:** `UC-43` — Laporan Mutasi / Kartu Stok (`RPT-06`)
2. **Tujuan Laporan:** Menyajikan jejak audit kronologis seluruh pergerakan stok (`in`, `out`, `adjustment`) beserta referensi transaksi.
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `stock_mutations`, `products`, `product_variants`, `users`.
5. **Kolom yang Dibutuhkan:** `stock_mutations(type, quantity, stock_before, stock_after, reference_type, reference_id, notes, created_at)`, `products(name, sku)`, `product_variants(name, sku)`.
6. **Relasi Antar Tabel:** `products -> stock_mutations <- product_variants`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `product_id`, `type`.
8. **Bentuk Output:** Tabel Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT sm.created_at, p.name AS produk, pv.name AS varian,
       sm.type, sm.quantity, sm.stock_before, sm.stock_after,
       sm.reference_type, sm.reference_id, sm.notes
FROM stock_mutations sm
INNER JOIN products p ON p.id = sm.product_id
LEFT JOIN product_variants pv ON pv.id = sm.variant_id
WHERE p.store_id = :store_id
  AND sm.created_at BETWEEN :start_date AND :end_date
ORDER BY sm.created_at ASC;
```
10. **Index yang Diperlukan:** `idx_stock_mut_prod_type_date (product_id, type, created_at)`, `idx_products_store_sku (store_id, sku)`.
11. **Summary vs Query Langsung:** Query langsung pada ledger `stock_mutations`.
12. **Alasan Pemilihan Struktur:** Kartu stok wajib menampilkan setiap baris mutasi historis secara berurutan (`stock_before` → `stock_after`).

### 3.7 `RPT-07` (`UC-44`) — Laporan Pelanggan & Loyalitas Pembeli
1. **ID & Nama Use Case:** `UC-44` — Laporan Pelanggan & Loyalitas Pembeli (`RPT-07`)
2. **Tujuan Laporan:** Mengidentifikasi pelanggan terbaik (*top buyer*), pembeli berulang (*repeat buyer*), frekuensi transaksi, dan nilai belanja rata-rata (*AOV*).
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `orders`, `users`.
5. **Kolom yang Dibutuhkan:** `users(id, name, email)`, `orders(buyer_id, total_amount, paid_at, status)`.
6. **Relasi Antar Tabel:** `users (1) -> (0..*) orders`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `sort` (`total_spent` / `frequency` / `latest`).
8. **Bentuk Output:** Grafik New vs Repeat Buyer & Top Customer, Tabel Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT u.id AS buyer_id, u.name, u.email,
       COUNT(o.id) AS frekuensi_order,
       SUM(o.total_amount) AS total_belanja,
       AVG(o.total_amount) AS rata_rata_order,
       MAX(o.paid_at) AS transaksi_terakhir
FROM orders o
INNER JOIN users u ON u.id = o.buyer_id
WHERE o.store_id = :store_id
  AND o.status IN ('paid', 'processing', 'shipped', 'completed')
  AND o.paid_at BETWEEN :start_date AND :end_date
GROUP BY u.id, u.name, u.email
ORDER BY total_belanja DESC;
```
10. **Index yang Diperlukan:** `idx_orders_store_buyer_paid (store_id, buyer_id, status, paid_at)`.
11. **Summary vs Query Langsung:** Query langsung dengan index komposit.
12. **Alasan Pemilihan Struktur:** Filter rentang tanggal yang fleksibel untuk menghitung *new vs repeat buyer* lebih akurat dihitung dinamis dari `orders`.

### 3.8 `RPT-08` (`UC-45`) — Laporan Efektivitas Voucher & Promosi
1. **ID & Nama Use Case:** `UC-45` — Laporan Efektivitas Voucher & Promosi (`RPT-08`)
2. **Tujuan Laporan:** Mengukur performa setiap kode voucher toko (utilisasi kuota, total diskon diberikan, omzet yang dihasilkan, dan efisiensi promosi).
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `vouchers`, `orders`.
5. **Kolom yang Dibutuhkan:** `vouchers(id, code, type, value, quota, used_count, starts_at, ends_at, is_active)`, `orders(voucher_id, discount_amount, subtotal, status, paid_at)`.
6. **Relasi Antar Tabel:** `vouchers (1) -> (0..*) orders`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `status` (`all`/`active`/`ended`).
8. **Bentuk Output:** Grafik Perbandingan Efektivitas Voucher, Tabel Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT v.id, v.code, v.type, v.quota, v.used_count,
       COUNT(o.id) AS transaksi_valid,
       COALESCE(SUM(o.discount_amount), 0) AS total_diskon,
       COALESCE(SUM(o.subtotal), 0) AS total_omzet_dihasilkan
FROM vouchers v
LEFT JOIN orders o ON o.voucher_id = v.id
  AND o.status IN ('paid', 'processing', 'shipped', 'completed')
  AND o.paid_at BETWEEN :start_date AND :end_date
WHERE v.store_id = :store_id
GROUP BY v.id, v.code, v.type, v.quota, v.used_count;
```
10. **Index yang Diperlukan:** `idx_orders_voucher_status_paid (voucher_id, status, paid_at)`, `idx_vouchers_active_period (is_active, starts_at, ends_at)`.
11. **Summary vs Query Langsung:** Query langsung (tabel summary `voucher_usage_stats` tidak diperlukan).
12. **Alasan Pemilihan Struktur:** Jumlah voucher per toko sangat sedikit dan relasi `orders.voucher_id` sudah terindeks langsung.

### 3.9 `RPT-09` (`UC-46`) — Laporan Keuangan, Arus Saldo & Pencairan Dana
1. **ID & Nama Use Case:** `UC-46` — Laporan Keuangan, Arus Saldo & Pencairan Dana (`RPT-09`)
2. **Tujuan Laporan:** Menyajikan buku besar keuangan toko: saldo tersedia, dana tertahan (*escrow*), arus masuk pesanan selesai, mutasi saldo, dan riwayat *withdraw*.
3. **Aktor Pengguna:** Pemilik Toko.
4. **Tabel Sumber Data:** `stores`, `orders`, `store_balance_logs`, `withdrawals`.
5. **Kolom yang Dibutuhkan:** `stores.balance`, `orders(order_number, total_amount, platform_fee, status, completed_at)`, `store_balance_logs(type, amount, balance_before, balance_after, description, created_at)`, `withdrawals(amount, bank_name, bank_account_number, status, processed_at)`.
6. **Relasi Antar Tabel:** `stores` → `orders`, `stores` → `store_balance_logs`, `stores` → `withdrawals`.
7. **Filter Data:** `store_id`, `start_date`, `end_date`, `flow` (`all`/`in`/`out`), `withdraw_status`.
8. **Bentuk Output:** Kartu Ringkasan Saldo + Tabel Ledger/Withdraw Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT sbl.created_at, sbl.type, sbl.amount, sbl.balance_before, sbl.balance_after,
       sbl.description, o.order_number, w.status AS status_withdraw
FROM store_balance_logs sbl
LEFT JOIN orders o ON o.id = sbl.order_id
LEFT JOIN withdrawals w ON w.id = sbl.withdrawal_id
WHERE sbl.store_id = :store_id
  AND sbl.created_at BETWEEN :start_date AND :end_date
ORDER BY sbl.created_at DESC;
```
10. **Index yang Diperlukan:** `idx_store_balance_logs_store_date (store_id, created_at)`, `idx_withdrawals_store_status (store_id, status)`, `idx_orders_status_completed (status, completed_at)`.
11. **Summary vs Query Langsung:** Query langsung pada `store_balance_logs`, `orders`, dan `withdrawals`.
12. **Alasan Pemilihan Struktur:** Laporan buku besar keuangan menuntut rincian mutasi dana satu per satu tanpa agregasi hilangnya jejak transaksi.

### 3.10 `RPT-10` (`UC-18` & `UC-33`) — Dokumen Cetak Operasional (Invoice & Label Pengiriman)
1. **ID & Nama Use Case:** `UC-18` (Invoice Digital) & `UC-33` (Label Pengiriman / *Shipping Slip*) — (`RPT-10`)
2. **Tujuan Laporan:** Menghasilkan bukti pembayaran resmi bagi pembeli (`UC-18`) dan label paket siap tempel bagi penjual (`UC-33`).
3. **Aktor Pengguna:** Pembeli (`UC-18`) & Pemilik Toko (`UC-33`).
4. **Tabel Sumber Data:** `orders`, `order_items`, `stores`, `users`, `payments`, `order_status_logs`.
5. **Kolom yang Dibutuhkan:** `orders(order_number, shipping_address_snapshot, courier_name, courier_service, shipping_cost, subtotal, discount_amount, total_amount, buyer_note, paid_at)`, `order_items(*_snapshot, quantity, subtotal)`, `stores(name, address, phone)`, `payments(method, channel, paid_at)`.
6. **Relasi Antar Tabel:** `orders -> order_items`, `orders -> stores`, `orders -> users`, `orders -> payments`.
7. **Filter Data:** `order_number` (dokumen per pesanan tunggal).
8. **Bentuk Output:** Cetak Langsung / PDF via DomPDF (`PdfService`).
9. **Contoh Query SQL:**
```sql
SELECT o.*, s.name AS nama_toko, s.phone AS telp_toko, s.address AS alamat_toko,
       p.method, p.channel, p.paid_at AS tgl_bayar
FROM orders o
INNER JOIN stores s ON s.id = o.store_id
LEFT JOIN payments p ON p.payment_group_code = o.payment_group_code
WHERE o.order_number = :order_number
LIMIT 1;
```
10. **Index yang Diperlukan:** `uq_orders_order_number (order_number)`, `idx_order_items_order (order_id)`.
11. **Summary vs Query Langsung:** Query langsung per `order_number`.
12. **Alasan Pemilihan Struktur:** Dokumen cetak operasional membutuhkan snapshot persis satu pesanan spesifik.

### 3.11 `RPT-11` (`UC-54`) — Dashboard & Laporan Pertumbuhan Platform (GMV)
1. **ID & Nama Use Case:** `UC-54` — Dashboard & Laporan Pertumbuhan Platform (`RPT-11`)
2. **Tujuan Laporan:** Memantau GMV (*Gross Merchandise Value*), pendapatan komisi platform, pertumbuhan toko UMKM aktif/pending, tren bulanan, serta distribusi kategori dan kota UMKM.
3. **Aktor Pengguna:** Admin Platform.
4. **Tabel Sumber Data:** `monthly_sales_summaries`, `seller_performance_stats`, `orders`, `order_items`, `products`, `categories`, `stores`, `users`.
5. **Kolom yang Dibutuhkan:** `monthly_sales_summaries(year, month, gross_sales, total_platform_fee, net_revenue)`, `seller_performance_stats(store_id, gross_revenue, completed_orders, avg_rating)`, `stores(city_id, status)`, `categories(name)`.
6. **Relasi Antar Tabel:** `monthly_sales_summaries -> stores`, `seller_performance_stats -> stores`, `orders -> order_items -> products -> categories`.
7. **Filter Data:** `year`, `month`, `category_id`, `city_id`.
8. **Bentuk Output:** Dashboard Admin, Line Chart tren GMV, Bar/Pie Chart kategori & kota, Tabel toko terbaik, PDF & Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT mss.year, mss.month,
       SUM(mss.total_orders) AS total_transaksi,
       SUM(mss.gross_sales + mss.total_shipping - mss.total_discount) AS total_gmv,
       SUM(mss.total_platform_fee) AS total_komisi
FROM monthly_sales_summaries mss
INNER JOIN stores s ON s.id = mss.store_id
WHERE mss.year = :year
GROUP BY mss.year, mss.month
ORDER BY mss.month ASC;
```
10. **Index yang Diperlukan:** `idx_monthly_sales_period (year, month)`, `idx_seller_perf_period_rev (year, month, gross_revenue)`, `idx_stores_city (city_id)`.
11. **Summary vs Query Langsung:** Memakai `monthly_sales_summaries` & `seller_performance_stats` untuk tren GMV & peringkat toko, serta query langsung untuk distribusi kategori produk.
12. **Alasan Pemilihan Struktur:** Agregasi lintas seluruh toko di platform akan mahal jika selalu menghitung ulang tabel `orders` tahunan secara mentah.

### 3.12 `RPT-12` (`UC-55`) — Laporan Rekonsiliasi Pembayaran, Komisi & Komplain
1. **ID & Nama Use Case:** `UC-55` — Laporan Rekonsiliasi Pembayaran, Komisi & Komplain (`RPT-12`)
2. **Tujuan Laporan:** Merekonsiliasi dana masuk berdasarkan kanal pembayaran (Gateway vs Transfer Manual), membandingkan komisi platform dengan total *payout* `withdrawals`, serta memantau statistik penyelesaian komplain.
3. **Aktor Pengguna:** Admin Platform.
4. **Tabel Sumber Data:** `payments`, `orders`, `withdrawals`, `complaints`, `order_status_logs`.
5. **Kolom yang Dibutuhkan:** `payments(method, channel, status, amount, paid_at)`, `orders(platform_fee, total_amount, status, completed_at)`, `withdrawals(status, amount, processed_at)`, `complaints(status, resolved_at)`.
6. **Relasi Antar Tabel:** Agregasi paralel lintas `payments`, `orders`, `withdrawals`, dan `complaints`.
7. **Filter Data:** `start_date`, `end_date`, `payment_method`, `withdraw_status`, `complaint_status`.
8. **Bentuk Output:** Pie/Donut Chart Metode Bayar, Tabel Rekonsiliasi Keuangan & Komplain Web, PDF (`UC-47`), Excel (`UC-47`).
9. **Contoh Query SQL:**
```sql
SELECT method, channel, status, COUNT(*) AS jumlah_transaksi, SUM(amount) AS total_nominal
FROM payments
WHERE created_at BETWEEN :start_date AND :end_date
GROUP BY method, channel, status
ORDER BY total_nominal DESC;
```
10. **Index yang Diperlukan:** `idx_payments_status_paid (status, paid_at)`, `idx_payments_method_status (method, status)`, `idx_withdrawals_status_proc (status, processed_at)`, `idx_complaints_status_res (status, resolved_at)`.
11. **Summary vs Query Langsung:** Query langsung dengan indeks komposit tanggal & status.
12. **Alasan Pemilihan Struktur:** Rekonsiliasi keuangan admin memerlukan angka *exact* per status pembayaran, withdraw, dan tiket sengketa sesuai rentang tanggal audit.

---

## 4. Spesifikasi 4 Tabel Baru yang Ditambahkan ke ERD

1. **`order_status_logs`** (Log Transisi Status Pesanan):
   - PK: `id bigint` | FK: `order_id -> orders.id (CASCADE)`, `changed_by -> users.id (SET NULL)`.
   - Kolom: `from_status varchar(30) null`, `to_status order_status not null`, `actor_role varchar(20) null`, `notes text null`, `created_at timestamp not null`.
   - Index: `(order_id, created_at)`.
2. **`monthly_sales_summaries`** (Ringkasan Penjualan Bulanan per Toko):
   - PK: `id bigint` | FK: `store_id -> stores.id (CASCADE)`.
   - Periode: `year smallint not null`, `month tinyint not null`.
   - Agregasi: `total_orders int`, `total_items_sold int`, `gross_sales decimal(15,2)`, `total_discount decimal(15,2)`, `total_shipping decimal(15,2)`, `total_platform_fee decimal(15,2)`, `net_revenue decimal(15,2)`.
   - Unique: `(store_id, year, month)` | Index: `(year, month)` | `timestamps`.
3. **`product_sales_stats`** (Statistik Penjualan Produk & Varian Bulanan):
   - PK: `id bigint` | FK: `store_id -> stores.id (CASCADE)`, `product_id -> products.id (CASCADE)`, `variant_id -> product_variants.id (SET NULL)`.
   - Periode: `year smallint not null`, `month tinyint not null`, `variant_key bigint not null default 0` (diisi `0` untuk produk non-varian atau `variant_id` untuk varian agar unique constraint MySQL berfungsi akurat meski `variant_id` NULL).
   - Agregasi: `quantity_sold int`, `total_revenue decimal(15,2)`, `order_count int`, `last_sold_at timestamp null`.
   - Unique: `(product_id, variant_key, year, month)` | Index: `(store_id, year, month, quantity_sold)`, `(store_id, last_sold_at)` | `timestamps`.
4. **`seller_performance_stats`** (Statistik Kinerja Toko UMKM Bulanan):
   - PK: `id bigint` | FK: `store_id -> stores.id (CASCADE)`.
   - Periode: `year smallint not null`, `month tinyint not null`.
   - Agregasi: `total_orders int`, `completed_orders int`, `cancelled_orders int`, `disputed_orders int`, `gross_revenue decimal(15,2)`, `net_revenue decimal(15,2)`, `avg_rating decimal(3,2)`, `total_reviews int`.
   - Unique: `(store_id, year, month)` | Index: `(year, month, gross_revenue)` | `timestamps`.
