<?php

/**
 * Tujuan: Controller manajemen pesanan milik Buyer (daftar, detail, pembatalan sebelum bayar, dan konfirmasi terima).
 */

namespace App\Http\Controllers\Buyer;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\CancelOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
     * Menampilkan daftar pesanan milik Buyer yang sedang login.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAnyBuyer', Order::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $orders = $request->user()->orders()
            ->with(['store:id,name', 'items:id,order_id,quantity'])
            ->when($search !== '', fn ($query) => $query->where('order_number', 'like', "%{$search}%"))
            ->when(in_array($status, self::ALL_STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = self::ALL_STATUSES;

        return view('buyer.orders.index', compact('orders', 'statuses', 'search', 'status'));
    }

    /**
     * Menampilkan detail pesanan milik Buyer beserta item, pembayaran, pengiriman, dan riwayat status.
     */
    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'store:id,name,phone',
            'payment:id,payment_group_code,method,channel,amount,status,paid_at',
            'items.product:id,name,slug',
            'statusLogs' => fn ($query) => $query->with('changer:id,name')->latest('created_at')->orderByDesc('id'),
        ]);

        return view('buyer.orders.show', compact('order'));
    }

    /**
     * Membatalkan pesanan milik Buyer (hanya saat pending_payment) dan mengembalikan stok secara atomik.
     */
    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
{
    $this->authorize('view', $order);

    $user = $request->user();

    app(OrderService::class)->cancelPendingOrder(
        $order,
        $request->validated()['cancel_reason'],
        $user->id,
        $user->role
    );

    return redirect()
        ->route('buyer.orders.show', $order)
        ->with('success', 'Pesanan berhasil dibatalkan.');
}

    /**
     * Mengonfirmasi penerimaan pesanan oleh Buyer (hanya saat berstatus shipped).
     */
    /**
 * Mengunduh invoice pesanan Buyer dalam format PDF.
 */
public function invoice(Order $order)
{
    $this->authorize('view', $order);

    $order->load([
        'buyer',
        'store',
        'items',
        'payment',
    ]);

    $pdf = Pdf::loadView('buyer.orders.invoice', compact('order'))
        ->setPaper('a4', 'portrait');

    $safeOrderNumber = str_replace(['/', '\\'], '-', $order->order_number);

return $pdf->download('Invoice-' . $safeOrderNumber . '.pdf');
}
    public function confirmReceived(Request $request, Order $order): RedirectResponse
{
    $this->authorize('view', $order);

    $user = $request->user();

    app(OrderService::class)->completeOrder(
        $order,
        $user->id,
        $user->role
    );

    return redirect()
        ->route('buyer.orders.show', $order)
        ->with('success', 'Terima kasih! Pesanan telah selesai.');
}

    /**
     * Mengembalikan stok produk/varian tepat satu kali saat pesanan dibatalkan.
     */

}
