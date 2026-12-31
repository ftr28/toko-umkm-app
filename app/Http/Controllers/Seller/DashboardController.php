<?php

/**
 * Tujuan: Controller read-only untuk menampilkan ringkasan operasional toko milik Seller yang sedang login.
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan toko, produk, pesanan, dan saldo khusus milik Seller terautentikasi.
     */
    public function index(Request $request): View
    {
        $store = $request->user()->store;

        if (! $store) {
            return view('seller.dashboard', [
                'store' => null,
                'stats' => [
                    'total_products' => 0,
                    'active_products' => 0,
                    'low_stock_products' => 0,
                    'total_orders' => 0,
                    'orders_to_process' => 0,
                    'completed_orders' => 0,
                    'store_balance' => 0,
                    'pending_withdrawals' => 0,
                ],
                'recentOrders' => collect(),
            ]);
        }

        $stats = [
            'total_products' => $store->products()->count(),
            'active_products' => $store->products()->where('is_active', true)->count(),
            'low_stock_products' => $store->products()->lowStock()->count(),
            'total_orders' => $store->orders()->count(),
            'orders_to_process' => $store->orders()->whereIn('status', ['paid', 'processing'])->count(),
            'completed_orders' => $store->orders()->completed()->count(),
            'store_balance' => (float) $store->balance,
            'pending_withdrawals' => $store->withdrawals()->pending()->count(),
        ];

        $recentOrders = $store->orders()
            ->with(['buyer:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        return view('seller.dashboard', compact('store', 'stats', 'recentOrders'));
    }
}
