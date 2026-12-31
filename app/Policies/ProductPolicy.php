<?php

/**
 * Tujuan: Policy otorisasi untuk memastikan hanya Seller pemilik toko yang dapat mengelola produknya.
 */

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Seller yang memiliki toko dapat melihat daftar produk tokonya.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSeller() && $user->store !== null;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat melihat detail manajemen produk ini.
     */
    public function view(User $user, Product $product): bool
    {
        return $user->isSeller()
            && $user->store !== null
            && $product->store_id === $user->store->id;
    }

    /**
     * Hanya Seller yang sudah memiliki toko yang dapat menambahkan produk baru.
     */
    public function create(User $user): bool
    {
        return $user->isSeller() && $user->store !== null;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat memperbarui produk ini.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->isSeller()
            && $user->store !== null
            && $product->store_id === $user->store->id;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat menyesuaikan stok produk ini.
     */
    public function adjustStock(User $user, Product $product): bool
    {
        return $user->isSeller()
            && $user->store !== null
            && $product->store_id === $user->store->id;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat menghapus (soft delete) produk ini.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isSeller()
            && $user->store !== null
            && $product->store_id === $user->store->id;
    }
}
