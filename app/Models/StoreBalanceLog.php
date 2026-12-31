<?php

/**
 * Tujuan: Model Eloquent untuk tabel store_balance_logs (buku besar mutasi saldo toko append-only).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreBalanceLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'store_id',
        'order_id',
        'withdrawal_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'created_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi toko pemilik mutasi saldo.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Relasi pesanan sumber kredit/refund (opsional).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi pengajuan pencairan sumber debit (opsional).
     */
    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }

    /**
     * Scope mutasi saldo berdasarkan jenis (credit atau debit).
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
