<?php

/**
 * Tujuan: Model Eloquent untuk tabel store_categories (etalase internal milik masing-masing toko).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'name',
        'slug',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Relasi toko pemilik etalase internal.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi daftar produk yang tergabung dalam etalase ini.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
