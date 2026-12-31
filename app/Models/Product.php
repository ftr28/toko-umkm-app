<?php

/**
 * Tujuan: Model Eloquent untuk tabel products yang menyimpan katalog produk UMKM, harga, stok, dan metrik performa.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'category_id',
        'store_category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'discount_price',
        'stock',
        'min_stock',
        'weight_gram',
        'has_variants',
        'is_active',
        'sold_count',
        'rating_avg',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'weight_gram' => 'integer',
        'has_variants' => 'boolean',
        'is_active' => 'boolean',
        'sold_count' => 'integer',
        'rating_avg' => 'decimal:2',
    ];

    /**
     * Relasi toko pemilik produk.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi kategori global produk.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relasi etalase/kategori internal toko.
     */
    public function storeCategory(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class);
    }

    /**
     * Relasi galeri foto produk.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * Relasi foto utama produk.
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /**
     * Relasi varian produk (ukuran/warna).
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Relasi riwayat mutasi stok produk.
     */
    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    /**
     * Relasi item keranjang yang merujuk ke produk ini.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Relasi item pesanan yang memuat produk ini.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Relasi daftar ulasan pembeli untuk produk ini.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Relasi statistik penjualan produk bulanan.
     */
    public function salesStats(): HasMany
    {
        return $this->hasMany(ProductSalesStat::class);
    }

    /**
     * Scope produk aktif dari toko yang aktif dan sedang buka.
     */
    public function scopeActiveFromOpenStores(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('store', function (Builder $storeQuery) {
                $storeQuery->where('status', 'active')->where('is_open', true);
            });
    }

    /**
     * Scope produk terlaris berdasarkan jumlah terjual dan rating.
     */
    public function scopeBestSellers(Builder $query): Builder
    {
        return $query->orderByDesc('sold_count')->orderByDesc('rating_avg');
    }

    /**
     * Scope produk dengan stok menipis (kurang dari atau sama dengan min_stock).
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    /**
     * Scope filter pencarian produk katalog berdasarkan kata kunci, kategori, toko, atau rentang harga.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->when($filters['category_id'] ?? null, function (Builder $q, int|string $categoryId) {
                $q->where('category_id', $categoryId);
            })
            ->when($filters['store_id'] ?? null, function (Builder $q, int|string $storeId) {
                $q->where('store_id', $storeId);
            })
            ->when($filters['min_price'] ?? null, function (Builder $q, float|int|string $minPrice) {
                $q->where('price', '>=', $minPrice);
            })
            ->when($filters['max_price'] ?? null, function (Builder $q, float|int|string $maxPrice) {
                $q->where('price', '<=', $maxPrice);
            });
    }

    /**
     * Mengembalikan harga efektif produk (memakai discount_price jika tersedia dan lebih kecil).
     */
    public function effectivePrice(): string
    {
        if ($this->discount_price !== null && (float) $this->discount_price < (float) $this->price) {
            return (string) $this->discount_price;
        }

        return (string) $this->price;
    }

    /**
     * Memeriksa apakah stok produk berada di bawah atau sama dengan batas minimum.
     */
    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }
}
