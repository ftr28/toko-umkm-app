<?php

/**
 * Tujuan: Controller read-only untuk menampilkan ringkasan statistik platform pada Dashboard Admin.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan metrik keseluruhan platform TokoKita untuk Admin.
     */
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_sellers' => User::role('seller')->count(),
            'total_buyers' => User::role('buyer')->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'total_stores' => Store::count(),
            'active_stores' => Store::active()->count(),
            'pending_stores' => Store::byStatus('pending')->count(),
            'total_products' => Product::count(),
            'low_stock_products' => Product::lowStock()->count(),
            'total_orders' => Order::count(),
            'pending_payment_orders' => Order::filterByStatus('pending_payment')->count(),
            'awaiting_verification_orders' => Order::filterByStatus('awaiting_verification')->count(),
            'completed_orders' => Order::completed()->count(),
            'total_payments' => Payment::count(),
            'pending_manual_payments' => Payment::pendingManualVerification()->count(),
            'unresolved_complaints' => Complaint::unresolved()->count(),
            'pending_withdrawals' => Withdrawal::pending()->count(),
        ];

        $recentOrders = Order::with(['buyer:id,name', 'store:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }
}
