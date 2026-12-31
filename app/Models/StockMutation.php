<?php

/**
 * Tujuan: Model Eloquent untuk tabel buku besar mutasi stok (stock_mutations) yang bersifat append-only.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMutation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'variant_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
        'reference_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi produk terkait mutasi stok.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi varian produk terkait mutasi stok (opsional).
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Relasi pengguna pencatat mutasi stok.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope mutasi stok milik toko tertentu.
     */
    public function scopeForStore(Builder $query, int $storeId): Builder
    {
        return $query->whereHas('product', function (Builder $productQuery) use ($storeId) {
            $productQuery->where('store_id', $storeId);
        });
    }
}
