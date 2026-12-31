<?php

/**
 * Tujuan: Controller manajemen pesanan masuk milik Seller (daftar, detail, dan pembaruan status operasional).
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\UpdateOrderStatusRequest;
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
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('updateStatus', $order);

        $validated = $request->validated();
        $targetStatus = $validated['status'];
        $user = $request->user();
        $errorMessage = null;

        DB::transaction(function () use ($order, $validated, $targetStatus, $user, &$errorMessage) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = $lockedOrder->status;
            $allowed = UpdateOrderStatusRequest::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

            if (! in_array($targetStatus, $allowed, true)) {
                $errorMessage = "Transisi status dari '{$fromStatus}' ke '{$targetStatus}' tidak diizinkan.";

                return;
            }

            $updateData = ['status' => $targetStatus];

            if ($targetStatus === 'shipped') {
                $updateData['tracking_number'] = $validated['tracking_number'];
                $updateData['shipped_at'] = now();
            }

            if ($targetStatus === 'cancelled') {
                $updateData['cancel_reason'] = $validated['cancel_reason'];
                $updateData['cancelled_at'] = now();
            }

            $lockedOrder->update($updateData);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'changed_by' => $user->id,
                'actor_role' => $user->role,
                'notes' => $targetStatus === 'cancelled'
                    ? $validated['cancel_reason']
                    : ($validated['notes'] ?? null),
                'created_at' => now(),
            ]);

            if ($targetStatus === 'cancelled') {
                $this->restoreStockOnce($lockedOrder, $user->id);
            }
        });

        if ($errorMessage) {
            return redirect()
                ->route('seller.orders.show', $order)
                ->withErrors(['status' => $errorMessage]);
        }

        return redirect()
            ->route('seller.orders.show', $order)
            ->with('success', "Status pesanan berhasil diperbarui menjadi '{$targetStatus}'.");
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
