<?php

/**
 * Tujuan: Model Eloquent untuk tabel master shipping_rates (tarif ongkos kirim per kota dan fallback provinsi).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier_service_id',
        'origin_province_id',
        'destination_province_id',
        'origin_city_id',
        'destination_city_id',
        'price_per_kg',
        'etd_days',
        'is_default',
    ];

    protected $casts = [
        'origin_province_id' => 'integer',
        'destination_province_id' => 'integer',
        'origin_city_id' => 'integer',
        'destination_city_id' => 'integer',
        'price_per_kg' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    /**
     * Relasi layanan kurir pemilik tarif ini.
     */
    public function courierService(): BelongsTo
    {
        return $this->belongsTo(CourierService::class);
    }

    /**
     * Scope tarif fallback default.
     */
    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
