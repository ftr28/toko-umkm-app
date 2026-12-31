<?php

/**
 * Tujuan: Controller manajemen pesanan milik Buyer (daftar, detail, pembatalan sebelum bayar, dan konfirmasi terima).
 */

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\CancelOrderRequest;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $reason = $request->validated()['cancel_reason'];
        $errorMessage = null;

        DB::transaction(function () use ($order, $user, $reason, &$errorMessage) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'pending_payment') {
                $errorMessage = "Pesanan berstatus '{$lockedOrder->status}' tidak dapat dibatalkan.";

                return;
            }

            $fromStatus = $lockedOrder->status;

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => 'cancelled',
                'changed_by' => $user->id,
                'actor_role' => $user->role,
                'notes' => $reason,
                'created_at' => now(),
            ]);

            $this->restoreStockOnce($lockedOrder, $user->id);
        });

        if ($errorMessage) {
            return redirect()
                ->route('buyer.orders.show', $order)
                ->withErrors(['cancel_reason' => $errorMessage]);
        }

        return redirect()
            ->route('buyer.orders.show', $order)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    /**
     * Mengonfirmasi penerimaan pesanan oleh Buyer (hanya saat berstatus shipped).
     */
    public function confirmReceived(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('view', $order);

        $user = $request->user();
        $errorMessage = null;

        DB::transaction(function () use ($order, $user, &$errorMessage) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'shipped') {
                $errorMessage = "Pesanan berstatus '{$lockedOrder->status}' tidak dapat dikonfirmasi diterima.";

                return;
            }

            $lockedOrder->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => 'shipped',
                'to_status' => 'completed',
                'changed_by' => $user->id,
                'actor_role' => $user->role,
                'notes' => 'Pesanan dikonfirmasi diterima oleh pembeli.',
                'created_at' => now(),
            ]);
        });

        if ($errorMessage) {
            return redirect()
                ->route('buyer.orders.show', $order)
                ->withErrors(['status' => $errorMessage]);
        }

        return redirect()
            ->route('buyer.orders.show', $order)
            ->with('success', 'Terima kasih! Pesanan telah selesai.');
    }

    /**
     * Mengembalikan stok produk/varian tepat satu kali saat pesanan dibatalkan.
     */
    private function restoreStockOnce(Order $order, int $actorId): void
    {
        $alreadyRestored = StockMutation::where('reference_type', 'order_cancel')
            ->where('reference_id', $order->id)
            ->exists();

        if ($alreadyRestored) {
            return;
        }

        foreach ($order->items as $item) {
            if ($item->variant_id) {
                $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $before = (int) $variant->stock;
                    $after = $before + (int) $item->quantity;
                    $variant->update(['stock' => $after]);

                    $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                    if ($product) {
                        $product->update(['stock' => (int) $product->stock + (int) $item->quantity]);
                    }

                    StockMutation::create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'type' => 'in',
                        'quantity' => (int) $item->quantity,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'reference_type' => 'order_cancel',
                        'reference_id' => $order->id,
                        'notes' => "Pengembalian stok pembatalan pesanan {$order->order_number}.",
                        'created_by' => $actorId,
                        'created_at' => now(),
                    ]);
                }
            } else {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $before = (int) $product->stock;
                    $after = $before + (int) $item->quantity;
                    $product->update(['stock' => $after]);

                    StockMutation::create([
                        'product_id' => $item->product_id,
                        'variant_id' => null,
                        'type' => 'in',
                        'quantity' => (int) $item->quantity,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'reference_type' => 'order_cancel',
                        'reference_id' => $order->id,
                        'notes' => "Pengembalian stok pembatalan pesanan {$order->order_number}.",
                        'created_by' => $actorId,
                        'created_at' => now(),
                    ]);
                }
            }
        }
    }
}
