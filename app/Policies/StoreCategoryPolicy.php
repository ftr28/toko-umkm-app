<?php

/**
 * Tujuan: Policy otorisasi untuk pengelolaan etalase internal toko (StoreCategory) oleh pemilik toko.
 */

namespace App\Policies;

use App\Models\StoreCategory;
use App\Models\User;

class StoreCategoryPolicy
{
    /**
     * Seller yang memiliki toko dapat melihat daftar kategori tokonya.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSeller() && $user->store !== null;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat melihat detail kategori toko.
     */
    public function view(User $user, StoreCategory $storeCategory): bool
    {
        return $user->isSeller() && $user->store !== null && $storeCategory->store_id === $user->store->id;
    }

    /**
     * Hanya Seller yang sudah memiliki toko yang dapat menambah kategori toko.
     */
    public function create(User $user): bool
    {
        return $user->isSeller() && $user->store !== null;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat mengubah kategori tokonya.
     */
    public function update(User $user, StoreCategory $storeCategory): bool
    {
        return $user->isSeller() && $user->store !== null && $storeCategory->store_id === $user->store->id;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat menghapus kategori tokonya.
     */
    public function delete(User $user, StoreCategory $storeCategory): bool
    {
        return $user->isSeller() && $user->store !== null && $storeCategory->store_id === $user->store->id;
    }
}
