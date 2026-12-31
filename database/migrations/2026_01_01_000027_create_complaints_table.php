<?php

/**
 * Tujuan: Membuat tabel complaints untuk menangani tiket komplain/retur pesanan dan mediasi oleh Admin Platform.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique('uq_complaints_order')->constrained('orders')->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 100);
            $table->text('description');
            $table->string('evidence_path', 255)->nullable();
            $table->text('seller_response')->nullable();
            $table->string('seller_evidence', 255)->nullable();
            $table->enum('status', ['open', 'under_review', 'resolved_refund', 'resolved_seller'])->default('open');
            $table->text('admin_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_complaints_status_date');
            $table->index(['status', 'resolved_at'], 'idx_complaints_status_res');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
