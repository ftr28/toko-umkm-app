<?php

/**
 * Tujuan: Model Eloquent untuk tabel complaints (tiket komplain/retur pesanan dan mediasi admin).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'buyer_id',
        'reason',
        'description',
        'evidence_path',
        'seller_response',
        'seller_evidence',
        'status',
        'admin_note',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    /**
     * Relasi pesanan yang dikomplain.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi pembeli pengaju komplain.
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Relasi admin yang menyelesaikan mediasi komplain (opsional).
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Scope tiket komplain milik toko tertentu.
     */
    public function scopeForStore(Builder $query, int $storeId): Builder
    {
        return $query->whereHas('order', function (Builder $orderQuery) use ($storeId) {
            $orderQuery->where('store_id', $storeId);
        });
    }

    /**
     * Scope tiket komplain yang belum selesai ditangani.
     */
    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'under_review']);
    }

    /**
     * Memeriksa apakah tiket komplain sudah selesai diputuskan admin.
     */
    public function isResolved(): bool
    {
        return in_array($this->status, ['resolved_refund', 'resolved_seller'], true);
    }
}
