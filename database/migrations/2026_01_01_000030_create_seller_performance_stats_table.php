<?php

/**
 * Tujuan: Membuat tabel summary seller_performance_stats untuk metrik kinerja bulanan toko UMKM (RPT-01, RPT-11, RPT-12).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_performance_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->integer('total_orders')->default(0);
            $table->integer('completed_orders')->default(0);
            $table->integer('cancelled_orders')->default(0);
            $table->integer('disputed_orders')->default(0);
            $table->decimal('gross_revenue', 15, 2)->default(0.00);
            $table->decimal('net_revenue', 15, 2)->default(0.00);
            $table->decimal('avg_rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->default(0);
            $table->timestamps();

            $table->unique(['store_id', 'year', 'month'], 'uq_seller_perf_store_period');
            $table->index(['year', 'month', 'gross_revenue'], 'idx_seller_perf_period_rev');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_performance_stats');
    }
};
