<?php

/**
 * Tujuan: Policy otorisasi untuk akses dan perubahan status pesanan berdasarkan peran dan kepemilikan.
 */

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Seller yang memiliki toko dapat melihat daftar pesanan tokonya.
     */
    public function viewAnySeller(User $user): bool
    {
        return $user->isSeller() && $user->store !== null;
    }

    /**
     * Buyer dapat melihat daftar pesanannya sendiri.
     */
    public function viewAnyBuyer(User $user): bool
    {
        return $user->isBuyer();
    }

    /**
     * Seller hanya dapat melihat pesanan milik tokonya; Buyer hanya dapat melihat pesanan miliknya sendiri.
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->isSeller()) {
            return $user->store !== null && $order->store_id === $user->store->id;
        }

        if ($user->isBuyer()) {
            return $order->buyer_id === $user->id;
        }

        return false;
    }

    /**
     * Hanya Seller pemilik toko terkait yang dapat memperbarui status operasional pesanan.
     */
    public function updateStatus(User $user, Order $order): bool
    {
        return $user->isSeller()
            && $user->store !== null
            && $order->store_id === $user->store->id;
    }

    /**
     * Buyer hanya dapat membatalkan pesanan miliknya sendiri ketika berstatus pending_payment.
     */
    public function cancelAsBuyer(User $user, Order $order): bool
    {
        return $user->isBuyer()
            && $order->buyer_id === $user->id
            && $order->status === 'pending_payment';
    }

    /**
     * Buyer hanya dapat mengonfirmasi penerimaan pesanan miliknya sendiri ketika berstatus shipped.
     */
    public function confirmReceived(User $user, Order $order): bool
    {
        return $user->isBuyer()
            && $order->buyer_id === $user->id
            && $order->status === 'shipped';
    }
}
