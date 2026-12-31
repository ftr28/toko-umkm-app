<?php

/**
 * Tujuan: Membuat tabel stores untuk menyimpan profil toko UMKM, status verifikasi, dan saldo toko.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('uq_stores_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 255);
            $table->string('slug', 255)->unique('uq_stores_slug');
            $table->string('business_category', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('banner', 255)->nullable();
            $table->string('phone', 20);
            $table->string('operating_hours', 100)->nullable();
            $table->unsignedInteger('province_id');
            $table->unsignedInteger('city_id');
            $table->text('address');
            $table->string('bank_name', 100);
            $table->string('bank_account_number', 50);
            $table->string('bank_account_name', 255);
            $table->string('verification_doc', 255)->nullable();
            $table->enum('status', ['pending', 'active', 'rejected', 'suspended'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_open')->default(true);
            $table->decimal('balance', 15, 2)->default(0.00);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_open'], 'idx_stores_status_open');
            $table->index('city_id', 'idx_stores_city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
