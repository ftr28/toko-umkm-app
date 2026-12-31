<?php

/**
 * Tujuan: Model Eloquent untuk tabel order_items (line-item pesanan beserta snapshot harga dan berat).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'product_name_snapshot',
        'variant_name_snapshot',
        'price_snapshot',
        'weight_snapshot',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'price_snapshot' => 'decimal:2',
        'weight_snapshot' => 'integer',
        'quantity' => 'integer',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Relasi pesanan induk dari item ini.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi produk referensi (untuk histori katalog).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi varian produk referensi (opsional).
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Relasi ulasan pembeli untuk item pesanan ini (maksimal satu ulasan per item).
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
