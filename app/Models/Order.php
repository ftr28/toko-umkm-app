<?php

/**
 * Tujuan: Model Eloquent untuk tabel orders (pesanan per toko hasil split-order checkout).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'payment_group_code',
        'buyer_id',
        'store_id',
        'voucher_id',
        'courier_service_id',
        'shipping_address_snapshot',
        'courier_name',
        'courier_service',
        'shipping_cost',
        'tracking_number',
        'subtotal',
        'discount_amount',
        'platform_fee',
        'total_amount',
        'status',
        'buyer_note',
        'cancel_reason',
        'paid_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'shipping_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /**
     * Relasi pembeli pemilik pesanan.
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Relasi toko penjual penerima pesanan.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi voucher diskon yang diterapkan pada pesanan (opsional).
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * Relasi layanan kurir pengiriman yang digunakan (opsional).
     */
    public function courierService(): BelongsTo
    {
        return $this->belongsTo(CourierService::class);
    }

    /**
     * Relasi transaksi pembayaran gabungan berdasarkan payment_group_code.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_group_code', 'payment_group_code');
    }

    /**
     * Relasi daftar item snapshot dalam pesanan.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Relasi riwayat transisi status pesanan.
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    /**
     * Relasi mutasi buku besar saldo toko terkait pesanan ini.
     */
    public function balanceLogs(): HasMany
    {
        return $this->hasMany(StoreBalanceLog::class);
    }

    /**
     * Relasi tiket komplain pada pesanan ini (maksimal satu komplain per pesanan).
     */
    public function complaint(): HasOne
    {
        return $this->hasOne(Complaint::class);
    }

    /**
     * Relasi daftar ulasan pembeli untuk item pesanan ini.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Scope filter pesanan berdasarkan status (opsional).
     */
    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status, fn (Builder $q, string $value) => $q->where('status', $value));
    }

    /**
     * Scope pesanan yang sudah selesai.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope pesanan milik toko tertentu.
     */
    public function scopeForStore(Builder $query, int $storeId): Builder
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Memeriksa apakah pesanan sudah selesai dan dapat diulas pembeli.
     */
    public function canBeReviewed(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Memeriksa apakah pesanan sudah dibayar (lunas).
     */
    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }
}
