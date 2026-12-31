<?php

/**
 * Tujuan: Model Eloquent untuk tabel password_reset_tokens yang menyimpan token reset kata sandi.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetToken extends Model
{
    protected $table = 'password_reset_tokens';

    protected $primaryKey = 'email';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'token',
        'created_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
