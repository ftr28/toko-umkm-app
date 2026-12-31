<?php

/**
 * Tujuan: Model Eloquent untuk tabel master couriers (ekspedisi pengiriman).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Courier extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi layanan pengiriman milik kurir ini.
     */
    public function services(): HasMany
    {
        return $this->hasMany(CourierService::class);
    }

    /**
     * Scope kurir yang berstatus aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
