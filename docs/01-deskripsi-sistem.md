# Analisis Kebutuhan Sistem: TokoKita

**Dokumen:** `docs/01-deskripsi-sistem.md`  
**Nama Aplikasi:** TokoKita  
**Jenis Sistem:** Platform E-Commerce Multi-Toko untuk UMKM  
**Stack Teknologi:** Laravel 10 (PHP 8.1+) dan MySQL (8.0+)  
**Konteks:** Proyek Aplikasi Web Skripsi  

---

## 1. Ringkasan Eksekutif & Deskripsi Umum

**TokoKita** adalah platform e-commerce berbasis web yang dirancang khusus untuk membantu pelaku Usaha Mikro, Kecil, dan Menengah (UMKM) bertransformasi secara digital. Melalui satu platform terpadu, pemilik usaha kecil dapat mendaftar dan membuka toko online secara mandiri, mengelola katalog produk serta inventaris stok, memproses pesanan pelanggan dari tahap pembayaran hingga pengiriman, serta menerima pembayaran dari pembeli umum.

Selain mendukung transaksi jual-beli (*front-office*), TokoKita menitikberatkan pada pengelolaan operasional toko yang menyeluruh (*back-office*) dan penyediaan beragam **laporan bisnis dan analitik** (penjualan, keuangan, inventaris, produk terlaris, dan perilaku pelanggan) agar pemilik UMKM dapat memantau kesehatan usaha dan mengambil keputusan berbasis data.

### 1.1 Tujuan Sistem
1. Menyediakan sarana toko online yang mudah digunakan bagi pelaku UMKM tanpa harus membangun situs web dari nol.
2. Mendigitalisasi operasional toko UMKM secara terintegrasi: manajemen produk, pemantauan stok real-time, pemrosesan pesanan terstruktur, hingga pencatatan pembayaran.
3. Memberikan pengalaman belanja yang aman, transparan, dan nyaman bagi pembeli umum (pencarian produk, keranjang belanja, pembayaran, pelacakan resi, dan ulasan).
4. Menyajikan laporan operasional dan kinerja bisnis secara otomatis (harian, mingguan, bulanan, dan kustom) lengkap dengan fitur ekspor PDF/Excel.
5. Menyediakan panel administrasi terpusat bagi pengelola platform untuk memverifikasi toko UMKM, menjaga kualitas katalog, dan memantau keseluruhan transaksi.

### 1.2 Ruang Lingkup Sistem (Scope)
**Termasuk dalam ruang lingkup (In-Scope):**
- Manajemen multi-toko (satu akun pemilik toko mengelola satu toko UMKM; pembeli dapat berbelanja dari berbagai toko).
- Katalog produk dengan kategori, varian sederhana (mis. ukuran/warna), harga, berat, diskon, dan riwayat mutasi stok.
- Alur belanja lengkap: pencarian, filter, keranjang belanja, checkout terpisah per toko, perhitungan ongkos kirim, pembayaran, pelacakan status, hingga ulasan produk.
- Dukungan pembayaran terintegrasi (simulasi/sandbox Payment Gateway seperti Midtrans dan/atau Transfer Bank Manual dengan verifikasi bukti bayar).
- Manajemen operasional toko: manajemen pesanan, cetak label/invoice, peringatan stok menipis, pengelolaan voucher toko, serta penanganan komplain sederhana.
- Modul pelaporan lengkap untuk Pemilik Toko dan ringkasan eksekutif untuk Admin Platform.

**Di luar ruang lingkup awal (Out-of-Scope / Pengembangan Lanjutan):**
- Aplikasi mobile native (Android/iOS) — sistem dibangun sebagai aplikasi web responsif (*mobile-friendly web*).
- Fitur *live streaming* jualan dan iklan berbayar internal (*ads bidding*).
- Integrasi akuntansi perpajakan penuh (seperti e-Faktur) dan sistem POS kasir *offline* fisik.

---

## 2. Identifikasi Aktor & Matriks Hak Akses (RBAC)

Sistem membagi pengguna ke dalam empat peran utama:

| Aktor | Deskripsi | Hak Akses Utama |
| :--- | :--- | :--- |
| **Pengunjung (Guest)** | Pengguna umum yang belum login. | Melihat beranda, mencari dan memfilter produk, melihat halaman toko, membaca deskripsi & ulasan produk. |
| **Pembeli (Buyer)** | Pengguna terdaftar yang melakukan pembelian. | Mengelola profil & alamat pengiriman, wishlist, keranjang belanja, checkout, melakukan pembayaran, melacak pesanan, konfirmasi penerimaan, mengajukan komplain, memberi rating & ulasan, mengunduh invoice. |
| **Pemilik Toko (Seller / UMKM)** | Pelaku usaha yang telah membuka dan terverifikasi tokonya. | Mengelola profil & status toko, CRUD produk & varian, memantau & menyesuaikan stok, mengelola voucher toko, memproses pesanan & input resi, memantau saldo/pencairan dana, membalas ulasan, mengakses dashboard & seluruh laporan bisnis toko. |
| **Admin Platform** | Pengelola utama platform TokoKita. | Memverifikasi pendaftaran toko UMKM, mengelola kategori global & daftar kurir, memoderasi pengguna/produk/ulasan, memantau transaksi & menyelesaikan sengketa komplain, memproses pencairan dana (*withdraw*) toko, melihat laporan agregat platform. |

> **Catatan Arsitektur Akun:** Seorang pengguna terdaftar pada dasarnya memiliki akun dasar sebagai **Pembeli**, dan dapat mengajukan aktivasi menjadi **Pemilik Toko** (atau mendaftar langsung sebagai penjual) dengan peran `seller` tanpa perlu membuat akun email yang berbeda.

---

## 3. Arsitektur & Alur Proses Utama

### 3.1 Alur Siklus Hidup Pesanan (Order State Machine)

```mermaid
stateDiagram-v2
    [*] --> pending_payment : Checkout dibuat
    pending_payment --> awaiting_verification : Unggah bukti bayar (Transfer Manual)
    pending_payment --> paid : Webhook Payment Gateway sukses
    awaiting_verification --> paid : Pembayaran diverifikasi
    awaiting_verification --> pending_payment : Bukti bayar ditolak (minta unggah ulang)
    pending_payment --> cancelled : Dibatalkan pembeli / Kedaluwarsa (expired)
    paid --> processing : Penjual mengonfirmasi & mengemas pesanan
    paid --> cancelled : Penjual menolak / stok tidak mencukupi (refund)
    processing --> shipped : Penjual input nomor resi pengiriman
    shipped --> completed : Pembeli konfirmasi diterima / Auto-complete H+N
    shipped --> disputed : Pembeli ajukan komplain
    disputed --> completed : Komplain selesai (lanjut ke penjual)
    disputed --> refunded : Komplain disetujui (dana dikembalikan)
    completed --> [*]
    cancelled --> [*]
    refunded --> [*]
```

### 3.2 Arsitektur Teknis Aplikasi (Laravel 10 + MySQL)

```mermaid
flowchart LR
    Client["Browser Pembeli / Penjual / Admin<br/>(Blade + Tailwind CSS / Alpine.js)"]
    Routes["Laravel 10 Routes & Middleware<br/>(Auth, Role, VerifiedStore, CSRF)"]
    Controllers["Controllers & FormRequest<br/>(Validasi Input & Otorisasi Policy)"]
    Services["Service Layer<br/>(CheckoutService, StockService,<br/>PaymentService, ReportService)"]
    Models["Eloquent ORM & DB Transactions<br/>(MySQL 8.0 + Indexing + Row Locking)"]
    External["Integrasi Eksternal<br/>(Payment Gateway Sandbox,<br/>PDF DomPDF, Excel Export, Mail/Notif)"]

    Client --> Routes --> Controllers --> Services --> Models
    Services --> External
```

---

## 4. Kebutuhan Fungsional (Functional Requirements)

Prioritas menggunakan metode **MoSCoW** (*Must Have*, *Should Have*, *Could Have*).

### 4.1 Modul Autentikasi, Akun & Alamat
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-01` | Sistem menyediakan registrasi pengguna baru (nama, email, no. HP, password) dengan validasi email unik. | Guest | Must Have |
| `FR-02` | Sistem menyediakan login, logout, lupa kata sandi (reset password via email), dan manajemen sesi aman. | Semua Pengguna | Must Have |
| `FR-03` | Pengguna dapat memperbarui profil akun, foto profil, nomor telepon, dan mengubah kata sandi. | Buyer, Seller, Admin | Must Have |
| `FR-04` | Pembeli dapat menambah, mengubah, menghapus, dan menetapkan alamat pengiriman utama (label alamat, penerima, no. HP, provinsi, kota/kabupaten, kecamatan, kode pos, detail jalan). | Buyer | Must Have |

### 4.2 Modul Pendaftaran & Manajemen Toko UMKM
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-05` | Pengguna dapat mengajukan pembukaan toko UMKM dengan mengisi nama toko, slug URL toko, deskripsi usaha, kategori usaha utama, alamat toko (asal pengiriman), nomor rekening bank, dan dokumen verifikasi (mis. KTP/NIB opsional). | Buyer / Calon Seller | Must Have |
| `FR-06` | Admin Platform dapat meninjau pengajuan toko baru serta menyetujui (*approve*) atau menolak (*reject*) dengan catatan alasan. | Admin | Must Have |
| `FR-07` | Pemilik Toko dapat mengubah informasi toko (logo, banner, deskripsi, kontak, jam operasional, dan status toko **Buka / Tutup Sementara**). | Seller | Must Have |
| `FR-08` | Sistem menampilkan halaman *Storefront* publik untuk setiap toko aktif yang memuat profil toko, rating rata-rata, daftar produk, dan etalase toko. | Guest, Buyer | Must Have |

### 4.3 Modul Katalog Produk & Manajemen Inventaris
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-09` | Admin Platform dapat mengelola daftar kategori produk global beserta ikon/slug-nya. | Admin | Must Have |
| `FR-10` | Pemilik Toko dapat membuat etalase/kategori internal toko untuk mengelompokkan produknya sendiri. | Seller | Should Have |
| `FR-11` | Pemilik Toko dapat melakukan CRUD produk (nama, kategori, deskripsi, harga normal, harga promo, berat dalam gram, SKU, stok, minimum stok alert, status aktif/arsip, serta multi-foto produk dengan foto utama). | Seller | Must Have |
| `FR-12` | Pemilik Toko dapat menambahkan varian produk (misalnya ukuran atau warna) yang memiliki harga dan stok masing-masing. | Seller | Should Have |
| `FR-13` | Sistem secara otomatis mengurangi stok saat pesanan dibuat/dibayar dan mengembalikan stok secara otomatis apabila pesanan dibatalkan atau melewati batas waktu pembayaran. | Sistem | Must Have |
| `FR-14` | Setiap perubahan stok (penjualan, pembatalan, penyesuaian manual *stock opname* oleh penjual) tercatat pada **Riwayat Mutasi Stok** (*stock logs*) beserta keterangan dan waktu kejadian. | Seller, Sistem | Must Have |
| `FR-15` | Sistem menampilkan peringatan stok menipis (*Low Stock Alert*) di dashboard penjual jika stok produk mencapai atau di bawah ambang batas `min_stock`. | Seller | Must Have |

### 4.4 Modul Eksplorasi, Pencarian & Keranjang Belanja
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-16` | Pengunjung/Pembeli dapat mencari produk berdasarkan kata kunci nama/deskripsi dan memfilter berdasarkan kategori, rentang harga, kota asal toko, serta mengurutkan (terbaru, terlaris, termurah, termahal, rating tertinggi). | Guest, Buyer | Must Have |
| `FR-17` | Pembeli dapat menyimpan produk ke daftar favorit (**Wishlist**). | Buyer | Could Have |
| `FR-18` | Pembeli dapat menambahkan produk (beserta varian & jumlah) ke **Keranjang Belanja**; item di keranjang dikelompokkan otomatis berdasarkan masing-masing toko. | Buyer | Must Have |
| `FR-19` | Sistem memvalidasi ketersediaan stok dan status aktif produk/toko secara real-time saat pembeli mengubah jumlah di keranjang atau hendak checkout. | Sistem | Must Have |

### 4.5 Modul Checkout, Pesanan & Pengiriman
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-20` | Pembeli dapat melakukan checkout untuk produk dari satu toko maupun beberapa toko sekaligus; sistem menghasilkan transaksi pesanan (`orders`) terpisah per toko dengan nomor invoice unik. | Buyer | Must Have |
| `FR-21` | Pembeli memilih alamat pengiriman dan metode pengiriman/kurir per toko; sistem menghitung estimasi ongkos kirim berdasarkan berat total pesanan dan tarif kurir (tarif per wilayah/berat atau integrasi API ongkir). | Buyer | Must Have |
| `FR-22` | Pemilik Toko dapat membuat kode **Voucher/Diskon Toko** (potongan nominal atau persentase, minimal belanja, kuota penggunaan, masa berlaku) yang dapat diklaim/dipakai pembeli saat checkout. | Seller, Buyer | Should Have |
| `FR-23` | Pemilik Toko menerima notifikasi pesanan baru, melihat detail pesanan, mencetak **Slip Pesanan / Label Pengiriman**, serta mengubah status pesanan (`Diproses` -> `Dikirim` dengan wajib mengisi nomor resi & kurir). | Seller | Must Have |
| `FR-24` | Pembeli dapat melacak status pesanan, melihat nomor resi, dan menekan tombol **Konfirmasi Pesanan Diterima** (atau sistem menyelesaikan otomatis setelah `N` hari sejak dikirim jika tidak ada komplain). | Buyer, Sistem | Must Have |
| `FR-25` | Sistem membatalkan pesanan secara otomatis (*scheduler/cron*) apabila pembayaran belum diselesaikan melewati batas waktu (mis. 24 jam). | Sistem | Must Have |

### 4.6 Modul Pembayaran & Keuangan Toko
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-26` | Sistem mendukung pembayaran melalui **Payment Gateway** (virtual account, QRIS, e-wallet mode sandbox dengan verifikasi callback/webhook otomatis) dan/atau **Transfer Bank Manual** (pembeli mengunggah bukti transfer untuk diverifikasi Admin/Penjual). | Buyer, Seller/Admin | Must Have |
| `FR-27` | Sistem mencatat setiap transaksi pembayaran (kode transaksi, metode, nominal, waktu bayar, status, payload log) serta menghasilkan **Invoice Digital** (dapat diunduh PDF). | Sistem, Buyer | Must Have |
| `FR-28` | Sistem menerapkan pencatatan saldo toko (*Store Wallet* / Escrow): dana dari pesanan berstatus `completed` masuk ke saldo tersedia toko (dikurangi biaya admin platform jika diberlakukan). | Sistem, Seller | Should Have |
| `FR-29` | Pemilik Toko dapat mengajukan permintaan pencairan dana (*Withdraw*) ke rekening bank terdaftar, dan Admin Platform dapat memproses serta mengunggah bukti transfer pencairan. | Seller, Admin | Should Have |

### 4.7 Modul Ulasan, Rating & Layanan Komplain
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-30` | Pembeli hanya dapat memberikan rating (bintang 1–5), ulasan teks, dan foto ulasan pada produk dari pesanan yang berstatus `completed`. | Buyer | Must Have |
| `FR-31` | Pemilik Toko dapat memberikan balasan resmi pada ulasan pembeli. | Seller | Should Have |
| `FR-32` | Pembeli dapat mengajukan komplain/retur saat pesanan berstatus `shipped` (disertai alasan & bukti foto/video) sebelum dana diteruskan ke penjual; Admin berperan sebagai mediator jika terjadi sengketa. | Buyer, Seller, Admin | Should Have |

### 4.8 Modul Dashboard Operasional & Pelaporan Bisnis (Reporting)
Bagian ini merupakan fitur kunci untuk mendukung pemantauan kinerja UMKM:

| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-33` | **Dashboard Kinerja Toko:** Menampilkan ringkasan metrik real-time (total omzet bulan berjalan, jumlah pesanan baru/perlu dikirim, produk terjual, rata-rata rating toko, grafik tren penjualan 7/30 hari, serta daftar produk stok menipis). | Seller | Must Have |
| `FR-34` | **Laporan Penjualan & Pendapatan:** Menampilkan rekap transaksi berdasarkan filter rentang tanggal, status pesanan, dan metode pembayaran. Memuat total pesanan, omzet kotor (*gross sales*), total diskon/voucher, ongkos kirim, dan pendapatan bersih (*net revenue*). | Seller | Must Have |
| `FR-35` | **Laporan Produk Terlaris & Performa Katalog:** Mengurutkan produk berdasarkan kuantitas terjual, total kontribusi pendapatan, jumlah dilihat (*views* opsional), dan rata-rata rating untuk membantu strategi stok & promosi. | Seller | Must Have |
| `FR-36` | **Laporan Inventaris & Mutasi Stok:** Menampilkan posisi stok akhir tiap produk/varian, nilai valuasi stok (harga × stok), daftar produk stok kritis/habis, produk tidak terjual (*slow-moving*), serta riwayat stok masuk/keluar per periode. | Seller | Must Have |
| `FR-37` | **Laporan Pelanggan Toko:** Menampilkan daftar pelanggan yang pernah bertransaksi, frekuensi belanja (*repeat buyer*), tanggal belanja terakhir, dan total nilai belanja tertinggi. | Seller | Should Have |
| `FR-38` | **Laporan Keuangan & Pencairan Dana:** Merangkum arus dana masuk per pesanan selesai, potongan biaya platform (jika ada), status saldo tertahan vs saldo tersedia, dan riwayat penarikan dana (*payout*). | Seller | Should Have |
| `FR-39` | **Ekspor & Cetak Laporan:** Seluruh laporan utama dapat diekspor ke format **PDF** (siap cetak untuk pembukuan UMKM) dan **Excel / CSV** (untuk olah data lanjutan). | Seller, Admin | Must Have |
| `FR-40` | **Dashboard & Laporan Admin Platform:** Menampilkan pertumbuhan jumlah toko UMKM aktif, GMV (*Gross Merchandise Value*) platform, volume transaksi per kategori/kota, status komplain, serta rekap pencairan dana. | Admin | Must Have |

### 4.9 Modul Notifikasi & Moderasi
| Kode | Kebutuhan Fungsional | Aktor | Prioritas |
| :--- | :--- | :--- | :--- |
| `FR-41` | Sistem mengirim notifikasi (in-app notification dan/atau email) untuk kejadian penting: pesanan baru, pembayaran berhasil, pesanan dikirim + resi, pesanan selesai, verifikasi toko, dan peringatan stok menipis. | Semua | Must Have |
| `FR-42` | Admin Platform dapat menonaktifkan/suspend sementara toko atau produk yang melanggar ketentuan serta mencatat aktivitas penting pada log audit. | Admin | Should Have |

---

## 5. Kebutuhan Non-Fungsional (Non-Functional Requirements)

| Kategori | Kode | Spesifikasi Kebutuhan |
| :--- | :--- | :--- |
| **Keamanan (Security)** | `NFR-01` | Kata sandi pengguna wajib di-hash menggunakan `Bcrypt` atau `Argon2id` melalui mekanisme bawaan Laravel Hash. |
| | `NFR-02` | Seluruh endpoint dilindungi dari serangan CSRF, XSS (escaping Blade `{{ }}`), dan SQL Injection (penggunaan Eloquent ORM / Query Builder parameter binding). |
| | `NFR-03` | Otorisasi berbasis peran dan kepemilikan data menggunakan Laravel Middleware & Policy (misal: Penjual A tidak boleh melihat, mengubah, atau mengakses laporan toko Penjual B). |
| | `NFR-04` | Validasi ketat pada unggahan file (gambar produk, bukti bayar, dokumen toko): pembatasan tipe MIME (`jpg, jpeg, png, webp, pdf`) dan ukuran maksimal (mis. 2 MB), disimpan di direktori storage yang aman. |
| | `NFR-05` | Callback/Webhook Payment Gateway wajib diverifikasi menggunakan *signature key* resmi sebelum mengubah status pembayaran. |
| **Integritas Data & Konkurensi** | `NFR-06` | Proses checkout, pengurangan stok, dan pencatatan pembayaran wajib dibungkus dalam `DB::transaction()` dengan *pessimistic locking* (`lockForUpdate()`) pada baris stok produk untuk mencegah *overselling* (*race condition*). |
| | `NFR-07` | Tabel `order_items` wajib menyimpan *snapshot* nama produk, nama varian, SKU, berat, dan harga satuan saat transaksi terjadi agar perubahan harga produk di masa depan tidak merusak akurasi laporan historis dan invoice. |
| | `NFR-08` | Entitas `stores`, `products`, dan `users` menggunakan *Soft Deletes* (`deleted_at`) agar referensi historis pada data transaksi lama tetap utuh. |
| **Kinerja (Performance)** | `NFR-09` | Query database dioptimalkan dengan indeks MySQL pada kolom foreign key, `status`, `slug`, `order_number`, dan `created_at` (penting untuk filter laporan). |
| | `NFR-10` | Daftar data menggunakan *pagination* dan *eager loading* (`with()`) untuk mencegah masalah *N+1 Query*. |
| | `NFR-11` | Halaman katalog dan detail produk dimuat dalam waktu < 2 detik pada kondisi normal pengujian lokal/staging. |
| **Kegunaan (Usability)** | `NFR-12` | Antarmuka pengguna responsif untuk layar desktop dan perangkat mobile, menggunakan bahasa Indonesia yang konsisten, jelas, serta umpan balik validasi form yang informatif. |
| **Pemeliharaan (Maintainability)** | `NFR-13` | Kode mengikuti standar arsitektur Laravel 10 (MVC + Service Layer + FormRequest + Policy) dan standar penulisan PSR-12 agar mudah diuji dan dikembangkan lebih lanjut. |

---

## 6. Perancangan Model Data Konseptual (MySQL)

Berikut rancangan entitas utama dan relasinya sebagai landasan perancangan skema database MySQL pada tahap desain berikutnya:

```mermaid
erDiagram
    users ||--o{ user_addresses : "memiliki"
    users ||--o| stores : "mengelola"
    users ||--o{ carts : "memiliki"
    users ||--o{ orders : "membuat"
    users ||--o{ reviews : "menulis"

    stores ||--o{ store_categories : "membuat"
    stores ||--o{ products : "menjual"
    stores ||--o{ vouchers : "menerbitkan"
    stores ||--o{ orders : "menerima"
    stores ||--o{ withdrawals : "mengajukan"

    categories ||--o{ products : "mengelompokkan"
    products ||--o{ product_images : "memiliki"
    products ||--o{ product_variants : "memiliki"
    products ||--o{ stock_mutations : "mencatat"
    products ||--o{ reviews : "mendapat"

    carts ||--o{ cart_items : "berisi"
    products ||--o{ cart_items : "ditambahkan"

    orders ||--o{ order_items : "terdiri dari"
    orders ||--o{ payments : "dibayar via"
    orders ||--o| complaints : "memiliki"
    orders ||--o{ reviews : "memicu"
```

### Ringkasan Entitas Inti
1. **`users`**: `id`, `name`, `email`, `password`, `phone`, `role` (`admin`, `seller`, `buyer`), `avatar`, `is_active`, `email_verified_at`.
2. **`user_addresses`**: `id`, `user_id`, `label`, `recipient_name`, `phone`, `province_id`, `city_id`, `district`, `postal_code`, `address_detail`, `is_default`.
3. **`stores`**: `id`, `user_id`, `name`, `slug`, `description`, `logo`, `banner`, `phone`, `province_id`, `city_id`, `address`, `bank_name`, `bank_account_number`, `bank_account_name`, `status` (`pending`, `active`, `rejected`, `suspended`), `is_open`, `balance`, `verified_at`.
4. **`categories`** & **`store_categories`**: `id`, `name`, `slug`, `parent_id`/`store_id`, `icon`.
5. **`products`**: `id`, `store_id`, `category_id`, `store_category_id`, `name`, `slug`, `sku`, `description`, `price`, `discount_price`, `stock`, `min_stock`, `weight_gram`, `has_variants`, `is_active`, `sold_count`, `rating_avg`.
6. **`product_variants`** & **`product_images`**: menyimpan variasi (nama varian, SKU, harga, stok) dan daftar foto produk (`image_path`, `is_primary`).
7. **`stock_mutations`**: `id`, `product_id`, `variant_id`, `type` (`in`, `out`, `adjustment`), `quantity`, `stock_before`, `stock_after`, `reference_type`, `reference_id`, `notes`, `created_by`.
8. **`carts`** & **`cart_items`**: keranjang belanja per pengguna beserta item produk, varian, dan `qty`.
9. **`vouchers`**: `id`, `store_id`, `code`, `type` (`fixed`, `percent`), `value`, `min_purchase`, `max_discount`, `quota`, `used_count`, `starts_at`, `ends_at`, `is_active`.
10. **`orders`**: `id`, `order_number`, `buyer_id`, `store_id`, `voucher_id`, `shipping_address_snapshot` (JSON), `courier_name`, `courier_service`, `shipping_cost`, `tracking_number`, `subtotal`, `discount_amount`, `total_amount`, `platform_fee`, `status`, `buyer_note`, `paid_at`, `shipped_at`, `completed_at`, `cancelled_at`.
11. **`order_items`**: `id`, `order_id`, `product_id`, `variant_id`, `product_name_snapshot`, `variant_name_snapshot`, `price_snapshot`, `weight_snapshot`, `quantity`, `subtotal`.
12. **`payments`**: `id`, `order_id` (atau `payment_group_code` jika gabungan beberapa toko), `method` (`gateway`, `manual_transfer`), `channel`, `amount`, `status` (`pending`, `paid`, `failed`, `expired`), `proof_image`, `gateway_reference`, `payload_json`, `paid_at`.
13. **`withdrawals`**: `id`, `store_id`, `amount`, `bank_name`, `bank_account_number`, `bank_account_name`, `status` (`pending`, `approved`, `rejected`), `proof_image`, `admin_note`, `processed_at`.
14. **`reviews`** & **`complaints`**: menyimpan rating, komentar, balasan penjual, serta tiket sengketa/retur pesanan.

---

## 7. Aturan Bisnis Penting (Business Rules)

1. **Pemisahan Pesanan Per Toko:** Jika pembeli melakukan checkout barang dari 2 toko UMKM berbeda secara bersamaan, sistem tetap membuat 2 record `orders` terpisah (satu untuk tiap toko) agar perhitungan ongkos kirim, nomor resi, status proses, dan omzet masing-masing toko tetap independen, meskipun pembayarannya dapat digabungkan dalam satu kode tagihan pembayaran (*payment group*).
2. **Keakuratan Data Historis Laporan:** Nilai transaksi pada laporan penjualan hanya menghitung pesanan dengan status valid (`paid`, `processing`, `shipped`, `completed`), dan **tidak** memasukkan pesanan `pending_payment`, `cancelled`, maupun `refunded` ke dalam angka omzet realisasi.
3. **Pembatalan Otomatis:** Pesanan yang berstatus `pending_payment` melewati batas waktu (misal 24 jam) dibatalkan otomatis oleh *Laravel Task Scheduler* dan stok produk dikembalikan beserta pencatatan di `stock_mutations`.
4. **Batasan Ulasan:** Satu item produk dalam satu pesanan selesai hanya dapat diulas satu kali oleh pembeli yang bersangkutan.
5. **Integritas Penjual:** Pemilik toko tidak dapat membeli produk dari tokonya sendiri (untuk mencegah manipulasi transaksi, ulasan palsu, dan penggelembungan laporan produk terlaris).

---

## 8. Rekomendasi Implementasi di Laravel 10

Untuk mendukung kelancaran pengembangan skripsi serta kejelasan struktur kode:
1. **Starter Kit & UI:** `laravel/breeze` (Blade + Tailwind CSS + Alpine.js) sebagai fondasi autentikasi yang ringan dan mudah dikustomisasi untuk area Pembeli, Dashboard Penjual, dan Panel Admin.
2. **Otorisasi:** Middleware khusus (`RoleMiddleware`, `EnsureStoreIsActive`) dikombinasikan dengan Laravel **Policies** (`ProductPolicy`, `OrderPolicy`, `StorePolicy`).
3. **Pemrosesan Latar Belakang & Penjadwalan:** Laravel Scheduler (`app/Console/Kernel.php`) untuk auto-cancel order kedaluwarsa dan auto-complete pesanan yang sudah dikirim melebihi batas hari konfirmasi.
4. **Pembuatan Laporan & Ekspor:**
   - **PDF (Invoice, Label Pengiriman, Laporan Penjualan/Stok):** `barryvdh/laravel-dompdf`
   - **Excel / CSV:** `maatwebsite/excel`
   - **Visualisasi Grafik Dashboard:** Chart.js atau ApexCharts melalui endpoint/data agregasi dari `ReportService`.
5. **Pembayaran:** Integrasi `midtrans/midtrans-php` (mode Sandbox) untuk simulasi pembayaran real-time atau fitur unggah bukti transfer manual sebagai alternatif/pendukung pengujian lokal tanpa ketergantungan jaringan eksternal.
