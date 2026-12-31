<?php

/**
 * Tujuan: Membuat tabel asosiatif/line-item order_items untuk menyimpan item pesanan beserta snapshot harga dan berat.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name_snapshot', 255);
            $table->string('variant_name_snapshot', 150)->nullable();
            $table->decimal('price_snapshot', 15, 2);
            $table->integer('weight_snapshot');
            $table->integer('quantity');
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->index(['order_id', 'product_id', 'variant_id'], 'idx_order_items_order_prod');
            $table->index(['product_id', 'variant_id'], 'idx_order_items_product_variant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
