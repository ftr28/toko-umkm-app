<?php

/**
 * Tujuan: Policy otorisasi untuk manajemen pengguna (User) oleh Admin Platform.
 */

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Hanya Admin aktif yang dapat melihat daftar seluruh pengguna.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Hanya Admin aktif yang dapat melihat detail pengguna.
     */
    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Hanya Admin aktif yang dapat menambahkan pengguna baru.
     */
    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Hanya Admin aktif yang dapat memperbarui profil dasar pengguna.
     */
    public function update(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Admin dapat mengubah status pengguna lain, tetapi tidak boleh menonaktifkan dirinya sendiri.
     */
    public function updateStatus(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }

    /**
     * Admin dapat mengubah role pengguna lain, tetapi tidak boleh mengubah role dirinya sendiri.
     */
    public function updateRole(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }
}
