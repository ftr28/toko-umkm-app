<?php

/**
 * Tujuan: Membuat tabel withdrawals untuk mencatat pengajuan pencairan saldo toko UMKM dan verifikasi Admin.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('bank_name', 100);
            $table->string('bank_account_number', 50);
            $table->string('bank_account_name', 255);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('proof_image', 255)->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status'], 'idx_withdrawals_store_status');
            $table->index(['status', 'processed_at'], 'idx_withdrawals_status_proc');
            $table->index('created_at', 'idx_withdrawals_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
