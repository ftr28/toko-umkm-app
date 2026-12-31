<?php

/**
 * Tujuan: Model Eloquent untuk tabel sessions Laravel guna memantau dan mencabut sesi aktif pengguna.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{
    protected $table = 'sessions';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ];

    protected $hidden = [
        'payload',
    ];

    protected $casts = [
        'last_activity' => 'integer',
    ];

    /**
     * Relasi pemilik sesi pengguna.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
