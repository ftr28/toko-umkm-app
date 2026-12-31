<?php

/**
 * Tujuan: Membuat tabel user_addresses untuk menyimpan daftar alamat pengiriman milik pembeli.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 50);
            $table->string('recipient_name', 255);
            $table->string('phone', 20);
            $table->unsignedInteger('province_id');
            $table->unsignedInteger('city_id');
            $table->string('district', 100);
            $table->string('postal_code', 10);
            $table->text('address_detail');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default'], 'idx_user_addresses_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
