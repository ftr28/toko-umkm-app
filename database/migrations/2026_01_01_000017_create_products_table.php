<?php

/**
 * Tujuan: Membuat tabel products untuk katalog produk UMKM beserta harga, stok, berat, dan metrik performa.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('store_category_id')->nullable()->constrained('store_categories')->nullOnDelete();
            $table->string('name', 255);
            $table->string('slug', 255)->unique('uq_products_slug');
            $table->string('sku', 100)->nullable();
            $table->text('description');
            $table->decimal('price', 15, 2);
            $table->decimal('discount_price', 15, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5);
            $table->integer('weight_gram');
            $table->boolean('has_variants')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sold_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'is_active'], 'idx_products_store_active');
            $table->index(['store_id', 'sku'], 'idx_products_store_sku');
            $table->index(['store_id', 'stock', 'min_stock'], 'idx_products_store_low_stock');
            $table->index('category_id', 'idx_products_category');
            $table->index('store_category_id', 'idx_products_store_category');
            $table->index(['sold_count', 'rating_avg'], 'idx_products_ranking');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
