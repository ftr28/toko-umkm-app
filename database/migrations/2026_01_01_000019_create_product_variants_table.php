<?php

/**
 * Tujuan: Membuat tabel product_variants untuk variasi produk (ukuran/warna) dengan harga dan stok terpisah.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('sku', 100)->nullable();
            $table->decimal('price', 15, 2);
            $table->integer('stock')->default(0);
            $table->timestamps();

            $table->index('product_id', 'idx_product_variants_product');
            $table->index('sku', 'idx_product_variants_sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
