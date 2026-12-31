<?php

/**
 * Tujuan: Membuat tabel reviews untuk menyimpan rating, ulasan pembeli, foto ulasan, dan balasan penjual.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->unique('uq_reviews_order_item')->constrained('order_items')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('seller_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'rating'], 'idx_reviews_product_rating');
            $table->index('buyer_id', 'idx_reviews_buyer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
