<?php

/**
 * Tujuan: Policy otorisasi untuk akses, unggah bukti transfer, dan verifikasi pembayaran manual.
 */

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Admin dapat melihat seluruh daftar pembayaran; Buyer hanya miliknya melalui query terfilter.
     */
    public function viewAnyAdmin(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewAnyBuyer(User $user): bool
    {
        return $user->isBuyer();
    }

    /**
     * Admin dapat melihat semua pembayaran; Buyer hanya dapat melihat pembayaran grup pesanannya sendiri.
     */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isBuyer()) {
            return $this->belongsToBuyer($user, $payment);
        }

        return false;
    }

    /**
     * Buyer hanya dapat mengunggah bukti transfer untuk pembayaran manual miliknya yang berstatus pending dan belum memiliki bukti.
     */
    public function uploadProof(User $user, Payment $payment): bool
    {
        return $user->isBuyer()
            && $this->belongsToBuyer($user, $payment)
            && $payment->method === 'manual_transfer'
            && $payment->status === 'pending'
            && $payment->proof_image === null;
    }

    /**
     * Hanya Admin yang dapat memverifikasi pembayaran manual berstatus pending.
     */
    public function verify(User $user, Payment $payment): bool
    {
        return $user->isAdmin()
            && $payment->method === 'manual_transfer'
            && $payment->status === 'pending';
    }

    /**
     * Hanya Admin yang dapat menolak pembayaran manual berstatus pending.
     */
    public function reject(User $user, Payment $payment): bool
    {
        return $user->isAdmin()
            && $payment->method === 'manual_transfer'
            && $payment->status === 'pending';
    }

    private function belongsToBuyer(User $user, Payment $payment): bool
    {
        return $payment->orders()->where('buyer_id', $user->id)->exists();
    }
}
