<?php

/**
 * Tujuan: Model Eloquent untuk tabel summary monthly_sales_summaries (rekap penjualan bulanan per toko).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlySalesSummary extends Model
{
    protected $fillable = [
        'store_id',
        'year',
        'month',
        'total_orders',
        'total_items_sold',
        'gross_sales',
        'total_discount',
        'total_shipping',
        'total_platform_fee',
        'net_revenue',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'total_orders' => 'integer',
        'total_items_sold' => 'integer',
        'gross_sales' => 'decimal:2',
        'total_discount' => 'decimal:2',
        'total_shipping' => 'decimal:2',
        'total_platform_fee' => 'decimal:2',
        'net_revenue' => 'decimal:2',
    ];

    /**
     * Relasi toko pemilik rekap penjualan bulanan.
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
