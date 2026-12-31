<?php

/**
 * Tujuan: Membuat tabel store_balance_logs sebagai buku besar immutable mutasi kredit/debit saldo toko UMKM.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_balance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('withdrawal_id')->nullable()->constrained('withdrawals')->nullOnDelete();
            $table->enum('type', ['credit', 'debit']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('description', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_id', 'created_at'], 'idx_store_balance_logs_store_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_balance_logs');
    }
};
