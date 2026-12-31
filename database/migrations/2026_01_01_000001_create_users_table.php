<?php

/**
 * Tujuan: Membuat tabel users untuk menyimpan akun pengguna platform TokoKita (admin, seller, buyer).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('email', 255)->unique('uq_users_email');
            $table->string('password', 255);
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['admin', 'seller', 'buyer'])->default('buyer');
            $table->string('avatar', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['role', 'is_active'], 'idx_users_role_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
