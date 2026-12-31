---
name: laravel-seeder
description: Panduan standar pembuatan Seeder Laravel 10 menggunakan DB facade untuk project TokoKita berdasarkan ERD final (30 tabel) agar data realistis, konsisten, dan idempoten.
---

# Skill: Laravel 10 Database Seeder untuk TokoKita

## 1. Tujuan Penggunaan Seeder
Seeder digunakan untuk mengisi database development/testing `tokokita_db` dengan data awal dan data simulasi realistis UMKM Indonesia agar seluruh alur aplikasi (katalog, checkout multi-toko, pembayaran, pengembalian stok, escrow/withdraw, komplain, ulasan, dan 12 laporan bisnis) dapat diuji secara konsisten tanpa menggunakan data produksi.

---

## 2. Struktur `DatabaseSeeder`
`database/seeders/DatabaseSeeder.php` bertindak sebagai orkestrator yang memanggil kelas Seeder secara berurutan per kelompok modul di dalam transaksi atau urutan dependensi yang ketat:
1. `UserAndAddressSeeder` (`users`, `user_addresses`, `sessions`)
2. `MasterDataSeeder` (`categories`, `couriers`, `courier_services`, `shipping_rates`)
3. `StoreAndCatalogSeeder` (`stores`, `store_categories`, `products`, `product_images`, `product_variants`, `vouchers`)
4. `CartSeeder` (`carts`, `cart_items`)
5. `OrderAndFulfillmentSeeder` (`payments`, `orders`, `order_items`, `order_status_logs`, `stock_mutations`, `reviews`, `complaints`, `withdrawals`, `store_balance_logs`, `notifications`, `audit_logs`)
6. `ReportingSummarySeeder` (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`)

---

## 3. Urutan Seeding Berdasarkan Dependency
Urutan wajib mengikuti hierarki Foreign Key pada [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml):
1. Induk dasar: `users`, `categories`, `couriers`
2. Turunan Level 1: `user_addresses`, `stores`, `courier_services`, `carts`
3. Turunan Level 2: `store_categories`, `shipping_rates`, `vouchers`, `products`
4. Turunan Level 3: `product_images`, `product_variants`, `cart_items`
5. Transaksi Inti: `payments`, `orders`, `order_items`
6. Turunan Transaksi & Operasional: `order_status_logs`, `stock_mutations`, `reviews`, `complaints`, `withdrawals`, `store_balance_logs`, `notifications`, `audit_logs`
7. Agregasi Summary Laporan: `monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`

---

## 4. Penggunaan `DB` Facade Tanpa Model Eloquent
Karena Model Eloquent merupakan materi pertemuan berikutnya, seluruh Seeder **wajib** menggunakan `Illuminate\Support\Facades\DB` (`DB::table(...)`) dan `Illuminate\Support\Facades\Hash`, bukan membuat Model Eloquent sementara.

---

## 5. Penggunaan `Hash` untuk Password Dummy
- Seluruh akun dummy wajib menggunakan `Hash::make('password123')` (atau password dummy terdokumentasi yang di-hash satu kali per run dan di-reuse variabel hash-nya agar eksekusi cepat dan aman).
- Jangan pernah menyimpan password plaintext di kolom `users.password`.

---

## 6. Penggunaan Data Fiktif Realistis Indonesia
- Gunakan nama personal Indonesia fiktif (contoh: *Rizky Pratama*, *Siti Nurhaliza*, *Budi Santoso*, *Dewi Lestari*).
- Gunakan nama toko UMKM realistis lintas sektor (contoh: *Keripik Nusantara Jaya*, *Batik Sekar Solo*, *Kopi Gayo Mandiri*, *Sambal Bu Rini*, *Tenun Sasak Indah*, *Madu Hutan Sumbawa*, *Rajut Bandung Asri*, *Roti Kampung Hangat*).
- Gunakan alamat fiktif dengan format Indonesia (`Jl. Merdeka No. 12`, `Kec. Klojen`, kode pos 5 digit) dan nomor telepon fiktif (`08120000xxxx`).
- Gunakan nomor rekening fiktif (`1234567890` / `0000xxxx`) dan nominal harga Rupiah realistis (`15000.00` s.d. `350000.00`).

---

## 7. Penanganan Foreign Key
- Ambil ID parent menggunakan query `DB::table(...)->pluck('id', 'key_unik')` setelah `upsert`/`updateOrInsert` selesai, jangan mengasumsikan auto-increment ID selalu dimulai dari `1` apabila seeder dijalankan ulang.
- Hormati aturan `restrictOnDelete` dan `nullable` (mis. `variant_id = null` untuk produk non-varian, `voucher_id = null` jika tanpa promo).

---

## 8. Penggunaan `insert`, `insertOrIgnore`, `updateOrInsert`, atau `upsert`
- **`upsert()` / `updateOrInsert()`:** Gunakan pada tabel yang memiliki *natural/business unique key* (`users.email`, `stores.slug`, `categories.slug`, `products.slug`, `vouchers(store_id,code)`, `couriers.code`, `payments.payment_group_code`, `orders.order_number`, `reviews.order_item_id`, `complaints.order_id`, serta seluruh tabel summary).
- **`updateOrInsert()` dengan key deterministik:** Gunakan untuk tabel tanpa unique key bisnis alami (`product_images`, `stock_mutations`, `order_status_logs`, `store_balance_logs`, `withdrawals`, `notifications`, `audit_logs`) menggunakan kolom referensi + waktu/deskripsi atau ID deterministik agar tidak menggandakan baris saat dijalankan ulang.
- **Larangan `truncate()`:** Jangan memakai `TRUNCATE TABLE` atau `DB::table(...)->delete()` sebagai jalan pintas idempotensi.

---

## 9. Pencegahan Duplikasi Data
- Khusus **`cart_items`**: Karena MySQL mengizinkan duplikasi pada `UNIQUE(cart_id, product_id, variant_id)` saat `variant_id IS NULL`, lakukan cek eksplisit `where('cart_id', ...)->where('product_id', ...)->whereNull('variant_id')` sebelum `insert` atau `update`.
- Khusus **`product_sales_stats`**: Isi `variant_key = variant_id ?? 0` agar unique constraint `(product_id, variant_key, year, month)` selalu menjaga idempotensi.

---

## 10. Penanganan Timestamps
- Isi `created_at` dan `updated_at` secara eksplisit pada seluruh operasi `DB::table()->upsert()` / `insert()`, karena Query Builder (`DB` facade) tidak mengisi timestamp otomatis seperti Eloquent.
- Untuk tabel *append-only* (`stock_mutations`, `order_status_logs`, `store_balance_logs`, `audit_logs`), isi `created_at` sesuai kronologi kejadian transaksi.

---

## 11. Data Transaksi yang Konsisten
- Tanggal transaksi disebar lintas beberapa bulan (mis. 3–4 bulan terakhir) agar grafik tren dan laporan bulanan memiliki variasi data nyata.
- Variasikan status `orders` (`pending_payment`, `awaiting_verification`, `paid`, `processing`, `shipped`, `completed`, `disputed`, `cancelled`, `refunded`).
- Cocokkan status `payments`:
  - `pending_payment` / `awaiting_verification` → `payments.status = 'pending'`
  - `paid` / `processing` / `shipped` / `completed` / `disputed` → `payments.status = 'paid'`
  - `cancelled` → `payments.status = 'expired'` atau `'failed'`
  - `refunded` → `payments.status = 'refunded'`
- Hanya pesanan `completed` yang memiliki `reviews` dan kredit saldo ke `store_balance_logs`.
- Hanya pesanan `disputed` / `refunded` / `completed` tertentu yang memiliki tiket `complaints`.
- Total `withdrawals` yang diajukan/disetujui per toko tidak boleh melebihi akumulasi kredit bersih toko dari pesanan `completed`.

---

## 12. Perhitungan Subtotal dan Total
- `order_items.subtotal = price_snapshot * quantity`
- `orders.subtotal = SUM(order_items.subtotal)`
- `orders.total_amount = orders.subtotal - orders.discount_amount + orders.shipping_cost`
- `payments.amount = SUM(orders.total_amount)` untuk seluruh order dengan `payment_group_code` yang sama (mendukung simulasi *split-order checkout* multi-toko).

---

## 13. Pengisian ENUM yang Valid
Seluruh kolom `enum` harus diisi persis sesuai daftar pada migrasi (contoh: `orders.status` salah satu dari 9 nilai valid; `payments.method` salah satu dari `gateway` atau `manual_transfer`).

---

## 14. Pengisian Data JSON
Gunakan `json_encode([...], JSON_UNESCAPED_UNICODE)` untuk:
- `orders.shipping_address_snapshot`
- `payments.payload_json` (null untuk `manual_transfer`, payload sandbox simulasi untuk `gateway`)
- `notifications.data`

---

## 15. Seeder Tabel Summary Berdasarkan Data Transaksi
`ReportingSummarySeeder` **tidak boleh** mengisi angka acak. Seluruh kolom pada `monthly_sales_summaries`, `product_sales_stats`, dan `seller_performance_stats` wajib dihitung langsung secara agregat dari data `orders`, `order_items`, `reviews`, dan `products` yang telah dimasukkan ke `tokokita_db`.

---

## 16. Seeder Riwayat Status Pesanan
Setiap `order` harus memiliki entri kronologis pada `order_status_logs` dari `null -> pending_payment` hingga status akhirnya (`paid`, `processing`, `shipped`, `completed`, `disputed`, `cancelled`, atau `refunded`), dengan baris terakhir memiliki `to_status == orders.status`.

---

## 17. Larangan Menggunakan Data Produksi
Dilarang menyalin data pengguna, email, nomor HP, rekening, atau kunci API Midtrans produksi ke dalam seeder.

---

## 18. Contoh Kode Seeder Laravel 10 (Idempoten dengan `DB` Facade)

```php
<?php

/**
 * Tujuan: Contoh pola Seeder idempoten menggunakan DB facade tanpa Model Eloquent.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ExampleStoreSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $passwordHash = Hash::make('password123');

        DB::transaction(function () use ($now, $passwordHash) {
            DB::table('users')->upsert([
                [
                    'name' => 'Rizky Pratama',
                    'email' => 'seller1@tokokita.test',
                    'password' => $passwordHash,
                    'phone' => '081200000101',
                    'role' => 'seller',
                    'is_active' => true,
                    'email_verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ], ['email'], ['name', 'phone', 'role', 'is_active', 'updated_at']);
        });
    }
}
```

---

## 19. Checklist Pengujian Seeder
- [ ] `php artisan db:seed` selesai tanpa error SQL/FK.
- [ ] Jumlah baris tiap tabel memenuhi target minimum.
- [ ] Menjalankan `php artisan db:seed` kedua kalinya tidak menambah baris duplikat (idempoten).
- [ ] Seluruh query validasi di `docs/database/validasi-database.sql` menghasilkan **0 inkonsistensi**.

---

## 20. Penanganan Transaksi Database
Bungkus operasi seeding yang saling bergantung (mis. pembuatan `orders`, `order_items`, `order_status_logs`, dan `payments`) di dalam `DB::transaction(function () { ... })` agar tidak meninggalkan data parsial jika terjadi kegagalan di tengah proses.
