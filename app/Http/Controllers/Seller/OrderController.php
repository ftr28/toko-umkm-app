<?php

/**
 * Tujuan: Controller manajemen pesanan masuk milik Seller (daftar, detail, dan pembaruan status operasional).
 */

namespace App\Http\Controllers\Seller;

use App\Exports\RekapPenjualanExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    /**
     * Daftar seluruh nilai enum status pesanan sesuai migration aktual.
     */
    private const ALL_STATUSES = [
        'pending_payment', 'awaiting_verification', 'paid', 'processing',
        'shipped', 'completed', 'disputed', 'cancelled', 'refunded',
    ];

    /**
     * Menampilkan daftar pesanan yang masuk ke toko milik Seller dengan pencarian, filter status, dan pagination.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Daftarkan toko terlebih dahulu sebelum melihat pesanan.');
        }

        $this->authorize('viewAnySeller', Order::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $orders = $store->orders()
            ->with(['buyer:id,name,email', 'items:id,order_id,quantity'])
            ->when($search !== '', fn ($query) => $query->where('order_number', 'like', "%{$search}%"))
            ->when(in_array($status, self::ALL_STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = self::ALL_STATUSES;

        return view('seller.orders.index', compact('store', 'orders', 'statuses', 'search', 'status', 'dateFrom', 'dateTo'));
    }

    /**
     * Menampilkan detail pesanan milik toko Seller beserta item, pembayaran, dan riwayat status.
     */
    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'buyer:id,name,email,phone',
            'store:id,name',
            'payment:id,payment_group_code,method,channel,amount,status,paid_at',
            'items.product:id,name,slug',
            'statusLogs' => fn ($query) => $query->with('changer:id,name')->latest('created_at')->orderByDesc('id'),
        ]);

        $allowedNextStatuses = UpdateOrderStatusRequest::ALLOWED_TRANSITIONS[$order->status] ?? [];

        return view('seller.orders.show', compact('order', 'allowedNextStatuses'));
    }

    /**
     * Memperbarui status pesanan milik Seller secara atomik, mencatat status log, dan mengembalikan stok jika dibatalkan.
     */
    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order
    ): RedirectResponse {
        $this->authorize('updateStatus', $order);

        $user = $request->user();

        app(OrderService::class)->updateSellerOrderStatus(
            $order,
            $request->validated(),
            $user->id,
            $user->role
        );

        return redirect()
            ->route('seller.orders.show', $order)
            ->with(
                'success',
                "Status pesanan berhasil diperbarui menjadi '{$request->validated()['status']}'."
            );
    }

    /**
     * Mengunduh dokumen Surat Jalan pesanan milik Seller.
     */
    public function deliveryNote(Order $order)
    {
        $this->authorize('view', $order);

        $order->load([
            'buyer',
            'store',
            'items',
        ]);

        $pdf = Pdf::loadView(
            'seller.orders.delivery-note',
            compact('order')
        )->setPaper('a4', 'portrait');

        $safeOrderNumber = str_replace(
            ['/', '\\'],
            '-',
            $order->order_number
        );

        return $pdf->download(
            'Surat-Jalan-'.$safeOrderNumber.'.pdf'
        );
    }

    /**
     * Mengunduh rekap penjualan dalam format Excel.
     */
    public function exportSales(Request $request)
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Toko tidak ditemukan.');
        }

        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        return Excel::download(
            new RekapPenjualanExport($store->id, $dateFrom, $dateTo),
            'Rekap-Penjualan-'.now()->format('Y-m-d').'.xlsx'
        );
    }
    /**
     * Mengembalikan stok produk/varian tepat satu kali saat pesanan dibatalkan.
     */
}
