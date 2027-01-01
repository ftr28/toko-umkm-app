<?php

/**
 * Tujuan: Controller read-only untuk menampilkan ringkasan operasional toko milik Seller yang sedang login.
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // Grafik tren pendapatan 12 bulan terakhir
        $salesData = DB::table('orders')
            ->selectRaw("DATE_FORMAT(completed_at, '%Y-%m') as month, SUM(total_amount) as revenue")
            ->where('store_id', $store->id)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [
                now()->subMonths(11)->startOfMonth(),
                now()->endOfMonth(),
            ])
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        // Menyiapkan 12 bulan, termasuk bulan tanpa transaksi
        $salesChartLabels = [];
        $salesChartData = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $monthKey = $date->format('Y-m');

            $salesChartLabels[] = $date->translatedFormat('M Y');
            $salesChartData[] = (float) ($salesData[$monthKey]->revenue ?? 0);
        }

        // Grafik 10 produk terlaris
        $topProducts = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.store_id', $store->id)
            ->where('orders.status', 'completed')
            ->select('order_items.product_name_snapshot')
            ->selectRaw('SUM(order_items.quantity) as total_sold')
            ->groupBy('order_items.product_name_snapshot')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        $topProductsLabels = $topProducts->pluck('product_name_snapshot');
        $topProductsData = $topProducts->pluck('total_sold');

        $recentOrders = $store->orders()
            ->with(['buyer:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        return view('seller.dashboard', compact(
            'store',
            'stats',
            'recentOrders',
            'salesChartLabels',
            'salesChartData',
            'topProductsLabels',
            'topProductsData'
        ));
    }
}
