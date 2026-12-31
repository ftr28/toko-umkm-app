<?php

/**
 * Tujuan: Model Eloquent untuk tabel vouchers (kode promo diskon milik masing-masing toko UMKM).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'code',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'quota',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'quota' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi toko penerbit voucher.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi pesanan yang menggunakan voucher ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Scope voucher yang aktif, berada pada periode berlaku, dan kuotanya masih tersedia.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->whereColumn('used_count', '<', 'quota');
    }

    /**
     * Memeriksa apakah voucher masih berlaku dan kuota belum habis.
     */
    public function isUsable(): bool
    {
        $now = now();

        return $this->is_active
            && $this->starts_at <= $now
            && $this->ends_at >= $now
            && $this->used_count < $this->quota;
    }

    /**
     * Menghitung nominal diskon untuk subtotal tertentu (mengembalikan 0 jika tidak memenuhi syarat).
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal < (float) $this->min_purchase) {
            return 0.0;
        }

        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }
}
