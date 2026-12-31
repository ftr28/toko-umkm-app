<?php

/**
 * Tujuan: Model Eloquent untuk tabel payments (pembayaran gabungan berdasarkan payment_group_code).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_group_code',
        'method',
        'channel',
        'amount',
        'status',
        'proof_image',
        'gateway_reference',
        'payload_json',
        'admin_note',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload_json' => 'array',
        'paid_at' => 'datetime',
    ];

    /**
     * Relasi seluruh pesanan yang tergabung dalam grup pembayaran ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'payment_group_code', 'payment_group_code');
    }

    /**
     * Scope pembayaran transfer manual yang menunggu verifikasi admin.
     */
    public function scopePendingManualVerification(Builder $query): Builder
    {
        return $query->where('method', 'manual_transfer')->where('status', 'pending');
    }

    /**
     * Scope pembayaran berdasarkan status.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Memeriksa apakah pembayaran telah lunas.
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
