<?php

/**
 * Tujuan: Membuat tabel summary product_sales_stats untuk statistik penjualan produk dan varian bulanan (RPT-01, RPT-04, RPT-05).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_sales_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            // Bernilai 0 untuk produk tanpa varian agar constraint unique komposit MySQL tetap bekerja konsisten
            $table->unsignedBigInteger('variant_key')->default(0);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->integer('quantity_sold')->default(0);
            $table->decimal('total_revenue', 15, 2)->default(0.00);
            $table->integer('order_count')->default(0);
            $table->timestamp('last_sold_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'variant_key', 'year', 'month'], 'uq_prod_stats_item_period');
            $table->index(['store_id', 'year', 'month', 'quantity_sold'], 'idx_prod_stats_store_period');
            $table->index(['store_id', 'last_sold_at'], 'idx_prod_stats_last_sold');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sales_stats');
    }
};
