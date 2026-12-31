<?php

/**
 * Tujuan: Policy otorisasi untuk akses dan pengelolaan model Store berdasarkan peran dan kepemilikan.
 */

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    /**
     * Hanya Admin yang dapat melihat daftar seluruh toko platform.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admin dapat melihat semua toko; Seller hanya dapat melihat tokonya sendiri.
     */
    public function view(User $user, Store $store): bool
    {
        return $user->isAdmin() || ($user->isSeller() && $store->user_id === $user->id);
    }

    /**
     * Hanya Seller yang belum memiliki toko yang dapat mendaftarkan toko baru.
     */
    public function create(User $user): bool
    {
        return $user->isSeller() && ! $user->store()->withTrashed()->exists();
    }

    /**
     * Hanya Seller pemilik toko yang dapat memperbarui profil tokonya sendiri.
     */
    public function update(User $user, Store $store): bool
    {
        return $user->isSeller() && $store->user_id === $user->id;
    }

    /**
     * Hanya Admin yang dapat memperbarui status verifikasi toko.
     */
    public function manageStatus(User $user, Store $store): bool
    {
        return $user->isAdmin();
    }
}
