<?php

/**
 * Tujuan: Controller read-only untuk menampilkan ringkasan aktivitas belanja milik Buyer yang sedang login.
 */

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan statistik pesanan, keranjang, alamat, dan notifikasi milik Buyer terautentikasi.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $cart = $user->cart;

        $stats = [
            'total_orders' => $user->orders()->count(),
            'ongoing_orders' => $user->orders()->whereIn('status', [
                'pending_payment',
                'awaiting_verification',
                'paid',
                'processing',
                'shipped',
                'disputed',
            ])->count(),
            'completed_orders' => $user->orders()->completed()->count(),
            'cart_items_count' => $cart ? $cart->totalQuantity() : 0,
            'saved_addresses_count' => $user->addresses()->count(),
            'unread_notifications_count' => $user->notifications()->unread()->count(),
        ];

        $recentOrders = $user->orders()
            ->with(['store:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        return view('buyer.dashboard', compact('stats', 'recentOrders'));
    }
}
