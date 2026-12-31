<?php

/**
 * Tujuan: Model Eloquent untuk tabel reviews (rating, ulasan pembeli, foto, dan balasan penjual).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'order_item_id',
        'product_id',
        'buyer_id',
        'rating',
        'comment',
        'photo_path',
        'seller_reply',
        'replied_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'replied_at' => 'datetime',
    ];

    /**
     * Relasi pesanan terkait ulasan.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi item pesanan yang diulas.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Relasi produk yang menerima ulasan.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi pembeli penulis ulasan.
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Scope ulasan untuk produk milik toko tertentu.
     */
    public function scopeForStore(Builder $query, int $storeId): Builder
    {
        return $query->whereHas('product', function (Builder $productQuery) use ($storeId) {
            $productQuery->where('store_id', $storeId);
        });
    }

    /**
     * Memeriksa apakah penjual sudah membalas ulasan ini.
     */
    public function hasSellerReply(): bool
    {
        return $this->seller_reply !== null && $this->replied_at !== null;
    }
}
