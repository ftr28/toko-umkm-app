<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private StockService $stockService
    ) {}

    /**
     * Membatalkan pesanan Buyer yang belum dibayar.
     */
    public function cancelPendingOrder(
        Order $order,
        string $reason,
        int $actorId,
        string $actorRole
    ): Order {
        return DB::transaction(function () use (
            $order,
            $reason,
            $actorId,
            $actorRole
        ) {
            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'pending_payment') {
                throw ValidationException::withMessages([
                    'cancel_reason' => "Pesanan berstatus '{$lockedOrder->status}' tidak dapat dibatalkan.",
                ]);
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
                'changed_by' => $actorId,
                'actor_role' => $actorRole,
                'notes' => $reason,
                'created_at' => now(),
            ]);

            $this->stockService->restoreStockForOrder(
                $lockedOrder,
                $actorId
            );

            return $lockedOrder;
        });
    }

    /**
     * Memperbarui status pesanan oleh Seller.
     */
    public function updateSellerOrderStatus(
        Order $order,
        array $validated,
        int $actorId,
        string $actorRole
    ): Order {
        return DB::transaction(function () use (
            $order,
            $validated,
            $actorId,
            $actorRole
        ) {
            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = $lockedOrder->status;
            $targetStatus = $validated['status'];

            $allowed = \App\Http\Requests\Seller\UpdateOrderStatusRequest
                ::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

            if (! in_array($targetStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi status dari '{$fromStatus}' ke '{$targetStatus}' tidak diizinkan.",
                ]);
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
                'changed_by' => $actorId,
                'actor_role' => $actorRole,
                'notes' => $targetStatus === 'cancelled'
                    ? $validated['cancel_reason']
                    : ($validated['notes'] ?? null),
                'created_at' => now(),
            ]);

            if ($targetStatus === 'cancelled') {
                $this->stockService->restoreStockForOrder(
                    $lockedOrder,
                    $actorId
                );
            }

            return $lockedOrder;
        });
    }

    /**
     * Mengonfirmasi pesanan telah diterima Buyer.
     */
    public function completeOrder(
        Order $order,
        int $actorId,
        string $actorRole
    ): Order {
        return DB::transaction(function () use (
            $order,
            $actorId,
            $actorRole
        ) {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'shipped') {
                throw ValidationException::withMessages([
                    'status' => "Pesanan berstatus '{$lockedOrder->status}' tidak dapat dikonfirmasi diterima.",
                ]);
            }

            $lockedOrder->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => 'shipped',
                'to_status' => 'completed',
                'changed_by' => $actorId,
                'actor_role' => $actorRole,
                'notes' => 'Pesanan dikonfirmasi diterima oleh pembeli.',
                'created_at' => now(),
            ]);

            return $lockedOrder;
        });
    }
}
