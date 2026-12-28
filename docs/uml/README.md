# Dokumentasi Diagram UML TokoKita

Direktori ini berisi seluruh pemodelan perilaku (*behavioral modeling*) sistem **TokoKita** dalam format **PlantUML** (`.puml`) yang diturunkan dari [01-deskripsi-sistem.md](file:///d:/laragon/www/toko-umkm-app/docs/01-deskripsi-sistem.md) dan [02-scope-aplikasi.md](file:///d:/laragon/www/toko-umkm-app/docs/02-scope-aplikasi.md).

---

## Cara Membuka & Merender Diagram
1. **VS Code:** Pasang ekstensi **PlantUML** (`jebbs.plantuml`), buka file `.puml`, lalu tekan `Alt + D` untuk melihat preview diagram.
2. **PlantUML CLI / JAR:** Jalankan `plantuml docs/uml/*.puml` untuk menghasilkan gambar PNG/SVG ke dalam folder target.
3. **PlantUML Web Server:** Salin isi file `.puml` ke editor daring PlantUML resmi.

---

## 1. Use Case Diagram Utama
| File | Deskripsi |
| :--- | :--- |
| [use-case.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/use-case.puml) | Diagram Use Case keseluruhan sistem TokoKita mencakup 4 aktor utama (`Pengunjung`, `Pembeli`, `Pemilik Toko`, `Admin Platform`), 2 aktor sistem (`Payment Gateway`, `Laravel Scheduler`), 9 paket sub-sistem, dan **58 Use Case (`UC-01` s.d. `UC-58`)** lengkap dengan relasi `<<include>>` dan `<<extend>>`. |

---

## 2. Daftar Activity Diagram (58 Use Case)

Seluruh Activity Diagram menggunakan *swimlane* untuk memisahkan tanggung jawab antara Aktor, `Sistem (Laravel)` / Service Layer, `Database (MySQL)`, dan sistem eksternal, lengkap dengan *decision node*, kontrol transaksi/konkurensi, serta titik awal (`start`) dan akhir (`stop`).

### Paket 1: Autentikasi & Manajemen Akun
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-01` | Registrasi Akun | [activity-uc01-registrasi-akun.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc01-registrasi-akun.puml) | Validasi form pendaftaran, cek keunikan email di MySQL, hashing password, penetapan role default `buyer`, dan pengiriman email verifikasi. |
| `UC-02` | Login & Logout | [activity-uc02-login-logout.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc02-login-logout.puml) | Autentikasi dengan *rate limiter*, pengecekan status aktif akun, pembuatan sesi & pengalihan sesuai peran (`admin`/`seller`/`buyer`), serta invalidasi sesi saat logout. |
| `UC-03` | Reset Kata Sandi | [activity-uc03-reset-kata-sandi.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc03-reset-kata-sandi.puml) | Pengiriman token reset berbatas waktu ke email terdaftar, validasi token, dan pembaruan hash password baru. |
| `UC-04` | Kelola Profil & Password | [activity-uc04-kelola-profil-password.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc04-kelola-profil-password.puml) | Pembaruan data profil/foto avatar (validasi MIME & hapus file lama) serta penggantian kata sandi dengan verifikasi password saat ini. |
| `UC-05` | Kelola Alamat Pengiriman | [activity-uc05-kelola-alamat-pengiriman.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc05-kelola-alamat-pengiriman.puml) | CRUD alamat pengiriman pembeli, otorisasi Policy, serta pengelolaan status alamat utama (`is_default`) secara transaksional. |

### Paket 2: Eksplorasi Katalog & Storefront
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-06` | Lihat Beranda & Katalog | [activity-uc06-lihat-beranda-katalog.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc06-lihat-beranda-katalog.puml) | Memuat kategori (dengan cache), produk aktif dari toko yang buka, serta *pagination* katalog dengan *eager loading*. |
| `UC-07` | Cari & Filter Produk | [activity-uc07-cari-filter-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc07-cari-filter-produk.puml) | Sanitasi parameter pencarian, query dinamis berdasarkan kata kunci, kategori, rentang harga, kota asal toko, dan pengurutan hasil. |
| `UC-08` | Lihat Detail Produk & Ulasan | [activity-uc08-lihat-detail-produk-ulasan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc08-lihat-detail-produk-ulasan.puml) | Menampilkan galeri foto, pemilihan varian dinamis (harga & stok per varian), profil singkat toko, dan daftar ulasan pembeli. |
| `UC-09` | Lihat Storefront Toko | [activity-uc09-lihat-storefront-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc09-lihat-storefront-toko.puml) | Menampilkan halaman toko publik per *slug*, status buka/tutup toko, voucher aktif, etalase internal, dan katalog produk toko tersebut. |

### Paket 3: Keranjang, Checkout & Pembayaran
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-10` | Kelola Keranjang Multi-Toko | [activity-uc10-kelola-keranjang-multi-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc10-kelola-keranjang-multi-toko.puml) | Penambahan item ke keranjang (termasuk pencegahan beli produk toko sendiri), validasi stok, dan pengelompokan keranjang per toko. |
| `UC-11` | Checkout Multi-Toko (Split Order) | [activity-uc11-checkout-multi-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc11-checkout-multi-toko.puml) | Pemecahan transaksi menjadi `orders` terpisah per toko dalam satu `DB::transaction()`, meliputi hitung ongkir, voucher, *snapshot* data, dan pembuatan *payment group*. |
| `UC-12` | Hitung Ongkir Wilayah & Berat | [activity-uc12-hitung-ongkir-wilayah-berat.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc12-hitung-ongkir-wilayah-berat.puml) | Kalkulasi total berat (gram ke kg dibulatkan ke atas) dan pencarian tarif matriks wilayah `shipping_rates` berdasarkan kota asal-tujuan serta layanan kurir. |
| `UC-13` | Klaim / Pakai Voucher Toko | [activity-uc13-klaim-pakai-voucher-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc13-klaim-pakai-voucher-toko.puml) | Validasi kode voucher milik toko, masa berlaku, kuota, minimal belanja, perhitungan diskon nominal/persentase, serta inkremen kuota atomik. |
| `UC-14` | Kunci & Kurangi Stok Atomik | [activity-uc14-kunci-kurangi-stok-atomik.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc14-kunci-kurangi-stok-atomik.puml) | Penguncian baris stok MySQL menggunakan `SELECT ... FOR UPDATE` untuk mencegah *overselling*, pengurangan stok, dan pencatatan mutasi stok keluar. |
| `UC-15` | Pilih & Lakukan Pembayaran | [activity-uc15-pilih-lakukan-pembayaran.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc15-pilih-lakukan-pembayaran.puml) | Pengecekan batas waktu bayar pesanan `pending_payment` dan percabangan pemilihan metode Payment Gateway atau Transfer Manual. |
| `UC-16` | Bayar via Payment Gateway | [activity-uc16-bayar-payment-gateway.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc16-bayar-payment-gateway.puml) | Permintaan Snap Token Midtrans Sandbox, proses pembayaran pembeli, verifikasi *SHA-512 signature* webhook, dan pembaruan status lunas/kedaluwarsa otomatis. |
| `UC-17` | Unggah Bukti Transfer Manual | [activity-uc17-unggah-bukti-transfer-manual.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc17-unggah-bukti-transfer-manual.puml) | Validasi file bukti bayar, penyimpanan ke storage, perubahan status pesanan menjadi `awaiting_verification`, dan notifikasi ke Admin. |
| `UC-18` | Cetak / Unduh Invoice (PDF) `[RPT-10]` | [activity-uc18-cetak-unduh-invoice-pdf.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc18-cetak-unduh-invoice-pdf.puml) | Otorisasi kepemilikan, pengambilan *snapshot* item pesanan, penandaan status lunas/belum lunas, dan render PDF via DomPDF. |

### Paket 4: Pelacakan, Ulasan & Komplain Pembeli
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-19` | Lacak Status & Resi Pesanan | [activity-uc19-lacak-status-resi-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc19-lacak-status-resi-pesanan.puml) | Menampilkan riwayat pesanan pembeli, linimasa perubahan status berbasis timestamp, serta informasi kurir dan nomor resi pengiriman. |
| `UC-20` | Batalkan Pesanan Belum Bayar | [activity-uc20-batalkan-pesanan-belum-bayar.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc20-batalkan-pesanan-belum-bayar.puml) | Pembatalan transaksi `pending_payment` secara aman dengan row locking, pengembalian kuota voucher, dan pengembalian stok otomatis (`UC-58`). |
| `UC-21` | Konfirmasi Pesanan Diterima | [activity-uc21-konfirmasi-pesanan-diterima.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc21-konfirmasi-pesanan-diterima.puml) | Penyelesaian pesanan oleh pembeli (`completed`), penghitungan dana bersih, pemindahan dana escrow ke saldo toko (`stores.balance`), dan update `sold_count`. |
| `UC-22` | Beri Rating & Ulasan Produk | [activity-uc22-beri-rating-ulasan-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc22-beri-rating-ulasan-produk.puml) | Validasi ulasan hanya untuk pesanan `completed` dan belum pernah diulas, penyimpanan rating/foto, serta kalkulasi ulang `rating_avg` produk. |
| `UC-23` | Ajukan Komplain / Retur | [activity-uc23-ajukan-komplain-retur.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc23-ajukan-komplain-retur.puml) | Pengajuan tiket komplain dengan bukti foto/video pada pesanan `shipped`, pengubahan status order menjadi `disputed` untuk menahan escrow, dan notifikasi paralel ke Penjual & Admin. |

### Paket 5: Manajemen Toko, Produk & Inventaris
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-24` | Ajukan Pembukaan Toko UMKM | [activity-uc24-ajukan-pembukaan-toko-umkm.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc24-ajukan-pembukaan-toko-umkm.puml) | Pengecekan riwayat pengajuan, pengisian profil usaha & rekening, unggah dokumen verifikasi privat, dan penetapan status `pending`. |
| `UC-25` | Kelola Profil & Status Toko | [activity-uc25-kelola-profil-status-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc25-kelola-profil-status-toko.puml) | Pembaruan logo, banner, alamat, rekening bank, serta pengaturan cepat status operasional toko (**Buka / Tutup Sementara**). |
| `UC-26` | Kelola Etalase Toko | [activity-uc26-kelola-etalase-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc26-kelola-etalase-toko.puml) | CRUD etalase internal toko (`store_categories`) dengan proteksi Policy dan pemutusan relasi aman saat etalase dihapus. |
| `UC-27` | Kelola Produk, Foto & Varian | [activity-uc27-kelola-produk-foto-varian.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc27-kelola-produk-foto-varian.puml) | CRUD produk lengkap dengan multi-foto, varian harga/stok, sinkronisasi stok varian, pencatatan mutasi stok awal, serta *Soft Delete* untuk arsip aman. |
| `UC-28` | Kelola Stok & Stock Opname | [activity-uc28-kelola-stok-stock-opname.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc28-kelola-stok-stock-opname.puml) | Penyesuaian stok masuk (`in`) atau koreksi fisik (*stock opname* `adjustment`) dengan `FOR UPDATE`, pencatatan kartu stok, dan pengecekan *low-stock*. |
| `UC-29` | Catat Mutasi Kartu Stok | [activity-uc29-catat-mutasi-kartu-stok.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc29-catat-mutasi-kartu-stok.puml) | Layanan internal `StockService` yang menyimpan log *immutable* `stock_mutations` dan mengevaluasi ambang `min_stock`. |
| `UC-30` | Notifikasi Stok Menipis | [activity-uc30-notifikasi-stok-menipis.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc30-notifikasi-stok-menipis.puml) | Evaluasi kondisi stok menipis vs habis (`stock == 0`), pencegahan duplikasi alert harian, dan pengiriman notifikasi ke Pemilik Toko. |
| `UC-31` | Kelola Voucher & Promo Toko | [activity-uc31-kelola-voucher-promo-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc31-kelola-voucher-promo-toko.puml) | Pembuatan, pembaruan, validasi batas periode/kuota, serta pengaktifan atau penonaktifan kode voucher milik toko. |

### Paket 6: Pemrosesan Pesanan, Ulasan & Escrow Toko
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-32` | Konfirmasi & Kemas Pesanan | [activity-uc32-konfirmasi-kemas-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc32-konfirmasi-kemas-pesanan.puml) | Penjual menerima pesanan `paid` menjadi `processing` (siap dikemas), atau menolak pesanan dengan pengembalian dana dan pemulihan stok otomatis. |
| `UC-33` | Cetak Label Pengiriman (PDF) `[RPT-10]` | [activity-uc33-cetak-label-pengiriman-pdf.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc33-cetak-label-pengiriman-pdf.puml) | Pembuatan *Shipping Slip* PDF (DomPDF) berisi data pengirim, tujuan, kurir, dan daftar barang untuk ditempel pada paket pengiriman. |
| `UC-34` | Input Nomor Resi & Kirim | [activity-uc34-input-nomor-resi-kirim.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc34-input-nomor-resi-kirim.puml) | Validasi nomor resi ekspedisi, pembaruan status menjadi `shipped`, dan pengiriman notifikasi resi ke Pembeli. |
| `UC-35` | Balas Ulasan Pembeli | [activity-uc35-balas-ulasan-pembeli.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc35-balas-ulasan-pembeli.puml) | Verifikasi kepemilikan produk pada ulasan dan penyimpanan balasan resmi penjual disertai notifikasi ke Pembeli. |
| `UC-36` | Tanggapi Komplain Pesanan | [activity-uc36-tanggapi-komplain-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc36-tanggapi-komplain-pesanan.puml) | Penjual meninjau bukti komplain, mengunggah tanggapan & bukti packing, dan meneruskan tiket ke tahap mediasi Admin (`under_review`). |
| `UC-37` | Pantau Saldo Escrow & Ajukan Withdraw | [activity-uc37-pantau-saldo-escrow-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc37-pantau-saldo-escrow-withdraw.puml) | Menampilkan saldo tersedia vs dana tertahan serta alur pengajuan pencairan dana dengan reservasi saldo atomik (`FOR UPDATE`). |

### Paket 7: Pelaporan & Analitik Penjual (Seller)
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-38` | Dashboard Kinerja & Grafik `[RPT-01]` | [activity-uc38-dashboard-kinerja-grafik-seller.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc38-dashboard-kinerja-grafik-seller.puml) | Agregasi paralel KPI omzet, pesanan baru, rating, grafik tren penjualan & status pesanan, serta widget stok kritis. |
| `UC-39` | Laporan Penjualan Periodik `[RPT-02]` | [activity-uc39-laporan-penjualan-periodik.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc39-laporan-penjualan-periodik.puml) | Rekap agregat harian/bulanan untuk *gross sales*, diskon voucher, ongkir, biaya platform, dan *net revenue* dari transaksi valid. |
| `UC-40` | Laporan Rincian Transaksi `[RPT-03]` | [activity-uc40-laporan-rincian-transaksi.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc40-laporan-rincian-transaksi.puml) | Daftar detail transaksi per nomor invoice dengan filter tanggal, status pesanan, dan metode pembayaran. |
| `UC-41` | Laporan Produk Terlaris `[RPT-04]` | [activity-uc41-laporan-produk-terlaris.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc41-laporan-produk-terlaris.puml) | Pemeringkatan produk/varian berdasarkan kuantitas terjual, persentase kontribusi omzet, rata-rata rating, dan grafik Top-N. |
| `UC-42` | Laporan Inventaris, Valuasi & Slow-Moving `[RPT-05]` | [activity-uc42-laporan-inventaris-valuasi-slow-moving.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc42-laporan-inventaris-valuasi-slow-moving.puml) | Klasifikasi status stok (Aman/Menipis/Habis), penghitungan nilai aset stok (*inventory valuation*), dan identifikasi produk *slow-moving*. |
| `UC-43` | Laporan Mutasi / Kartu Stok `[RPT-06]` | [activity-uc43-laporan-mutasi-kartu-stok.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc43-laporan-mutasi-kartu-stok.puml) | Penelusuran kronologis riwayat stok masuk, keluar, dan *stock opname* beserta stok awal-akhir dan referensinya. |
| `UC-44` | Laporan Pelanggan & Loyalitas `[RPT-07]` | [activity-uc44-laporan-pelanggan-loyalitas.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc44-laporan-pelanggan-loyalitas.puml) | Analisis pembeli baru vs *repeat buyer*, frekuensi order, total belanja, dan *Average Order Value (AOV)*. |
| `UC-45` | Laporan Efektivitas Voucher `[RPT-08]` | [activity-uc45-laporan-efektivitas-voucher.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc45-laporan-efektivitas-voucher.puml) | Evaluasi tingkat utilisasi kuota voucher, total potongan diskon, omzet yang dihasilkan, dan rasio efisiensi promosi. |
| `UC-46` | Laporan Keuangan & Withdraw `[RPT-09]` | [activity-uc46-laporan-keuangan-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc46-laporan-keuangan-withdraw.puml) | Buku besar keuangan toko yang membandingkan dana masuk, potongan biaya platform, saldo tertahan vs tersedia, dan riwayat *withdraw*. |
| `UC-47` | Ekspor Laporan (PDF / Excel) | [activity-uc47-ekspor-laporan-pdf-excel.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc47-ekspor-laporan-pdf-excel.puml) | Mekanisme terpusat untuk merender seluruh hasil filter laporan ke PDF (DomPDF) atau Spreadsheet Excel/CSV (Maatwebsite Excel). |

### Paket 8: Administrasi & Pelaporan Platform (Admin)
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-48` | Verifikasi Pengajuan Toko UMKM | [activity-uc48-verifikasi-pengajuan-toko-umkm.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc48-verifikasi-pengajuan-toko-umkm.puml) | Peninjauan dokumen UMKM oleh Admin, persetujuan aktivasi toko & perubahan role user menjadi `seller`, atau penolakan dengan alasan. |
| `UC-49` | Kelola Kategori, Kurir & Ongkir | [activity-uc49-kelola-kategori-kurir-ongkir.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc49-kelola-kategori-kurir-ongkir.puml) | Pengelolaan master kategori global (termasuk invalidasi cache) serta pengelolaan layanan kurir dan matriks tarif ongkir antar kota. |
| `UC-50` | Verifikasi Pembayaran Manual | [activity-uc50-verifikasi-pembayaran-manual.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc50-verifikasi-pembayaran-manual.puml) | Pemeriksaan bukti transfer manual oleh Admin untuk mengonfirmasi pembayaran menjadi `paid` atau menolak dan meminta unggah ulang. |
| `UC-51` | Moderasi Pengguna, Toko & Produk | [activity-uc51-moderasi-pengguna-toko-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc51-moderasi-pengguna-toko-produk.puml) | Penangguhan (*suspend*) maupun pemulihan akun pengguna, toko, atau produk yang melanggar aturan beserta pencatatan *audit log*. |
| `UC-52` | Mediasi & Putuskan Sengketa Komplain | [activity-uc52-mediasi-putuskan-sengketa-komplain.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc52-mediasi-putuskan-sengketa-komplain.puml) | Penyelesaian sengketa antara Pembeli dan Penjual dengan keputusan akhir *refund* ke Pembeli atau penerusan saldo ke toko. |
| `UC-53` | Proses Pencairan Dana (Withdraw) | [activity-uc53-proses-pencairan-dana-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc53-proses-pencairan-dana-withdraw.puml) | Pemrosesan transfer pencairan saldo UMKM beserta unggah bukti transfer Admin, atau penolakan dengan pengembalian saldo ke `stores.balance`. |
| `UC-54` | Dashboard & Laporan GMV `[RPT-11]` | [activity-uc54-dashboard-laporan-pertumbuhan-gmv.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc54-dashboard-laporan-pertumbuhan-gmv.puml) | Pemantauan GMV platform, komisi platform, pertumbuhan toko UMKM, grafik tren bulanan, dan distribusi omzet per kategori serta kota. |
| `UC-55` | Laporan Rekonsiliasi, Komisi & Komplain `[RPT-12]` | [activity-uc55-laporan-rekonsiliasi-komisi-komplain.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc55-laporan-rekonsiliasi-komisi-komplain.puml) | Rekonsiliasi kanal pembayaran (Gateway vs Manual), perbandingan komisi vs total pencairan *withdraw*, dan rekap status penyelesaian komplain. |

### Paket 9: Otomatisasi Latar Belakang (Laravel Scheduler)
| Kode | Nama Use Case | File Diagram | Penjelasan Alur Aktivitas |
| :--- | :--- | :--- | :--- |
| `UC-56` | Auto-Cancel Pesanan Kedaluwarsa | [activity-uc56-auto-cancel-pesanan-kedaluwarsa.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc56-auto-cancel-pesanan-kedaluwarsa.puml) | Eksekusi terjadwal untuk membatalkan pesanan `pending_payment` > 24 jam, mengembalikan kuota voucher, dan memicu pengembalian stok. |
| `UC-57` | Auto-Complete Pesanan Terkirim | [activity-uc57-auto-complete-pesanan-terkirim.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc57-auto-complete-pesanan-terkirim.puml) | Eksekusi terjadwal untuk menyelesaikan otomatis pesanan `shipped` setelah $H+N$ hari tanpa komplain dan meneruskan saldo ke penjual. |
| `UC-58` | Kembalikan Stok Otomatis | [activity-uc58-kembalikan-stok-otomatis.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/activity-uc58-kembalikan-stok-otomatis.puml) | Layanan internal pemulihan stok (`FOR UPDATE`) untuk seluruh item pesanan yang dibatalkan/kedaluwarsa beserta pencatatan mutasi stok masuk (`in`). |


---

## 3. Daftar Sequence Diagram (58 Use Case)

Seluruh Sequence Diagram diturunkan langsung dari 58 Activity Diagram di atas dengan memetakan *swimlane* menjadi *lifeline* teknis arsitektur MVC Laravel (`Actor`, `FormRequest`, `Policy`, `Controller`, `Service`, `Model`, `Database (MySQL)`, `Payment Gateway (Midtrans)`, dan `Laravel Scheduler`). Setiap percabangan keputusan dipetakan menjadi blok `alt`/`else`, kondisi opsional menjadi `opt`, proses berulang menjadi `loop`, dan eksekusi paralel menjadi `par`.

### Paket 1: Autentikasi & Manajemen Akun
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-01` | Registrasi Akun | [sequence-uc01-registrasi-akun.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc01-registrasi-akun.puml) | Interaksi `AuthController`, `RegisterRequest`, `AuthService`, dan model `User` untuk validasi, cek duplikasi email, hash password, serta login sesi awal. |
| `UC-02` | Login & Logout | [sequence-uc02-login-logout.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc02-login-logout.puml) | Alur `AuthController` dan `AuthService` menangani rate limiter, verifikasi kredensial/status aktif, pengalihan berbasis role, dan invalidasi sesi logout. |
| `UC-03` | Reset Kata Sandi | [sequence-uc03-reset-kata-sandi.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc03-reset-kata-sandi.puml) | Pengelolaan token reset pada `PasswordResetToken`, pengiriman email via `NotificationService`, validasi token, dan pembaruan password `User`. |
| `UC-04` | Kelola Profil & Password | [sequence-uc04-kelola-profil-password.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc04-kelola-profil-password.puml) | Pembaruan profil/avatar (`ProfileUpdateRequest`) dan penggantian kata sandi dengan verifikasi `Hash::check` (`PasswordUpdateRequest`) pada `ProfileController`. |
| `UC-05` | Kelola Alamat Pengiriman | [sequence-uc05-kelola-alamat-pengiriman.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc05-kelola-alamat-pengiriman.puml) | Operasi CRUD alamat `UserAddress` oleh `AddressController` dengan otorisasi `AddressPolicy` serta transaksi atomik pengaturan alamat utama. |

### Paket 2: Eksplorasi Katalog & Storefront
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-06` | Lihat Beranda & Katalog | [sequence-uc06-lihat-beranda-katalog.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc06-lihat-beranda-katalog.puml) | `CatalogController` memanfaatkan `Cache` untuk `Category` aktif dan memuat katalog `Product` terpaginasi dari toko aktif. |
| `UC-07` | Cari & Filter Produk | [sequence-uc07-cari-filter-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc07-cari-filter-produk.puml) | Sanitasi parameter pada `CatalogFilterRequest` dan pembangunan query filter dinamis serta pengurutan pada model `Product`. |
| `UC-08` | Lihat Detail Produk & Ulasan | [sequence-uc08-lihat-detail-produk-ulasan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc08-lihat-detail-produk-ulasan.puml) | Pengambilan detail `Product` beserta relasi varian/gambar, agregasi distribusi rating `Review`, dan pembaruan UI varian dinamis. |
| `UC-09` | Lihat Storefront Toko | [sequence-uc09-lihat-storefront-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc09-lihat-storefront-toko.puml) | `StorefrontController` memuat profil `Store`, etalase `StoreCategory`, katalog `Product`, dan `Voucher` aktif milik toko. |

### Paket 3: Keranjang, Checkout & Pembayaran
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-10` | Kelola Keranjang Multi-Toko | [sequence-uc10-kelola-keranjang-multi-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc10-kelola-keranjang-multi-toko.puml) | `CartController` memvalidasi kepemilikan toko & stok, mengelola `Cart`/`CartItem`, serta mengelompokkan item per toko. |
| `UC-11` | Checkout Multi-Toko (Split Order) | [sequence-uc11-checkout-multi-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc11-checkout-multi-toko.puml) | `CheckoutController` dan `CheckoutService` mengorkestrasi loop pemecahan `Order` per toko dalam `DB::transaction()` beserta penguncian stok, ongkir, voucher, dan *payment group*. |
| `UC-12` | Hitung Ongkir Wilayah & Berat | [sequence-uc12-hitung-ongkir-wilayah-berat.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc12-hitung-ongkir-wilayah-berat.puml) | `ShippingService` memvalidasi `CourierService` aktif, mengonversi berat gram ke kg (pembulatan ke atas), dan mencari tarif pada `ShippingRate`. |
| `UC-13` | Klaim / Pakai Voucher Toko | [sequence-uc13-klaim-pakai-voucher-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc13-klaim-pakai-voucher-toko.puml) | `VoucherService` memvalidasi keaktifan, periode, kuota, minimal belanja `Voucher`, menghitung potongan, serta inkremen kuota atomik. |
| `UC-14` | Kunci & Kurangi Stok Atomik | [sequence-uc14-kunci-kurangi-stok-atomik.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc14-kunci-kurangi-stok-atomik.puml) | `StockService` melakukan `lockForUpdate()` pada `Product`/`ProductVariant` dalam loop item, mengurangi stok, dan mencatat mutasi keluar. |
| `UC-15` | Pilih & Lakukan Pembayaran | [sequence-uc15-pilih-lakukan-pembayaran.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc15-pilih-lakukan-pembayaran.puml) | `PaymentController` dan `PaymentService` mengecek masa berlaku tagihan `Order`/`Payment` sebelum mengarahkan ke Payment Gateway atau Transfer Manual. |
| `UC-16` | Bayar via Payment Gateway | [sequence-uc16-bayar-payment-gateway.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc16-bayar-payment-gateway.puml) | Integrasi Snap Token ke `Payment Gateway (Midtrans)`, verifikasi signature SHA-512 pada webhook, serta pembaruan status lunas atau batal + pemulihan stok. |
| `UC-17` | Unggah Bukti Transfer Manual | [sequence-uc17-unggah-bukti-transfer-manual.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc17-unggah-bukti-transfer-manual.puml) | Validasi unggahan `ManualPaymentRequest`, penyimpanan file bukti ke storage privat, pembaruan status `awaiting_verification`, dan notifikasi Admin. |
| `UC-18` | Cetak / Unduh Invoice (PDF) `[RPT-10]` | [sequence-uc18-cetak-unduh-invoice-pdf.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc18-cetak-unduh-invoice-pdf.puml) | `BuyerOrderController` memverifikasi `OrderPolicy`, memuat snapshot item pesanan, menandai status LUNAS/BELUM LUNAS, dan merender PDF via `PdfService`. |

### Paket 4: Pelacakan, Ulasan & Komplain Pembeli
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-19` | Lacak Status & Resi Pesanan | [sequence-uc19-lacak-status-resi-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc19-lacak-status-resi-pesanan.puml) | `BuyerOrderController` memfilter daftar `Order`, memverifikasi `OrderPolicy`, dan membangun linimasa status beserta nomor resi. |
| `UC-20` | Batalkan Pesanan Belum Bayar | [sequence-uc20-batalkan-pesanan-belum-bayar.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc20-batalkan-pesanan-belum-bayar.puml) | `OrderService` mengunci `Order` (`FOR UPDATE`), mengubah status menjadi `cancelled`, mengembalikan kuota `Voucher`, dan memanggil `StockService`. |
| `UC-21` | Konfirmasi Pesanan Diterima | [sequence-uc21-konfirmasi-pesanan-diterima.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc21-konfirmasi-pesanan-diterima.puml) | `OrderService` menyelesaikan pesanan (`completed`), `EscrowService` mencairkan dana bersih ke saldo `Store` sambil mencatat `StoreBalanceLog`, dan memperbarui `sold_count` `Product`. |
| `UC-22` | Beri Rating & Ulasan Produk | [sequence-uc22-beri-rating-ulasan-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc22-beri-rating-ulasan-produk.puml) | `ReviewController` mengecek duplikasi ulasan item selesai, memvalidasi `ReviewRequest`, menyimpan `Review`, dan menghitung ulang `rating_avg`. |
| `UC-23` | Ajukan Komplain / Retur | [sequence-uc23-ajukan-komplain-retur.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc23-ajukan-komplain-retur.puml) | `ComplaintController` membuat tiket `Complaint`, mengubah status `Order` menjadi `disputed`, dan mengirim notifikasi paralel ke Penjual & Admin. |

### Paket 5: Manajemen Toko, Produk & Inventaris
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-24` | Ajukan Pembukaan Toko UMKM | [sequence-uc24-ajukan-pembukaan-toko-umkm.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc24-ajukan-pembukaan-toko-umkm.puml) | `StoreApplicationController` memeriksa riwayat pengajuan, memvalidasi `StoreApplicationRequest`, menyimpan dokumen verifikasi, dan membuat `Store` berstatus `pending`. |
| `UC-25` | Kelola Profil & Status Toko | [sequence-uc25-kelola-profil-status-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc25-kelola-profil-status-toko.puml) | `SellerStoreController` memperbarui data profil/logo/banner `Store` serta melakukan toggle status operasional buka/tutup sementara (`is_open`). |
| `UC-26` | Kelola Etalase Toko | [sequence-uc26-kelola-etalase-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc26-kelola-etalase-toko.puml) | `SellerCategoryController` mengelola CRUD `StoreCategory` dengan `StoreCategoryPolicy` dan melepaskan relasi pada `Product` saat dihapus. |
| `UC-27` | Kelola Produk, Foto & Varian | [sequence-uc27-kelola-produk-foto-varian.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc27-kelola-produk-foto-varian.puml) | `SellerProductController` mengelola `Product`, `ProductImage`, `ProductVariant`, mutasi stok awal via `StockService`, serta arsip/Soft Delete. |
| `UC-28` | Kelola Stok & Stock Opname | [sequence-uc28-kelola-stok-stock-opname.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc28-kelola-stok-stock-opname.puml) | `SellerStockController` dan `StockService` melakukan penyesuaian stok/opname dengan `FOR UPDATE`, mencatat mutasi, dan mengevaluasi batas minimum stok. |
| `UC-29` | Catat Mutasi Kartu Stok | [sequence-uc29-catat-mutasi-kartu-stok.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc29-catat-mutasi-kartu-stok.puml) | `StockService` memvalidasi selisih stok, menyimpan log `StockMutation`, dan memicu evaluasi peringatan stok menipis. |
| `UC-30` | Notifikasi Stok Menipis | [sequence-uc30-notifikasi-stok-menipis.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc30-notifikasi-stok-menipis.puml) | `StockService` mengklasifikasikan stok menipis/habis, memeriksa duplikasi alert harian di `Notification`, lalu mengirim alert via `NotificationService`. |
| `UC-31` | Kelola Voucher & Promo Toko | [sequence-uc31-kelola-voucher-promo-toko.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc31-kelola-voucher-promo-toko.puml) | `SellerVoucherController` mengelola CRUD dan toggle status aktif `Voucher` dengan validasi `VoucherRequest` dan `VoucherPolicy`. |

### Paket 6: Pemrosesan Pesanan, Ulasan & Escrow Toko
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-32` | Konfirmasi & Kemas Pesanan | [sequence-uc32-konfirmasi-kemas-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc32-konfirmasi-kemas-pesanan.puml) | `SellerOrderController` dan `OrderService` memproses pesanan `paid` ke `processing` atau menolak pesanan beserta refund & pemulihan stok via `StockService`. |
| `UC-33` | Cetak Label Pengiriman (PDF) `[RPT-10]` | [sequence-uc33-cetak-label-pengiriman-pdf.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc33-cetak-label-pengiriman-pdf.puml) | `SellerOrderController` memverifikasi `OrderPolicy`, menyiapkan data *Shipping Slip*, dan merender PDF siap cetak melalui `PdfService`. |
| `UC-34` | Input Nomor Resi & Kirim | [sequence-uc34-input-nomor-resi-kirim.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc34-input-nomor-resi-kirim.puml) | `SellerOrderController` memvalidasi `ShipOrderRequest`, memperbarui nomor resi & status `shipped` melalui `OrderService`, lalu memberi notifikasi Pembeli. |
| `UC-35` | Balas Ulasan Pembeli | [sequence-uc35-balas-ulasan-pembeli.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc35-balas-ulasan-pembeli.puml) | `ReviewController` memverifikasi `ReviewPolicy`, memvalidasi `ReplyReviewRequest`, menyimpan balasan pada `Review`, dan mengirim notifikasi. |
| `UC-36` | Tanggapi Komplain Pesanan | [sequence-uc36-tanggapi-komplain-pesanan.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc36-tanggapi-komplain-pesanan.puml) | `ComplaintController` menyimpan tanggapan & bukti penjual ke `Complaint`, mengubah status ke `under_review`, dan mengirim notifikasi paralel ke Pembeli & Admin. |
| `UC-37` | Pantau Saldo Escrow & Ajukan Withdraw | [sequence-uc37-pantau-saldo-escrow-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc37-pantau-saldo-escrow-withdraw.puml) | `SellerFinanceController` dan `EscrowService` menampilkan ringkasan saldo/escrow beserta `StoreBalanceLog` dan memproses pengajuan `Withdrawal` dengan reservasi saldo `FOR UPDATE`. |

### Paket 7: Pelaporan & Analitik Penjual (Seller)
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-38` | Dashboard Kinerja & Grafik `[RPT-01]` | [sequence-uc38-dashboard-kinerja-grafik-seller.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc38-dashboard-kinerja-grafik-seller.puml) | `SellerReportController` dan `ReportService` mengeksekusi agregasi paralel (`par`) untuk KPI omzet, rating, grafik tren, status pesanan, dan stok kritis. |
| `UC-39` | Laporan Penjualan Periodik `[RPT-02]` | [sequence-uc39-laporan-penjualan-periodik.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc39-laporan-penjualan-periodik.puml) | `ReportService` mengagregasi *gross sales*, diskon, ongkir, potongan platform, dan *net revenue* per hari/bulan dari `Order` valid. |
| `UC-40` | Laporan Rincian Transaksi `[RPT-03]` | [sequence-uc40-laporan-rincian-transaksi.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc40-laporan-rincian-transaksi.puml) | `SellerReportController` dan `ReportService` menyajikan rincian transaksi `Order` terpaginasi beserta total ringkasan sesuai filter aktif. |
| `UC-41` | Laporan Produk Terlaris `[RPT-04]` | [sequence-uc41-laporan-produk-terlaris.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc41-laporan-produk-terlaris.puml) | `ReportService` mengagregasi kuantitas terjual, omzet, kontribusi persen, dan rating produk dari `OrderItem` untuk tabel & Horizontal Bar Chart. |
| `UC-42` | Laporan Inventaris, Valuasi & Slow-Moving `[RPT-05]` | [sequence-uc42-laporan-inventaris-valuasi-slow-moving.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc42-laporan-inventaris-valuasi-slow-moving.puml) | `ReportService` mengklasifikasikan status stok `Product`, menghitung valuasi aset stok, serta mendeteksi produk *slow-moving* dari `OrderItem`. |
| `UC-43` | Laporan Mutasi / Kartu Stok `[RPT-06]` | [sequence-uc43-laporan-mutasi-kartu-stok.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc43-laporan-mutasi-kartu-stok.puml) | `ReportService` menelusuri histori kronologis `StockMutation` berdasarkan filter periode/produk/tipe beserta ringkasan total mutasi. |
| `UC-44` | Laporan Pelanggan & Loyalitas `[RPT-07]` | [sequence-uc44-laporan-pelanggan-loyalitas.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc44-laporan-pelanggan-loyalitas.puml) | `ReportService` mengelompokkan transaksi `Order` per pembeli untuk menghitung frekuensi, total belanja, AOV, dan perbandingan *New vs Repeat Buyer*. |
| `UC-45` | Laporan Efektivitas Voucher `[RPT-08]` | [sequence-uc45-laporan-efektivitas-voucher.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc45-laporan-efektivitas-voucher.puml) | `ReportService` mengagregasi utilisasi kuota `Voucher`, total diskon diberikan, omzet yang dihasilkan, dan ROI promosi. |
| `UC-46` | Laporan Keuangan & Withdraw `[RPT-09]` | [sequence-uc46-laporan-keuangan-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc46-laporan-keuangan-withdraw.puml) | `ReportService` menjalankan query paralel saldo `Store`, dana *escrow*, arus dana masuk `Order`, mutasi `StoreBalanceLog`, dan riwayat `Withdrawal`. |
| `UC-47` | Ekspor Laporan (PDF / Excel) | [sequence-uc47-ekspor-laporan-pdf-excel.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc47-ekspor-laporan-pdf-excel.puml) | `ReportExportController` mengambil dataset lengkap dari `ReportService` lalu mengekspor ke PDF (`PdfService`) atau `.xlsx/.csv` (`ExcelExportService`). |

### Paket 8: Administrasi & Pelaporan Platform (Admin)
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-48` | Verifikasi Pengajuan Toko UMKM | [sequence-uc48-verifikasi-pengajuan-toko-umkm.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc48-verifikasi-pengajuan-toko-umkm.puml) | `AdminStoreController` menyetujui aktivasi `Store` & promosi role `User` menjadi `seller` dalam transaksi, atau menolak dengan alasan. |
| `UC-49` | Kelola Kategori, Kurir & Ongkir | [sequence-uc49-kelola-kategori-kurir-ongkir.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc49-kelola-kategori-kurir-ongkir.puml) | `AdminMasterController` mengelola CRUD `Category` (dengan proteksi relasi & hapus cache) serta master `Courier`, `CourierService`, dan `ShippingRate`. |
| `UC-50` | Verifikasi Pembayaran Manual | [sequence-uc50-verifikasi-pembayaran-manual.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc50-verifikasi-pembayaran-manual.puml) | `AdminPaymentController` dan `PaymentService` mengonfirmasi `Payment` manual menjadi `paid` (beserta `Order` via `payment_group_code`) atau menolak agar pembeli unggah ulang. |
| `UC-51` | Moderasi Pengguna, Toko & Produk | [sequence-uc51-moderasi-pengguna-toko-produk.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc51-moderasi-pengguna-toko-produk.puml) | `AdminModerationController` menangguhkan (*suspend*) atau memulihkan `User`, `Store`, maupun `Product` dengan pencatatan ke `AuditLog`. |
| `UC-52` | Mediasi & Putuskan Sengketa Komplain | [sequence-uc52-mediasi-putuskan-sengketa-komplain.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc52-mediasi-putuskan-sengketa-komplain.puml) | `AdminComplaintController` memutuskan sengketa `Complaint` ke *refund* (`StockService`) atau penyelesaian penjual (`EscrowService` + `StoreBalanceLog`). |
| `UC-53` | Proses Pencairan Dana (Withdraw) | [sequence-uc53-proses-pencairan-dana-withdraw.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc53-proses-pencairan-dana-withdraw.puml) | `AdminWithdrawController` menyetujui pencairan `Withdrawal` dengan bukti transfer atau menolak melalui `EscrowService` untuk mengembalikan saldo `Store` dan mencatat `StoreBalanceLog`. |
| `UC-54` | Dashboard & Laporan GMV `[RPT-11]` | [sequence-uc54-dashboard-laporan-pertumbuhan-gmv.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc54-dashboard-laporan-pertumbuhan-gmv.puml) | `AdminReportController` dan `ReportService` menghitung agregasi paralel GMV, komisi platform, tren bulanan, serta distribusi kategori dan kota. |
| `UC-55` | Laporan Rekonsiliasi, Komisi & Komplain `[RPT-12]` | [sequence-uc55-laporan-rekonsiliasi-komisi-komplain.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc55-laporan-rekonsiliasi-komisi-komplain.puml) | `AdminReportController` dan `ReportService` merekonsiliasi kanal `Payment`, komisi `Order` vs total `Withdrawal`, serta statistik tiket `Complaint`. |

### Paket 9: Otomatisasi Latar Belakang (Laravel Scheduler)
| Kode | Nama Proses / Use Case | File Diagram | Penjelasan Singkat |
| :--- | :--- | :--- | :--- |
| `UC-56` | Auto-Cancel Pesanan Kedaluwarsa | [sequence-uc56-auto-cancel-pesanan-kedaluwarsa.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc56-auto-cancel-pesanan-kedaluwarsa.puml) | `Laravel Scheduler` memicu `CancelExpiredOrdersCommand::handle()` untuk memanggil `OrderService::cancelExpiredOrders()` (`FOR UPDATE`) dan memulihkan stok via `StockService`. |
| `UC-57` | Auto-Complete Pesanan Terkirim | [sequence-uc57-auto-complete-pesanan-terkirim.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc57-auto-complete-pesanan-terkirim.puml) | `Laravel Scheduler` memicu `AutoCompleteShippedOrdersCommand::handle()` untuk memanggil `OrderService::autoCompleteShippedOrders()`, meneruskan dana lewat `EscrowService`, dan mencatat `StoreBalanceLog`. |
| `UC-58` | Kembalikan Stok Otomatis | [sequence-uc58-kembalikan-stok-otomatis.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/sequence-uc58-kembalikan-stok-otomatis.puml) | `StockService` mengambil seluruh `OrderItem`, mengunci stok `Product`/`ProductVariant` (`FOR UPDATE`), menambah kembali stok, dan mencatat mutasi masuk. |


---

## 4. Class Diagram

### Tujuan Class Diagram
Class Diagram memodelkan struktur statis sistem **TokoKita** berbasis **Laravel 10 (MVC + Service Layer)** dan **MySQL 8.0**, mencakup entitas model domain beserta atribut dan metode utamanya, lapisan controller, service bisnis, validasi `FormRequest`, otorisasi `Policy`, kelas `Notification`, `Artisan Command` terjadwal, serta integrasi eksternal, beserta hubungan dan *multiplicity* antarclass sesuai seluruh kebutuhan sistem (`UC-01` s.d. `UC-58`).

### Daftar File Class Diagram
| Jenis | Nama File | Cakupan |
| :--- | :--- | :--- |
| **Utama** | [class-diagram.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram.puml) | Gambaran keseluruhan sistem TokoKita: 25 `Model`, 28 `Controller`, 12 `Service`, 20 `FormRequest`, 8 `Policy`, 4 `Notification`, 2 `Command`, dan 3 `External` (total **102 class**) beserta relasi domain dan dependensi antar-layer. |
| **Pendukung 1** | [class-diagram-auth.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram-auth.puml) | Modul Autentikasi, Profil, Alamat Pengiriman & Moderasi (`UC-01`–`UC-05`, `UC-51`). |
| **Pendukung 2** | [class-diagram-catalog.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram-catalog.puml) | Modul Katalog, Storefront, Varian Produk, Inventaris, Master Kurir & Kartu Stok (`UC-06`–`UC-09`, `UC-26`–`UC-30`, `UC-49`). |
| **Pendukung 3** | [class-diagram-order-payment.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram-order-payment.puml) | Modul Keranjang Multi-Toko, Split Checkout, Layanan Kurir & Ongkir, Voucher, Pembayaran & Scheduler (`UC-10`–`UC-21`, `UC-50`, `UC-56`–`UC-58`). |
| **Pendukung 4** | [class-diagram-store.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram-store.puml) | Modul Toko UMKM, Fulfillment Pesanan, Ulasan, Komplain, Escrow, `StoreBalanceLog` & Withdraw (`UC-22`–`UC-25`, `UC-31`–`UC-37`, `UC-48`, `UC-52`–`UC-53`). |
| **Pendukung 5** | [class-diagram-report.puml](file:///d:/laragon/www/toko-umkm-app/docs/uml/class-diagram-report.puml) | Modul Dashboard & 12 Laporan Bisnis beserta Ekspor PDF/Excel (`UC-38`–`UC-47`, `UC-54`–`UC-55`). |

### Ringkasan Package / Modul pada Class Diagram Utama
1. **`App\Models`** (`Auth & User`, `Store & Catalog`, `Cart, Shipping & Promo`, `Order, Payment & Fulfillment`, `System & Audit`)
2. **`App\Services`** (Logika transaksi *checkout*, ongkir, voucher, kartu stok atomik, pembayaran, pesanan, *escrow*, pelaporan, PDF, Excel, dan notifikasi)
3. **`App\Http\Controllers`** (`Public & Buyer Controllers`, `Seller Controllers`, `Admin Controllers`)
4. **`App\Http\Requests`** (Kelas validasi input berbasis `FormRequest`)
5. **`App\Policies`** (Otorisasi berbasis kepemilikan resource dan peran)
6. **`App\Notifications & Console\Commands`** (Notifikasi in-app/email serta *Artisan Command* terjadwal)
7. **`External Systems`** (`MidtransGateway`, `DomPdfEngine`, `MaatwebsiteExcelEngine`)

### Jumlah Class per Kategori (pada `class-diagram.puml`)
| Kategori Stereotype | Jumlah | Daftar Ringkas |
| :--- | :---: | :--- |
| `<<Model>>` | 25 | `User`, `PasswordResetToken`, `UserAddress`, `Store`, `Category`, `StoreCategory`, `Product`, `ProductImage`, `ProductVariant`, `StockMutation`, `Cart`, `CartItem`, `Courier`, `CourierService`, `ShippingRate`, `Voucher`, `Order`, `OrderItem`, `Payment`, `StoreBalanceLog`, `Withdrawal`, `Review`, `Complaint`, `Notification`, `AuditLog` |
| `<<Controller>>` | 28 | 12 Controller Publik/Buyer, 9 Controller Seller, 7 Controller Admin |
| `<<Service>>` | 12 | `AuthService`, `CheckoutService`, `ShippingService`, `VoucherService`, `StockService`, `PaymentService`, `OrderService`, `EscrowService`, `ReportService`, `PdfService`, `ExcelExportService`, `NotificationService` |
| `<<FormRequest>>` | 20 | `RegisterRequest`, `LoginRequest`, `ProfileUpdateRequest`, `PasswordUpdateRequest`, `AddressRequest`, `CatalogFilterRequest`, `ManualPaymentRequest`, `ReviewRequest`, `ComplaintRequest`, `StoreApplicationRequest`, `StoreUpdateRequest`, `StoreCategoryRequest`, `ProductRequest`, `StockAdjustmentRequest`, `VoucherRequest`, `ShipOrderRequest`, `ReplyReviewRequest`, `SellerComplaintRequest`, `WithdrawRequest`, `ReportFilterRequest` |
| `<<Policy>>` | 8 | `AddressPolicy`, `OrderPolicy`, `StorePolicy`, `StoreCategoryPolicy`, `ProductPolicy`, `VoucherPolicy`, `ReviewPolicy`, `ComplaintPolicy` |
| `<<Notification>>` | 4 | `OrderStatusNotification`, `LowStockAlertNotification`, `StoreStatusNotification`, `FinancialAndComplaintNotification` |
| `<<Command>>` | 2 | `CancelExpiredOrdersCommand`, `AutoCompleteShippedOrdersCommand` |
| `<<External>>` | 3 | `MidtransGateway`, `DomPdfEngine`, `MaatwebsiteExcelEngine` |
| **Total** | **102** | Seluruh komponen dan method terverifikasi konsisten 100% dengan 58 Sequence Diagram |

### Cara Preview PlantUML & Metode Validasi
- **Preview:** Gunakan ekstensi **PlantUML** (`jebbs.plantuml`) di VS Code (`Alt + D`), PlantUML CLI/JAR, atau PlantUML Web Server.
- **Metode Validasi:** Karena `plantuml` CLI/JAR belum terpasang secara lokal di lingkungan kerja, pemeriksaan sintaks dan konsistensi dilakukan melalui skrip validator struktural PlantUML pada seluruh **123 file** (`1` Use Case Diagram, `58` Activity Diagram, `58` Sequence Diagram, `6` Class Diagram) beserta audit lintas-diagram (memastikan setiap *lifeline* pada Sequence Diagram menjadi class di Class Diagram, dan setiap pemanggilan method pada Sequence Diagram terdeklarasi dengan nama yang seragam di Class Diagram).
