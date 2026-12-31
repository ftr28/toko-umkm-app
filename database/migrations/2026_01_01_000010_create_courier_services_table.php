<?php

/**
 * Tujuan: Membuat tabel master courier_services untuk jenis layanan pengiriman milik masing-masing kurir.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained('couriers')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['courier_id', 'code'], 'uq_courier_services_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_services');
    }
};
