<?php

/**
 * Tujuan: Model Eloquent untuk tabel carts (keranjang belanja aktif milik pembeli).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
    ];

    /**
     * Relasi pemilik keranjang belanja.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi daftar item dalam keranjang belanja.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Relasi banyak-ke-banyak ke produk melalui tabel cart_items.
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'cart_items')
            ->withPivot(['id', 'variant_id', 'quantity'])
            ->withTimestamps();
    }

    /**
     * Menghitung total kuantitas seluruh item di keranjang.
     */
    public function totalQuantity(): int
    {
        return (int) $this->items()->sum('quantity');
    }
}
