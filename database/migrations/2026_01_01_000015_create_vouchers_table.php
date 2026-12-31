<?php

/**
 * Tujuan: Membuat tabel vouchers untuk menyimpan kode promo diskon milik masing-masing toko UMKM.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('code', 50);
            $table->enum('type', ['fixed', 'percent']);
            $table->decimal('value', 15, 2);
            $table->decimal('min_purchase', 15, 2)->default(0.00);
            $table->decimal('max_discount', 15, 2)->nullable();
            $table->integer('quota');
            $table->integer('used_count')->default(0);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['store_id', 'code'], 'uq_vouchers_store_code');
            $table->index(['is_active', 'starts_at', 'ends_at'], 'idx_vouchers_active_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
