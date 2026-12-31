<?php

/**
 * Tujuan: Model Eloquent untuk tabel user_addresses yang menyimpan alamat pengiriman milik pembeli.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'province_id',
        'city_id',
        'district',
        'postal_code',
        'address_detail',
        'is_default',
    ];

    protected $casts = [
        'province_id' => 'integer',
        'city_id' => 'integer',
        'is_default' => 'boolean',
    ];

    /**
     * Relasi pemilik alamat pengiriman.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope alamat utama (default) milik pengguna.
     */
    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
