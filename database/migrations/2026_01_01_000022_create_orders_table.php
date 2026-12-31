<?php

/**
 * Tujuan: Membuat tabel orders untuk menyimpan pesanan per toko hasil split-order checkout beserta snapshot pengiriman.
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
            // Menggunakan index (bukan hard FK) agar order dapat dibuat pada UC-11 sebelum payment dibuat di UC-16/UC-17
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
