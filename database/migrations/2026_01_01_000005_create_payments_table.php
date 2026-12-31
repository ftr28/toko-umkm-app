<?php

/**
 * Tujuan: Membuat tabel payments untuk transaksi pembayaran gabungan (payment_group_code) via gateway atau transfer manual.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_group_code', 64)->unique('uq_payments_group_code');
            $table->enum('method', ['gateway', 'manual_transfer']);
            $table->string('channel', 50)->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['pending', 'paid', 'failed', 'expired', 'refunded'])->default('pending');
            $table->string('proof_image', 255)->nullable();
            $table->string('gateway_reference', 150)->nullable();
            $table->json('payload_json')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['method', 'status'], 'idx_payments_method_status');
            $table->index(['status', 'paid_at'], 'idx_payments_status_paid');
            $table->index('gateway_reference', 'idx_payments_gateway_ref');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
