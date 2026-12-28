# Penentuan Scope Aplikasi Skripsi (1 Semester): TokoKita

**Dokumen:** `docs/02-scope-aplikasi.md`  
**Referensi:** [01-deskripsi-sistem.md](file:///d:/laragon/www/toko-umkm-app/docs/01-deskripsi-sistem.md)  
**Target Waktu Pengerjaan:** 1 Semester (± 14–16 Minggu Efektif)  
**Stack Teknologi:** Laravel 10, MySQL 8.0+, Blade + Tailwind CSS + Alpine.js, Chart.js / ApexCharts, DomPDF, Maatwebsite Excel  

---

## 1. Strategi Penentuan Scope (1 Semester Skripsi)

Berdasarkan analisis menyeluruh pada [01-deskripsi-sistem.md](file:///d:/laragon/www/toko-umkm-app/docs/01-deskripsi-sistem.md), sistem e-commerce multi-toko memiliki potensi cakupan yang sangat luas. Agar proyek dapat diselesaikan tepat waktu dalam **1 semester** dengan kualitas kode yang matang, teruji, serta memiliki bobot akademis yang kuat untuk **skripsi**, ruang lingkup ditetapkan dengan tiga prinsip:

1. **Kompleksitas Bisnis Terukur:** Mempertahankan modul pengelolaan operasional yang memiliki logika bisnis nontrivial (multi-toko, varian produk, mutasi stok atomik, *split-order checkout*, *state machine* pesanan, *escrow/store wallet*, dan penyelesaian komplain) sehingga layak secara akademis.
2. **Kekuatan di Pelaporan & Analitik:** Memenuhi minimal **10 jenis laporan** (dalam dokumen ini ditetapkan **12 jenis laporan/output analitik**) lintas peran Penjual dan Admin dengan variasi format lengkap: **Dashboard KPI, Grafik Interaktif, Cetak/PDF, dan Excel/CSV**.
3. **Penyederhanaan Cerdas (*Smart Simplification*) pada Integrasi Eksternal:** Menghindari ketergantungan API pihak ketiga berbayar/rawan limit saat demo sidang, dengan tetap mempertahankan arsitektur yang realistis.

---

## 2. Pembagian Scope Aplikasi

### 2.1 Fitur & Modul yang Masuk Scope (*In-Scope*)

#### A. Modul Pengelolaan Pengguna, RBAC & Toko UMKM
- **Autentikasi & RBAC:** Registrasi, login, reset password (`laravel/breeze`), serta pembatasan akses 4 peran (`Guest`, `Buyer`, `Seller`, `Admin`) via Middleware & Laravel Policy.
- **Manajemen Alamat Pembeli:** Multi-alamat pengiriman dengan penentuan alamat utama.
- **Onboarding & Verifikasi Toko:** Pengajuan buka toko oleh pengguna (profil usaha, alamat asal, rekening bank, unggah dokumen identitas/NIB), tinjauan & persetujuan/penolakan oleh Admin Platform.
- **Manajemen Operasional Toko:** Pengaturan logo, banner, status toko (**Buka / Tutup Sementara**), serta halaman *Storefront* publik per toko.

#### B. Modul Pengelolaan Katalog, Varian & Inventaris (Kompleksitas Inti #1)
- **Kategori Global & Etalase Toko:** Admin mengelola kategori global; Seller dapat mengelompokkan produk ke etalase internal toko.
- **Produk & Varian:** CRUD produk dengan harga normal, harga promo, berat (gram), SKU, batas stok minimum (`min_stock`), multi-foto produk, serta dukungan varian (mis. ukuran/warna) dengan harga dan stok terpisah per varian.
- **Kartu Stok & Mutasi Otomatis (*Stock Ledger*):** Setiap pengurangan stok (checkout), pengembalian stok (pembatalan/expired), dan penyesuaian stok manual (*stock opname*) oleh penjual tercatat otomatis di tabel `stock_mutations` (`stock_before`, `stock_after`, referensi transaksi).
- **Peringatan Stok Menipis (*Low-Stock Alert*):** Notifikasi dan penandaan otomatis saat stok produk/varian $\le$ `min_stock`.

#### C. Modul Transaksi Multi-Toko, Keranjang & Checkout (Kompleksitas Inti #2)
- **Pencarian & Filter Katalog:** Pencarian kata kunci, filter kategori, rentang harga, kota toko, dan pengurutan (terbaru, terlaris, termurah, rating tertinggi).
- **Keranjang Belanja Terkelompok:** Item keranjang dikelompokkan per toko dengan validasi stok real-time.
- **Split-Order Checkout & Concurrency Control:** Satu proses checkout yang berisi barang dari beberapa toko otomatis dipecah menjadi record `orders` independen per toko (masing-masing dengan ongkir, voucher, dan nomor invoice sendiri) dalam satu `DB::transaction()` menggunakan `lockForUpdate()` agar tidak terjadi *overselling*.
- **Voucher / Diskon Toko:** Pemilik toko dapat membuat kode voucher (diskon nominal atau persentase dengan batas maksimal, minimal belanja, kuota, dan periode aktif).
- **Perhitungan Ongkos Kirim Berbasis Tarif Wilayah & Berat:** Admin mengelola master kurir & matriks tarif pengiriman per kota/provinsi (per kg, dibulatkan ke atas), sehingga perhitungan ongkir berjalan akurat secara lokal tanpa ketergantungan kuota API eksternal saat pengujian/sidang.

#### D. Modul Pembayaran, Order Fulfillment & Escrow (Kompleksitas Inti #3)
- **Dual-Mode Pembayaran:**
  1. **Payment Gateway (Midtrans Snap Sandbox):** Simulasi Virtual Account / QRIS / E-Wallet dengan webhook callback terverifikasi signature.
  2. **Transfer Bank Manual:** Unggah bukti transfer oleh pembeli + verifikasi oleh Admin/Sistem (sebagai *fallback* andal jika jaringan internet bermasalah saat demo).
- **Order State Machine & Otomatisasi:** Alur status lengkap (`pending_payment` -> `awaiting_verification` -> `paid` -> `processing` -> `shipped` + input nomor resi -> `completed` / `disputed` / `refunded` / `cancelled`). Dilengkapi *Laravel Scheduler* (Artisan Command) untuk *auto-cancel* pesanan kedaluwarsa (24 jam) dan *auto-complete* pesanan terkirim setelah $N$ hari.
- **Saldo Toko (*Escrow Wallet*) & Pencairan Dana (*Withdraw*):** Dana pesanan `completed` masuk ke saldo tersedia toko (dipotong biaya layanan platform jika diatur > 0%). Penjual dapat mengajukan penarikan dana ke rekening terdaftar, dan Admin memproses pencairan beserta bukti transfer.

#### E. Modul Ulasan & Resolusi Komplain Sederhana
- **Rating & Ulasan Terverifikasi:** Pembeli dapat memberi rating (1–5) dan ulasan pada produk dari pesanan berstatus `completed`; penjual dapat membalas ulasan.
- **Tiket Komplain Pesanan:** Pembeli dapat mengajukan komplain pada pesanan `shipped` sebelum dana diteruskan (disertai alasan & bukti foto), dengan Admin sebagai mediator keputusan akhir (lanjutkan selesai ke penjual atau *refund* saldo ke pembeli).

---

### 2.2 Fitur yang Disederhanakan / Ditunda (*Out-of-Scope* Skripsi)

Untuk menjaga fokus dan memastikan seluruh fitur inti + 12 laporan selesai dengan kualitas tinggi dalam 1 semester:

| Fitur dari `01-deskripsi-sistem.md` | Keputusan Scope | Alasan |
| :--- | :--- | :--- |
| **Wishlist (`FR-17`)** | **Ditunda (Opsional)** | Tidak kritis terhadap alur transaksi maupun pelaporan operasional; hanya ditambahkan jika waktu tersisa. |
| **API Ongkir Eksternal Real-time** | **Disederhanakan** | Diganti master tarif kurir internal berbasis kota/wilayah & berat agar stabil, deterministik, dan gratis saat pengujian. |
| **Chat Real-time (WebSocket/Pusher)** | **Out-of-Scope** | Mengurangi kompleksitas infrastruktur server tambahan; komunikasi komplain ditangani lewat form tiket terstruktur. |
| **Retur Parsial per Item** | **Out-of-Scope** | Komplain/refund berlaku di level satu `order` (bukan sebagian item dalam satu invoice) agar alur *escrow* dan mutasi stok tetap bersih. |
| **Multi-Gudang per Toko & POS Offline** | **Out-of-Scope** | Satu toko UMKM diasumsikan memiliki satu lokasi pengiriman utama. |

---

## 3. Cakupan Modul Pelaporan (12 Jenis Laporan & Format Output)

Untuk memenuhi kebutuhan pemantauan bisnis UMKM secara komprehensif, sistem menyediakan **12 jenis laporan dan dokumen cetak** (melampaui batas minimal 10 laporan) yang terbagi untuk **Pemilik Toko (Seller)** dan **Admin Platform**, dengan dukungan kombinasi format **Dashboard**, **Grafik**, **Cetak/PDF**, dan **Excel/CSV**.

| Kode | Nama Laporan | Aktor | Isi & Metrik Utama | Filter Tersedia | Format Output |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `RPT-01` | **Dashboard Kinerja Toko** | Seller | KPI ringkas (omzet bulan ini, pesanan baru, perlu dikirim, total produk terjual, rating toko), grafik tren omzet 7/30 hari, grafik proporsi status pesanan, daftar stok kritis. | Periode (7 hari / 30 hari / bulan ini) | **Dashboard + Grafik** (Line & Donut Chart) |
| `RPT-02` | **Laporan Penjualan & Pendapatan Periodik** | Seller | Rekap agregat per hari/bulan: jumlah order valid, *gross sales*, total potongan voucher, ongkir, biaya platform, dan *net revenue*. | Rentang tanggal, pengelompokan (harian/bulanan) | **Tabel Web, Grafik Batang/Garis, PDF, Excel** |
| `RPT-03` | **Laporan Rincian Transaksi Pesanan** | Seller | Detail transaksi per nomor invoice: tanggal, nama pembeli, item ringkas, metode bayar, kurir & resi, subtotal, diskon, total bayar, status akhir. | Rentang tanggal, status pesanan, metode bayar | **Tabel Web, PDF, Excel** |
| `RPT-04` | **Laporan Produk Terlaris & Performa Katalog** | Seller | Peringkat produk/varian berdasarkan qty terjual, total kontribusi omzet, persentase kontribusi, dan rata-rata rating produk. | Rentang tanggal, kategori/etalase, batas Top-N | **Dashboard Widget, Grafik Horizontal Bar, PDF, Excel** |
| `RPT-05` | **Laporan Inventaris, Valuasi Stok & Slow-Moving** | Seller | Posisi stok akhir tiap produk/varian, status stok (Aman/Menipis/Habis), nilai valuasi aset stok (`stok × harga`), serta daftar produk tidak terjual (*slow-moving*) dalam $N$ hari terakhir. | Kategori, status stok, threshold hari *slow-moving* | **Tabel Web, Grafik Status Stok, PDF, Excel** |
| `RPT-06` | **Laporan Mutasi / Kartu Stok (*Stock Ledger*)** | Seller | Catatan historis pergerakan stok: waktu, produk/varian, jenis mutasi (`in`, `out`, `adjustment`), stok awal, jumlah ubah, stok akhir, nomor referensi, dan keterangan. | Rentang tanggal, produk tertentu, jenis mutasi | **Tabel Web, PDF, Excel** |
| `RPT-07` | **Laporan Pelanggan & Loyalitas Pembeli** | Seller | Daftar pembeli yang pernah bertransaksi: jumlah pesanan (*repeat order*), total kuantitas dibeli, total nilai belanja, rata-rata nilai order (*AOV*), dan tanggal transaksi terakhir. | Rentang tanggal, urutkan (frekuensi / nilai belanja) | **Tabel Web, Grafik Top Customer / New vs Repeat, PDF, Excel** |
| `RPT-08` | **Laporan Efektivitas Voucher & Promosi** | Seller | Performa tiap kode voucher: kuota vs terpakai, tingkat konversi penggunaan, total diskon diberikan, dan total nilai transaksi yang menggunakan voucher tersebut. | Rentang tanggal, status voucher (aktif/selesai) | **Tabel Web, Grafik Perbandingan, PDF, Excel** |
| `RPT-09` | **Laporan Keuangan, Arus Saldo & Pencairan Dana** | Seller | Rekap dana masuk dari pesanan selesai, potongan biaya platform, saldo tertahan (*on-hold*) vs tersedia, dan riwayat pengajuan *withdraw* beserta status pencairannya. | Rentang tanggal, jenis arus (masuk/keluar), status withdraw | **Tabel Web, PDF, Excel** |
| `RPT-10` | **Dokumen Cetak Operasional: Invoice & Label Pengiriman** | Buyer & Seller | **Invoice Digital** resmi per pesanan untuk pembeli/pembukuan, serta **Label Pengiriman (*Shipping Slip*)** berisi alamat asal, alamat tujuan, kurir, daftar item, dan barcode/kode order untuk ditempel pada paket. | Per nomor pesanan (`order_number`) | **Cetak Langsung / PDF** (DomPDF) |
| `RPT-11` | **Dashboard & Laporan Pertumbuhan Platform (GMV)** | Admin | Total GMV platform, jumlah toko aktif vs menunggu verifikasi, pertumbuhan pengguna baru, grafik tren GMV bulanan, serta sebaran omzet per kategori global dan kota asal toko. | Periode bulan/tahun, kategori, kota | **Dashboard Admin, Grafik (Line, Bar, Pie), PDF, Excel** |
| `RPT-12` | **Laporan Rekonsiliasi Pembayaran, Komisi & Komplain** | Admin | Rekap pembayaran masuk (Gateway vs Transfer Manual), pendapatan biaya layanan platform, daftar pengajuan *withdraw* perlu diproses/selesai, serta rekap status penyelesaian sengketa komplain. | Rentang tanggal, metode pembayaran, status withdraw/komplain | **Tabel Web, Grafik Metode Bayar, PDF, Excel** |

### Ringkasan Format Laporan yang Tercakup
- **Dashboard & KPI Interaktif:** `RPT-01`, `RPT-04`, `RPT-11`
- **Grafik Visual (Chart.js / ApexCharts):** `RPT-01`, `RPT-02`, `RPT-04`, `RPT-05`, `RPT-07`, `RPT-08`, `RPT-11`, `RPT-12`
- **Cetak / Ekspor PDF (`barryvdh/laravel-dompdf`):** `RPT-02` s.d. `RPT-12` (termasuk dokumen operasional Invoice & Label Pengiriman)
- **Ekspor Excel / CSV (`maatwebsite/excel`):** `RPT-02` s.d. `RPT-09`, `RPT-11`, `RPT-12`

---

## 4. Rencana Kerja Realistis 1 Semester (16 Minggu)

Jadwal pelaksanaan dibagi menjadi 6 fase agar terukur dan selaras dengan penulisan naskah skripsi:

| Fase | Minggu | Target Deliverables & Aktivitas Utama |
| :--- | :--- | :--- |
| **Fase 1: Analisis & Perancangan** | Minggu 1–2 | Finalisasi kebutuhan (`01-deskripsi-sistem.md`), penetapan scope (`02-scope-aplikasi.md`), desain skema MySQL (ERD & normalisasi), perancangan wireframe UI, dan penulisan Bab 1–3 skripsi. |
| **Fase 2: Fondasi, Auth & Manajemen Toko** | Minggu 3–5 | Setup project Laravel 10 + MySQL + Breeze/Tailwind, migrasi database inti, RBAC (Middleware & Policy), manajemen alamat pembeli, pengajuan toko UMKM, verifikasi toko oleh Admin, pengaturan storefront, dan master kategori/kurir/ongkir. |
| **Fase 3: Katalog, Varian & Inventaris** | Minggu 6–7 | CRUD produk & varian, multi-upload gambar, etalase toko, sistem pencatatan `stock_mutations` (*stock opname* & otomatis), serta *Low-Stock Alert*. |
| **Fase 4: Belanja, Checkout & Pembayaran** | Minggu 8–10 | Halaman katalog publik (pencarian & filter), keranjang multi-toko, voucher toko, perhitungan ongkir per berat/kota, *split-order checkout* transaksional (`lockForUpdate`), integrasi Midtrans Sandbox + Transfer Manual, serta Invoice PDF. |
| **Fase 5: Fulfillment, Escrow, Komplain & 12 Laporan** | Minggu 11–13 | Manajemen status pesanan penjual + input resi + Cetak Label Pengiriman, Laravel Scheduler (*auto-cancel* & *auto-complete*), saldo toko & *withdraw*, ulasan & komplain, serta pembangunan `ReportService` untuk seluruh **12 laporan** (Dashboard, Chart.js, PDF, Excel). |
| **Fase 6: Pengujian, UAT & Finalisasi Skripsi** | Minggu 14–16 | Pengujian otomatis (Feature/Unit Test Laravel untuk checkout, stok, pembayaran, dan kalkulasi laporan), pengujian *Black-Box*, UAT dengan responden UMKM/pembeli, perbaikan bug, dan penyelesaian Bab 4–5 skripsi. |

---

## 5. Kriteria Keberhasilan Scope (Definition of Done)

Proyek skripsi TokoKita dinyatakan memenuhi scope apabila seluruh poin berikut terpenuhi dan terverifikasi:
1. Seluruh alur transaksi *end-to-end* (registrasi toko $\rightarrow$ verifikasi admin $\rightarrow$ tambah produk bervarian $\rightarrow$ checkout multi-toko $\rightarrow$ pembayaran $\rightarrow$ kirim & resi $\rightarrow$ selesai $\rightarrow$ saldo masuk & *withdraw*) berjalan tanpa error dan tanpa ketidakkonsistenan stok.
2. Mekanisme integritas data berjalan baik (*snapshot* harga pada `order_items`, validasi stok atomik saat checkout bersamaan, otorisasi lintas toko via Policy).
3. Seluruh **12 jenis laporan** menghasilkan angka yang konsisten dengan data transaksi valid di MySQL, grafik tampil responsif, file PDF rapi saat dicetak, dan file Excel dapat dibuka serta diolah dengan benar.
4. Tersedia *Database Seeder* realistis (data toko UMKM, produk, transaksi multi-bulan) sehingga dashboard grafik dan seluruh laporan dapat langsung didemokan secara meyakinkan saat sidang skripsi.
