<?php

/**
 * Tujuan: Membuat tabel master shipping_rates untuk matriks tarif ongkos kirim per kota dan fallback provinsi.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_service_id')->constrained('courier_services')->cascadeOnDelete();
            $table->unsignedInteger('origin_province_id')->nullable();
            $table->unsignedInteger('destination_province_id')->nullable();
            $table->unsignedInteger('origin_city_id')->nullable();
            $table->unsignedInteger('destination_city_id')->nullable();
            $table->decimal('price_per_kg', 12, 2);
            $table->string('etd_days', 20);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['courier_service_id', 'origin_city_id', 'destination_city_id'], 'idx_shipping_rates_city');
            $table->index(['courier_service_id', 'origin_province_id', 'destination_province_id'], 'idx_shipping_rates_province');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
