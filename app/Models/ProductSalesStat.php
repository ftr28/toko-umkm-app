<?php

/**
 * Tujuan: Model Eloquent untuk tabel summary product_sales_stats (statistik penjualan produk dan varian bulanan).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSalesStat extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'variant_id',
        'variant_key',
        'year',
        'month',
        'quantity_sold',
        'total_revenue',
        'order_count',
        'last_sold_at',
    ];

    protected $casts = [
        'variant_key' => 'integer',
        'year' => 'integer',
        'month' => 'integer',
        'quantity_sold' => 'integer',
        'total_revenue' => 'decimal:2',
        'order_count' => 'integer',
        'last_sold_at' => 'datetime',
    ];

    /**
     * Relasi toko pemilik produk.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi produk terkait statistik.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi varian produk terkait statistik (opsional).
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Scope filter berdasarkan tahun dan bulan laporan.
     */
    public function scopePeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->where('year', $year)->where('month', $month);
    }
}
