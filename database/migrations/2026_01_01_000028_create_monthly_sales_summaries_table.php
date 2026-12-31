<?php

/**
 * Tujuan: Membuat tabel summary monthly_sales_summaries untuk rekap penjualan bulanan per toko (RPT-01, RPT-02, RPT-11).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_sales_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->integer('total_orders')->default(0);
            $table->integer('total_items_sold')->default(0);
            $table->decimal('gross_sales', 15, 2)->default(0.00);
            $table->decimal('total_discount', 15, 2)->default(0.00);
            $table->decimal('total_shipping', 15, 2)->default(0.00);
            $table->decimal('total_platform_fee', 15, 2)->default(0.00);
            $table->decimal('net_revenue', 15, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['store_id', 'year', 'month'], 'uq_monthly_sales_store_period');
            $table->index(['year', 'month'], 'idx_monthly_sales_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_sales_summaries');
    }
};
