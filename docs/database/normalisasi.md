# Analisis Normalisasi Basis Data TokoKita (1NF, 2NF, 3NF)

**Dokumen:** `docs/database/normalisasi.md`  
**Referensi:** [class-diagram.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram.puml), [use-case.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/use-case.puml), [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml), [README.md](file:///d:/laragon/www/toko-umkm-app/docs/database/README.md)  
**Basis Data Target:** MySQL 8.0+ (Laravel 10)

---

## 1. Landasan Teori Singkat Normalisasi

1. **First Normal Form (1NF):** Setiap kolom bernilai atomik (tunggal, tidak berisi daftar nilai berulang/koma), tidak ada grup kolom berulang (`foto1`, `foto2`), dan setiap baris dapat diidentifikasi secara unik oleh *Primary Key*. Relasi *many-to-many* (N:M) harus diurai melalui tabel perantara (*pivot/associative table*).
2. **Second Normal Form (2NF):** Memenuhi 1NF dan tidak ada *partial dependency* — seluruh atribut non-key harus bergantung penuh pada keseluruhan *Primary Key* / *Candidate Key*, terutama pada tabel yang memiliki *composite key*.
3. **Third Normal Form (3NF):** Memenuhi 2NF dan tidak ada *transitive dependency* — atribut non-key tidak boleh bergantung pada atribut non-key lainnya (`A -> B -> C`), kecuali untuk *snapshot* historis transaksi atau denormalisasi terkontrol yang memang dibutuhkan oleh laporan dan performa.

---

## 2. Ringkasan Jumlah Tabel Sebelum & Sesudah Tahap Pertemuan 2

| Tahap | Jumlah Tabel | Keterangan |
| :--- | :---: | :--- |
| **Skema Awal (`erd.dbml` hasil Class Diagram)** | **26** | 25 entitas Model domain + 1 tabel `sessions` standar Laravel (`UC-51`). |
| **Setelah Normalisasi + Perancangan Tabel Laporan** | **30** | Tetap 26 tabel inti (dengan perbaikan constraint & indeks) + **4 tabel baru** untuk log status & summary laporan (`order_status_logs`, `monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`). |

---

## 3. Hasil Analisis Normalisasi Per Tabel (26 Tabel Inti)

| No | Tabel | 1NF | 2NF | 3NF | Status & Catatan Analisis |
| :---: | :--- | :---: | :---: | :---: | :--- |
| 1 | `users` | Lolos | Lolos | Lolos | PK tunggal `id`, email unik, peran `role` bernilai enum tunggal (`admin`/`seller`/`buyer`), alamat pengiriman sudah dipisah ke `user_addresses`. |
| 2 | `password_reset_tokens` | Lolos | Lolos | Lolos | PK `email`, menyimpan 1 token aktif per email. |
| 3 | `sessions` | Lolos | Lolos | Lolos | Standar Laravel 10 (`id` PK, `user_id` FK nullable). |
| 4 | `user_addresses` | Lolos | Lolos | Catatan* | *City-to-province* (`city_id` → `province_id`) ditoleransi karena master wilayah tidak dijadikan tabel tersendiri pada scope 1 semester. |
| 5 | `stores` | Lolos | Lolos | Catatan* | `balance` adalah agregasi berjalan dari `store_balance_logs` (**denormalisasi terkontrol** untuk `SELECT ... FOR UPDATE` saat `UC-21`/`UC-37`/`UC-53`). |
| 6 | `categories` | Lolos | Lolos | Lolos | Kategori global atomik (`name`, `slug` unik). |
| 7 | `store_categories` | Lolos | Lolos | Lolos | Etalase internal toko dengan composite unique `(store_id, slug)`; semua kolom non-key bergantung penuh pada `id` dan `(store_id, slug)`. |
| 8 | `products` | Lolos | Lolos | Catatan* | Foto & varian sudah dipisah ke `product_images` dan `product_variants` (lolos 1NF). `sold_count`, `rating_avg`, dan `stock` agregat varian adalah **denormalisasi terkontrol** untuk katalog cepat (`UC-06`/`UC-07`). |
| 9 | `product_images` | Lolos | Lolos | Lolos | Mengatasi potensi pelanggaran 1NF multi-foto produk. |
| 10 | `product_variants` | Lolos | Lolos | Lolos | Memisahkan harga & stok per varian dari tabel `products`. |
| 11 | `stock_mutations` | Lolos | Lolos | Lolos | Ledger stok *immutable* (`product_id`, `variant_id` nullable). |
| 12 | `carts` | Lolos | Lolos | Lolos | 1 keranjang per pengguna (`user_id` unik). |
| 13 | `cart_items` | Lolos | Lolos | Catatan* | Tabel asosiatif/pivot `carts` ↔ `products`/`product_variants`; perlu penanganan MySQL `NULL` pada unique `(cart_id, product_id, variant_id)`. |
| 14 | `couriers` | Lolos | Lolos | Lolos | Sudah dipisah dari `courier_services` (memenuhi 3NF). |
| 15 | `courier_services` | Lolos | Lolos | Lolos | Layanan per ekspedisi (`(courier_id, code)` unik). |
| 16 | `shipping_rates` | Lolos | Lolos | Catatan* | Kolom wilayah kota/provinsi sesuai matriks ongkir internal (`UC-12`). |
| 17 | `vouchers` | Lolos | Lolos | Lolos | Composite unique `(store_id, code)`; `used_count` dikunci atomik saat checkout (`UC-13`). |
| 18 | `payments` | Lolos | Lolos | Lolos | `payment_group_code` unik; `payload_json` adalah metadata audit webhook payment gateway (`FR-27`). |
| 19 | `orders` | Lolos | Lolos | Snapshot* | `courier_name`, `courier_service`, `shipping_address_snapshot` adalah **snapshot transaksi** (`NFR-07`). `payment_group_code` diindeks tanpa hard FK agar checkout (`UC-11`) tidak gagal sebelum `payments` dibuat (`UC-16`/`UC-17`). |
| 20 | `order_items` | Lolos | Lolos | Snapshot* | Tabel asosiatif/line-item pesanan; `*_snapshot` wajib menjaga akurasi invoice dan laporan historis. |
| 21 | `withdrawals` | Lolos | Lolos | Snapshot* | `bank_name`, `bank_account_number`, `bank_account_name` merupakan **snapshot rekening tujuan** saat penarikan diajukan (`UC-37`). |
| 22 | `store_balance_logs` | Lolos | Lolos | Lolos | Ledger saldo *immutable*; kolom `order_id` & `withdrawal_id` nullable sesuai sumber mutasi. |
| 23 | `reviews` | Lolos | Lolos | Catatan* | `order_id` & `product_id` secara teoretis transitif melalui `order_item_id`, dipertahankan sebagai **denormalisasi terkontrol** untuk mempercepat query ulasan produk (`UC-08`, `UC-22`) & relasi langsung `Order->reviews()`. |
| 24 | `complaints` | Lolos | Lolos | Lolos | 1 tiket komplain per order (`order_id` unik). |
| 25 | `notifications` | Lolos | Lolos | Lolos | `data` bertipe `json` sebagai payload notifikasi fleksibel (`UC-30`). |
| 26 | `audit_logs` | Lolos | Lolos | Lolos | Log audit moderasi admin dengan referensi target (`target_type`, `target_id`). |

---

## 4. Contoh Analisis Detail pada 7 Tabel Kunci

### 4.1 `users`
- **1NF:** Setiap kolom (`name`, `email`, `phone`, `role`, `avatar`) bersifat atomik. Daftar alamat pengiriman tidak disimpan dalam `users` melainkan di tabel `user_addresses`.
- **2NF & 3NF:** PK tunggal `id`, seluruh atribut bergantung penuh pada `id` dan tidak ada ketergantungan transitif antarkolom non-key. Role disimpan sebagai `enum('admin','seller','buyer')` karena satu akun hanya memegang satu role aktif pada satu waktu.

### 4.2 `stores`
- **1NF:** Seluruh profil toko (`name`, `slug`, `phone`, `address`, data rekening bank) bernilai tunggal; daftar etalase dan daftar produk masing-masing berada di `store_categories` dan `products`.
- **2NF & 3NF:** Bergantung penuh pada `id`. Kolom `balance` (`DECIMAL(15,2)`) merupakan nilai berjalan dari penjumlahan transaksi `store_balance_logs` (`credit - debit`), dipertahankan secara sengaja agar mekanisme *pessimistic locking* (`SELECT ... FOR UPDATE`) pada pencairan dana (`UC-37`, `UC-53`) berjalan cepat dan bebas *race condition*.

### 4.3 `products`
- **1NF:** Multi-foto tidak disimpan dalam kolom JSON/teks, melainkan dipisah ke `product_images`; variasi ukuran/warna dipisah ke `product_variants`.
- **2NF & 3NF:** `store_id`, `category_id`, `store_category_id` merujuk langsung ke induknya. `sold_count` dan `rating_avg` adalah nilai agregat turunan dari `order_items` dan `reviews` yang didenormalisasi secara terkontrol agar pengurutan "Terlaris" dan "Rating Tertinggi" pada katalog (`UC-07`) tidak memerlukan agregasi berat setiap kali halaman katalog dibuka.

### 4.4 `orders`
- **1NF:** Item barang tidak diletakkan pada `orders`, melainkan dipecah ke `order_items`. Kolom `shipping_address_snapshot` menggunakan `JSON` karena seluruh struktur alamat pengiriman pada saat checkout harus membeku sebagai arsip transaksi (bukan entitas relasional yang ikut berubah saat pembeli mengedit `user_addresses`).
- **2NF & 3NF:** Seluruh nominal (`subtotal`, `discount_amount`, `shipping_cost`, `platform_fee`, `total_amount`) menggunakan `DECIMAL(15,2)`. Kolom `courier_name` dan `courier_service` tetap disimpan bersama `courier_service_id` sebagai **snapshot** nama layanan saat pesanan dibuat agar perubahan master kurir tidak merusak label pengiriman (`UC-33`).

### 4.5 `order_items`
- **1NF:** Setiap baris mewakili tepat 1 SKU/varian dalam 1 pesanan (`quantity`, `subtotal`).
- **2NF & 3NF:** Berfungsi sebagai tabel asosiatif/line-item antara `orders` dan `products`/`product_variants`. Kolom `product_name_snapshot`, `variant_name_snapshot`, `price_snapshot`, dan `weight_snapshot` wajib ada berdasarkan aturan bisnis `NFR-07` untuk keakuratan invoice (`UC-18`) dan laporan pendapatan historis (`UC-39`, `UC-41`).

### 4.6 `payments`
- **1NF:** Kanal dan metode pembayaran bersifat atomik (`method`, `channel`, `status`), sementara log respons webhook mentah dari Midtrans disimpan pada `payload_json` (`JSON`) sebagai jejak audit integrasi (`FR-27`, `UC-16`).
- **2NF & 3NF:** Kunci bisnis unik adalah `payment_group_code`, yang mengelompokkan 1 atau beberapa `orders` hasil *split-order checkout* (`UC-11`).

### 4.7 `reviews`
- **1NF:** Satu ulasan menyimpan satu `rating` (`tinyint` 1–5), satu `comment`, satu `photo_path`, dan satu `seller_reply`.
- **2NF & 3NF:** Memiliki *unique constraint* pada `order_item_id` untuk menjamin aturan 1 item pesanan hanya dapat diulas 1 kali (`UC-22`). Kolom `order_id` dan `product_id` sebenarnya dapat ditelusuri lewat `order_item_id`, namun dipertahankan sebagai denormalisasi terkontrol untuk menyederhanakan indeks query daftar ulasan produk (`UC-08`) dan perhitungan rata-rata rating (`UC-22`, `UC-38`).

---

## 5. Permasalahan yang Ditemukan & Perbaikan yang Dilakukan

| No | Permasalahan yang Ditemukan | Dampak Teknis | Perbaikan / Keputusan |
| :---: | :--- | :--- | :--- |
| 1 | **Potensi kegagalan urutan insert pada relasi `orders.payment_group_code` → `payments.payment_group_code`** | Pada `UC-11`, `orders` dibuat lebih dahulu saat checkout sebelum `payments` dibuat di `UC-16`/`UC-17`. Hard FK di MySQL akan melempar error *foreign key constraint fails*. | Pada `erd.dbml` tetap didokumentasikan relasi logisnya, sementara di migrasi MySQL `orders.payment_group_code` diberi **index** (bukan hard FK constraint) agar checkout dan pembayaran terpisah berjalan aman. |
| 2 | **Perilaku `NULL` pada Unique Index Komposit MySQL (`cart_items` & `product_sales_stats`)** | Di MySQL, `(cart_id, product_id, variant_id)` dengan `variant_id = NULL` tetap mengizinkan baris duplikat karena `NULL != NULL`. | Pada skema & migrasi `product_sales_stats`, ditambahkan kolom `variant_key` (atau dokumentasi constraint `UNIQUE` dengan nilai `0` / penanganan validasi di service layer untuk `cart_items`). |
| 3 | **Kurangnya histori transisi status pesanan secara lengkap** | Tabel `orders` hanya memiliki 4 kolom timestamp (`paid_at`, `shipped_at`, `completed_at`, `cancelled_at`), sehingga status `awaiting_verification`, `processing`, `disputed`, `refunded`, dan aktor pengubahnya tidak terekam. | Menambahkan tabel `order_status_logs` ke `erd.dbml` dan migrasi untuk mendukung linimasa `UC-19` dan audit status. |
| 4 | **Kebutuhan indeks tambahan pada `products`, `orders`, `payments`, `withdrawals`, `stock_mutations`** | Query laporan (`RPT-01` s.d. `RPT-12`) dan pencarian produk/SKU berisiko melakukan *full table scan* saat data membesar. | Menambahkan indeks komposit khusus pelaporan dan pencarian SKU pada `erd.dbml` dan file migrasi, serta menambahkan 3 tabel summary (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`). |
| 5 | **Rekomendasi Non-Struktural (Tidak Mengubah Scope):** Atribut wilayah (`province_id`, `city_id`) & `stores.business_category` | Ketergantungan transitif kecil (`city_id` → `province_id`) karena master provinsi/kota belum berupa tabel DB tersendiri. | Dipertahankan sesuai scope 1 semester (`02-scope-aplikasi.md` & `class-diagram.puml`); direkomendasikan menambah tabel `provinces`/`cities` jika diintegrasikan API ekspedisi di pengembangan lanjutan. |

---

## 6. Justifikasi Atribut Snapshot, JSON, dan Redundansi Terkontrol

1. **Atribut Snapshot (Wajib Dipertahankan):**
   - `orders.shipping_address_snapshot` (`json`), `orders.courier_name`, `orders.courier_service`
   - `order_items.product_name_snapshot`, `variant_name_snapshot`, `price_snapshot`, `weight_snapshot`
   - `withdrawals.bank_name`, `bank_account_number`, `bank_account_name`
   - **Alasan:** Data transaksi, invoice PDF (`RPT-10`), label pengiriman (`RPT-10`), dan laporan keuangan tidak boleh berubah jika pengguna mengganti alamat, penjual mengubah harga produk/rekening bank, atau admin mengubah nama layanan kurir di masa depan (`NFR-07`).
2. **Atribut JSON (Metadata Konfigurasi/Log):**
   - `payments.payload_json`: Menyimpan respons JSON mentah webhook Midtrans yang strukturnya berbeda-beda per kanal pembayaran (VA/QRIS/E-Wallet).
   - `notifications.data`: Menyimpan metadata dinamis notifikasi (id pesanan, nomor resi, stok produk, alasan penolakan) sesuai pola Laravel Notifications.
3. **Redundansi Terkontrol untuk Laporan & Performa:**
   - `stores.balance` (sinkron dengan `store_balance_logs`), `products.sold_count`, `products.rating_avg`, `products.stock` (saat bervarian), `reviews.order_id`/`product_id`, serta 3 tabel summary (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`).

---

## 7. Kesimpulan Hasil Normalisasi

Seluruh **26 tabel inti** hasil penurunan `class-diagram.puml` telah memenuhi prinsip **1NF, 2NF, dan 3NF** dengan pengecualian terukur (*controlled denormalization* dan *transaction snapshots*) yang diperlukan untuk integritas historis transaksi e-commerce, kontrol konkurensi stok/saldo, serta kinerja **12 modul pelaporan bisnis** TokoKita. Setelah evaluasi kebutuhan laporan (`RPT-01` s.d. `RPT-12`) dan linimasa status pesanan (`UC-19`), skema final pada `erd.dbml` berjumlah **30 tabel**.
