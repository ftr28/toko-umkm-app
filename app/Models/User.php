<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'avatar',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    /**
     * Memeriksa apakah pengguna memiliki peran admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Memeriksa apakah pengguna memiliki peran seller (penjual UMKM).
     */
    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    /**
     * Memeriksa apakah pengguna memiliki peran buyer (pembeli).
     */
    public function isBuyer(): bool
    {
        return $this->role === 'buyer';
    }

    /**
     * Mengembalikan nama route dashboard sesuai peran pengguna.
     */
    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            'admin' => 'admin.dashboard',
            'seller' => 'seller.dashboard',
            default => 'buyer.dashboard',
        };
    }

    /**
     * Relasi toko UMKM milik pengguna (satu seller maksimal satu toko).
     */
    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    /**
     * Relasi daftar alamat pengiriman milik pengguna.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    /**
     * Relasi keranjang belanja aktif milik pembeli.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Relasi daftar pesanan yang dibuat sebagai pembeli.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /**
     * Relasi daftar ulasan produk yang ditulis oleh pembeli.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'buyer_id');
    }

    /**
     * Relasi tiket komplain yang diajukan oleh pembeli.
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'buyer_id');
    }

    /**
     * Relasi tiket komplain yang diselesaikan oleh admin ini.
     */
    public function resolvedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'resolved_by');
    }

    /**
     * Relasi pengajuan pencairan saldo yang diproses oleh admin ini.
     */
    public function processedWithdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'processed_by');
    }

    /**
     * Relasi notifikasi sistem milik pengguna.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Relasi log aktivitas moderasi yang dicatat oleh admin.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'admin_id');
    }

    /**
     * Relasi sesi aktif milik pengguna.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    /**
     * Relasi mutasi stok yang dibuat oleh pengguna.
     */
    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class, 'created_by');
    }

    /**
     * Relasi riwayat perubahan status pesanan yang dilakukan oleh pengguna.
     */
    public function orderStatusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class, 'changed_by');
    }

    /**
     * Scope pengguna dengan status aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pengguna berdasarkan peran (admin, seller, buyer).
     */
    public function scopeRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }
}
