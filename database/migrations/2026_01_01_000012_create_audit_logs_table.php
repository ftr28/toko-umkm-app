<?php

/**
 * Tujuan: Membuat tabel audit_logs untuk mencatat aktivitas moderasi Admin Platform.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 50);
            $table->string('target_type', 100);
            $table->unsignedBigInteger('target_id');
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['target_type', 'target_id'], 'idx_audit_logs_target');
            $table->index(['admin_id', 'created_at'], 'idx_audit_logs_admin_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
