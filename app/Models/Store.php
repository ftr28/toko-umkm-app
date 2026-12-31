<?php

/**
 * Tujuan: Model Eloquent untuk tabel stores yang mengelola profil toko UMKM, status verifikasi, dan saldo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'business_category',
        'description',
        'logo',
        'banner',
        'phone',
        'operating_hours',
        'province_id',
        'city_id',
        'address',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'verification_doc',
        'status',
        'rejection_reason',
        'is_open',
        'balance',
        'verified_at',
    ];

    protected $casts = [
        'province_id' => 'integer',
        'city_id' => 'integer',
        'is_open' => 'boolean',
        'balance' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    /**
     * Relasi pemilik toko UMKM.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi etalase/kategori internal toko.
     */
    public function storeCategories(): HasMany
    {
        return $this->hasMany(StoreCategory::class);
    }

    /**
     * Relasi daftar produk milik toko.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Relasi voucher diskon milik toko.
     */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    /**
     * Relasi seluruh pesanan yang masuk ke toko.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Relasi riwayat mutasi buku besar saldo toko.
     */
    public function balanceLogs(): HasMany
    {
        return $this->hasMany(StoreBalanceLog::class);
    }

    /**
     * Relasi pengajuan pencairan saldo toko.
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /**
     * Relasi ringkasan penjualan bulanan toko.
     */
    public function monthlySalesSummaries(): HasMany
    {
        return $this->hasMany(MonthlySalesSummary::class);
    }

    /**
     * Relasi statistik penjualan produk toko.
     */
    public function productSalesStats(): HasMany
    {
        return $this->hasMany(ProductSalesStat::class);
    }

    /**
     * Relasi metrik kinerja bulanan toko.
     */
    public function performanceStats(): HasMany
    {
        return $this->hasMany(SellerPerformanceStat::class);
    }

    /**
     * Scope toko berstatus aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope toko aktif yang sedang buka menerima pesanan.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('is_open', true);
    }

    /**
     * Scope toko berdasarkan status verifikasi.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Memeriksa apakah toko aktif dan dapat bertransaksi.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Memeriksa apakah toko dapat menerima pesanan saat ini.
     */
    public function isAcceptingOrders(): bool
    {
        return $this->status === 'active' && $this->is_open;
    }
}
