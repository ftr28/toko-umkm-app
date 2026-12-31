<?php

/**
 * Tujuan: Membuat tabel order_status_logs untuk mencatat riwayat lengkap transisi status pesanan dan aktor pengubahnya.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->enum('to_status', [
                'pending_payment', 'awaiting_verification', 'paid', 'processing',
                'shipped', 'completed', 'disputed', 'cancelled', 'refunded',
            ]);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at'], 'idx_order_status_logs_order_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
