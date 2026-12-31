---
name: laravel-migration
description: Panduan standar pembuatan migration Laravel 10 (MySQL 8.0+) untuk project TokoKita berdasarkan ERD final di docs/database/erd.dbml.
---

# Skill: Laravel 10 Migration untuk TokoKita

## 1. Kapan Skill Digunakan
Gunakan Skill ini setiap kali membuat, memperbarui, atau memvalidasi file migration pada `database/migrations/` untuk aplikasi web skripsi **TokoKita** (Laravel 10 + MySQL 8.0+), sesuai [erd.dbml](file:///d:/laragon/www/toko-umkm-app/docs/database/erd.dbml), [normalisasi.md](file:///d:/laragon/www/toko-umkm-app/docs/database/normalisasi.md), dan [laporan-query.md](file:///d:/laragon/www/toko-umkm-app/docs/database/laporan-query.md).

---

## 2. Urutan Pembuatan Tabel Berdasarkan Dependency Foreign Key (30 Tabel)

Tabel induk **wajib** dibuat sebelum tabel anak agar `php artisan migrate` berjalan tanpa kegagalan constraint, dan `down()` dapat melakukan rollback dengan aman:

- **Tier 0 (Induk Dasar — Tanpa FK):**
  1. `users`
  2. `password_reset_tokens`
  3. `categories`
  4. `couriers`
  5. `payments`
- **Tier 1 (Bergantung pada Tier 0):**
  6. `sessions` (`-> users`)
  7. `user_addresses` (`-> users`)
  8. `stores` (`-> users`)
  9. `carts` (`-> users`)
  10. `courier_services` (`-> couriers`)
  11. `notifications` (`-> users`)
  12. `audit_logs` (`-> users`)
- **Tier 2 (Bergantung pada Tier 1):**
  13. `store_categories` (`-> stores`)
  14. `shipping_rates` (`-> courier_services`)
  15. `vouchers` (`-> stores`)
  16. `withdrawals` (`-> stores`, `users`)
- **Tier 3 (Produk & Katalog):**
  17. `products` (`-> stores`, `categories`, `store_categories`)
  18. `product_images` (`-> products`)
  19. `product_variants` (`-> products`)
  20. `stock_mutations` (`-> products`, `product_variants`, `users`)
  21. `cart_items` (`-> carts`, `products`, `product_variants`) — *tabel asosiatif/pivot keranjang*
- **Tier 4 (Transaksi Pesanan & Fulfillment):**
  22. `orders` (`-> users`, `stores`, `vouchers`, `courier_services`)
  23. `order_items` (`-> orders`, `products`, `product_variants`) — *tabel asosiatif/line-item pesanan*
  24. `order_status_logs` (`-> orders`, `users`)
  25. `store_balance_logs` (`-> stores`, `orders`, `withdrawals`)
  26. `reviews` (`-> orders`, `order_items`, `products`, `users`)
  27. `complaints` (`-> orders`, `users`)
- **Tier 5 (Summary Laporan):**
  28. `monthly_sales_summaries` (`-> stores`)
  29. `product_sales_stats` (`-> stores`, `products`, `product_variants`)
  30. `seller_performance_stats` (`-> stores`)

---

## 3. Konvensi Nama Tabel dan Kolom
- Nama tabel: `snake_case` jamak (*plural*), mis. `users`, `order_items`, `stock_mutations`, `store_balance_logs`.
- Nama kolom: `snake_case`, mis. `user_id`, `payment_group_code`, `weight_gram`, `created_at`.
- Nama file migration: `YYYY_MM_DD_HHMMSS_create_<nama_tabel>_table.php`.

---

## 4. Penggunaan Primary Key dan Foreign Key
- Standar utama: `$table->id();` (`BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`).
- Pengecualian standar Laravel 10: `password_reset_tokens` memakai `$table->string('email')->primary();` dan `sessions` memakai `$table->string('id')->primary();`.
- Foreign key wajib memakai `$table->foreignId('kolom_id')->constrained('tabel_induk')` (atau `->nullable()->constrained('tabel_induk')`).
- **Pengecualian arsitektural `orders.payment_group_code`:** Kolom ini memakai `$table->string('payment_group_code', 64)->index('idx_orders_payment_group')` **tanpa hard FK** ke `payments.payment_group_code`, karena pada `UC-11` baris `orders` dapat dibuat saat checkout sebelum baris `payments` dibuat pada `UC-16`/`UC-17`.

---

## 5. Pemilihan Tipe Data MySQL
- ID / FK: `unsignedBigInteger` (`$table->id()`, `$table->foreignId(...)`).
- ID wilayah / angka kecil: `unsignedInteger` (`province_id`, `city_id`), `unsignedSmallInteger` (`year`), `unsignedTinyInteger` (`month`, `rating`), `integer` (`stock`, `quantity`, `weight_gram`, `sold_count`, `min_stock`, `sort_order`).
- Teks pendek: `string('kolom', panjang)` (`varchar`).
- Teks panjang: `text(...)` (`description`, `address_detail`, `notes`), `longText('payload')` pada `sessions`.
- Waktu: `timestamp(...)` (`paid_at`, `shipped_at`, `completed_at`, `cancelled_at`, `verified_at`, `read_at`).

---

## 6. `DECIMAL` untuk Nilai Keuangan
- Seluruh nilai uang/nominal **dilarang** memakai `float` atau `double`.
- Gunakan `decimal('kolom', 15, 2)` untuk nominal transaksi/saldo/harga (`stores.balance`, `products.price`, `products.discount_price`, `product_variants.price`, `vouchers.*`, `payments.amount`, `orders.*`, `order_items.*`, `withdrawals.amount`, `store_balance_logs.*`, `monthly_sales_summaries.*`, `product_sales_stats.total_revenue`, `seller_performance_stats.*`).
- Gunakan `decimal('price_per_kg', 12, 2)` pada `shipping_rates` dan `decimal('rating_avg', 3, 2)` pada `products` / `seller_performance_stats`.

---

## 7. `ENUM` untuk Status dengan Nilai Terbatas
Gunakan `$table->enum(...)` pada nilai status domain yang tetap:
- `users.role`: `['admin', 'seller', 'buyer']`
- `stores.status`: `['pending', 'active', 'rejected', 'suspended']`
- `stock_mutations.type`: `['in', 'out', 'adjustment']`
- `vouchers.type`: `['fixed', 'percent']`
- `orders.status`: `['pending_payment', 'awaiting_verification', 'paid', 'processing', 'shipped', 'completed', 'disputed', 'cancelled', 'refunded']`
- `payments.method`: `['gateway', 'manual_transfer']`
- `payments.status`: `['pending', 'paid', 'failed', 'expired', 'refunded']`
- `store_balance_logs.type`: `['credit', 'debit']`
- `withdrawals.status`: `['pending', 'approved', 'rejected']`
- `complaints.status`: `['open', 'under_review', 'resolved_refund', 'resolved_seller']`

---

## 8. `BOOLEAN` untuk Atribut Kondisi
Gunakan `$table->boolean(...)` dengan nilai default eksplisit:
- `users.is_active` (`true`), `user_addresses.is_default` (`false`), `stores.is_open` (`true`), `categories.is_active` (`true`), `products.has_variants` (`false`), `products.is_active` (`true`), `product_images.is_primary` (`false`), `couriers.is_active` (`true`), `courier_services.is_active` (`true`), `shipping_rates.is_default` (`false`), `vouchers.is_active` (`true`).

---

## 9. `JSON` untuk Metadata yang Diperlukan
Gunakan `$table->json(...)` hanya untuk:
- `orders.shipping_address_snapshot` (snapshot alamat lengkap saat checkout `UC-11`)
- `payments.payload_json` (log respons webhook Midtrans `UC-16`)
- `notifications.data` (payload notifikasi dinamis `UC-30`)

---

## 10. Timestamps
- Tabel operasional standar memakai `$table->timestamps();`.
- Tabel *append-only ledger* / log (`stock_mutations`, `order_status_logs`, `store_balance_logs`, `audit_logs`, `password_reset_tokens`) hanya memakai `$table->timestamp('created_at')->useCurrent();` (atau nullable pada `password_reset_tokens`).
- `notifications` memakai `$table->timestamp('created_at')->useCurrent();` + `$table->timestamp('updated_at')->nullable();`.

---

## 11. `SoftDeletes` Sesuai Kebutuhan Sistem
Sesuai `NFR-08` dan `UC-27`, aktifkan `$table->softDeletes();` (`deleted_at`) **hanya** pada:
- `users`
- `stores`
- `products`

---

## 12. Unique Constraint
- Tunggal: `users.email`, `stores.user_id`, `stores.slug`, `categories.slug`, `products.slug`, `carts.user_id`, `couriers.code`, `payments.payment_group_code`, `orders.order_number`, `reviews.order_item_id`, `complaints.order_id`.
- Komposit (berikan nama pendek < 64 karakter):
  - `store_categories`: `['store_id', 'slug']` (`uq_store_categories_store_slug`)
  - `courier_services`: `['courier_id', 'code']` (`uq_courier_services_code`)
  - `vouchers`: `['store_id', 'code']` (`uq_vouchers_store_code`)
  - `cart_items`: `['cart_id', 'product_id', 'variant_id']` (`uq_cart_items_product_variant`) — *catatan: di level service tetap cek `whereNull('variant_id')` karena MySQL memperlakukan `NULL != NULL`*.
  - `monthly_sales_summaries`: `['store_id', 'year', 'month']` (`uq_monthly_sales_store_period`)
  - `product_sales_stats`: `['product_id', 'variant_key', 'year', 'month']` (`uq_prod_stats_item_period`) — memakai `variant_key` (`0` untuk non-varian) agar constraint unik tetap berlaku di MySQL.
  - `seller_performance_stats`: `['store_id', 'year', 'month']` (`uq_seller_perf_store_period`)

---

## 13. Index Tunggal dan Index Komposit
- Tambahkan index pada kolom filter status, tanggal, user, toko, SKU produk, dan query laporan (`RPT-01` s.d. `RPT-12`).
- Selalu beri nama eksplisit maksimal **64 karakter** agar tidak melebihi batas panjang identifier MySQL (contoh: `idx_orders_store_status_paid`, `idx_orders_voucher_status_paid`).

---

## 14. Nullable dan Default Value
- Kolom opsional atau yang bergantung pada tahap siklus hidup (`variant_id`, `discount_price`, `tracking_number`, `paid_at`, `shipped_at`, `completed_at`, `cancelled_at`, `rejection_reason`, `admin_note`, `read_at`) wajib diberi `->nullable()`.
- Kolom counter, status awal, dan saldo wajib memiliki `->default(...)` yang jelas (`0`, `0.00`, `'buyer'`, `'pending'`, `'pending_payment'`, `true`/`false`).

---

## 15. Aturan `onDelete` dan `onUpdate`
- Gunakan `->cascadeOnUpdate()` pada FK standar bila diperlukan atau default MySQL `RESTRICT` (karena PK `id` tidak berubah).
- **`cascadeOnDelete()`:** Komponen anak yang tidak bermakna tanpa induknya dan bukan arsip transaksi (`sessions`, `user_addresses`, `carts`, `cart_items`, `store_categories`, `product_images`, `product_variants`, `order_items`, `order_status_logs`, `courier_services`, `shipping_rates`, `vouchers`, `notifications`, serta 3 tabel summary).
- **`restrictOnDelete()`:** Melindungi integritas data historis transaksi & audit (`stores.user_id`, `products.store_id`, `products.category_id`, `stock_mutations.product_id`, `orders.buyer_id`, `orders.store_id`, `order_items.product_id`, `withdrawals.store_id`, `store_balance_logs.store_id`, `reviews.*`, `complaints.order_id`/`buyer_id`, `audit_logs.admin_id`).
- **`nullOnDelete()`:** Relasi opsional (`products.store_category_id`, `stock_mutations.variant_id`/`created_by`, `orders.voucher_id`/`courier_service_id`, `order_items.variant_id`, `order_status_logs.changed_by`, `withdrawals.processed_by`, `store_balance_logs.order_id`/`withdrawal_id`, `complaints.resolved_by`, `product_sales_stats.variant_id`).

---

## 16. Pola Migration Tabel Master (`courier_services`, `shipping_rates`)
- Memiliki `id`, FK ke master induk (`courier_id`), kolom kode/wilayah unik atau terindeks, status `is_active`, dan `timestamps()`.

## 17. Pola Migration Tabel Transaksi (`orders`, `payments`, `store_balance_logs`)
- Wajib memakai `decimal(15, 2)`, kolom `enum` status, kolom snapshot, indeks `(store_id, status, paid_at)`, serta FK dengan `restrictOnDelete()` agar histori invoice/laporan aman.

## 18. Pola Migration Tabel Pivot / Asosiatif (`cart_items`, `order_items`)
- Memiliki `id` surrogate PK, FK ke kedua entitas yang dihubungkan (`cart_id`/`order_id` dengan `cascadeOnDelete()` dan `product_id`/`variant_id`), serta atribut tambahan (`quantity`, `*_snapshot`).

## 19. Pola Migration Tabel Summary Laporan (`monthly_sales_summaries`, `product_sales_stats`, `seller_performance_stats`)
- Memiliki `id` PK, `store_id` FK (`cascadeOnDelete()`), kolom periode (`year`, `month`), kolom metrik agregasi (`integer` & `decimal(15, 2)`), `unique` constraint periode, index agregasi, dan `timestamps()`.

---

## 20. Contoh Migration Laravel 10 yang Benar (TokoKita)

```php
<?php

/**
 * Tujuan: Membuat tabel orders untuk menyimpan transaksi pesanan per toko UMKM.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique('uq_orders_order_number');
            $table->string('payment_group_code', 64)->index('idx_orders_payment_group');
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('courier_service_id')->nullable()->constrained('courier_services')->nullOnDelete();
            $table->json('shipping_address_snapshot');
            $table->string('courier_name', 100);
            $table->string('courier_service', 100);
            $table->decimal('shipping_cost', 15, 2)->default(0.00);
            $table->string('tracking_number', 100)->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('platform_fee', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2);
            $table->enum('status', [
                'pending_payment', 'awaiting_verification', 'paid', 'processing',
                'shipped', 'completed', 'disputed', 'cancelled', 'refunded',
            ])->default('pending_payment');
            $table->text('buyer_note')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status', 'created_at'], 'idx_orders_store_status_date');
            $table->index(['store_id', 'status', 'paid_at'], 'idx_orders_store_status_paid');
            $table->index(['store_id', 'buyer_id', 'status', 'paid_at'], 'idx_orders_store_buyer_paid');
            $table->index(['voucher_id', 'status', 'paid_at'], 'idx_orders_voucher_status_paid');
            $table->index(['buyer_id', 'status'], 'idx_orders_buyer_status');
            $table->index(['status', 'paid_at'], 'idx_orders_status_paid');
            $table->index(['status', 'shipped_at'], 'idx_orders_status_shipped');
            $table->index(['status', 'completed_at'], 'idx_orders_status_completed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
```

---

## 21. Checklist Validasi Migration
- [ ] Menggunakan *anonymous migration class* Laravel 10 (`return new class extends Migration`).
- [ ] Memuat header komentar Bahasa Indonesia tujuan file (`.agent/rules/documentation-standards.md`).
- [ ] Urutan timestamp mencerminkan urutan dependency tabel induk -> tabel anak.
- [ ] Seluruh nominal uang memakai `decimal`, tidak ada `float`/`double`.
- [ ] Seluruh nama index & unique constraint pendek (< 64 karakter) dan unik.
- [ ] `down()` menghapus tabel dengan `Schema::dropIfExists(...)` sesuai nama tabel.
- [ ] Lolos pemeriksaan sintaks `php -l` untuk setiap file migration.
