<?php

/**
 * Tujuan: Model Eloquent untuk tabel summary seller_performance_stats (metrik kinerja bulanan toko UMKM).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerPerformanceStat extends Model
{
    protected $fillable = [
        'store_id',
        'year',
        'month',
        'total_orders',
        'completed_orders',
        'cancelled_orders',
        'disputed_orders',
        'gross_revenue',
        'net_revenue',
        'avg_rating',
        'total_reviews',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'total_orders' => 'integer',
        'completed_orders' => 'integer',
        'cancelled_orders' => 'integer',
        'disputed_orders' => 'integer',
        'gross_revenue' => 'decimal:2',
        'net_revenue' => 'decimal:2',
        'avg_rating' => 'decimal:2',
        'total_reviews' => 'integer',
    ];

    /**
     * Relasi toko pemilik statistik kinerja.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Scope filter berdasarkan tahun dan bulan laporan.
     */
    public function scopePeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->where('year', $year)->where('month', $month);
    }
}
