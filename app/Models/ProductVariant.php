<?php

/**
 * Tujuan: Model Eloquent untuk tabel product_variants yang menyimpan variasi produk (ukuran/warna).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'price',
        'stock',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
    ];

    /**
     * Relasi produk induk dari varian ini.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi riwayat mutasi stok untuk varian ini.
     */
    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class, 'variant_id');
    }

    /**
     * Relasi item keranjang yang memilih varian ini.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'variant_id');
    }

    /**
     * Relasi item pesanan yang menggunakan varian ini.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    /**
     * Relasi statistik penjualan untuk varian ini.
     */
    public function salesStats(): HasMany
    {
        return $this->hasMany(ProductSalesStat::class, 'variant_id');
    }
}
