<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Mengembalikan stok produk dan varian dari pesanan.
     * Mencegah pengembalian stok lebih dari satu kali.
     */
    public function restoreStockForOrder(Order $order, int $actorId): bool
    {
        return DB::transaction(function () use ($order, $actorId) {

            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $alreadyRestored = StockMutation::where(
                'reference_type',
                'order_cancel'
            )
                ->where('reference_id', $lockedOrder->id)
                ->exists();

            if ($alreadyRestored) {
                return false;
            }

            foreach ($lockedOrder->items as $item) {
                $quantity = (int) $item->quantity;

                if ($item->variant_id) {
                    $variant = ProductVariant::whereKey($item->variant_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant) {
                        continue;
                    }

                    $stockBefore = (int) $variant->stock;
                    $stockAfter = $stockBefore + $quantity;

                    $variant->update(['stock' => $stockAfter]);

                    $product = Product::whereKey($item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($product) {
                        $product->increment('stock', $quantity);
                    }

                    $this->recordMutation(
                        $item->product_id,
                        $item->variant_id,
                        $quantity,
                        $stockBefore,
                        $stockAfter,
                        $lockedOrder,
                        $actorId
                    );

                    continue;
                }

                $product = Product::whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    continue;
                }

                $stockBefore = (int) $product->stock;
                $stockAfter = $stockBefore + $quantity;

                $product->update(['stock' => $stockAfter]);

                $this->recordMutation(
                    $item->product_id,
                    null,
                    $quantity,
                    $stockBefore,
                    $stockAfter,
                    $lockedOrder,
                    $actorId
                );
            }

            return true;
        });
    }

    /**
     * Mencatat mutasi pengembalian stok pesanan.
     */
    private function recordMutation(
        int $productId,
        ?int $variantId,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        Order $order,
        int $actorId
    ): void {
        StockMutation::create([
            'product_id' => $productId,
            'variant_id' => $variantId,
            'type' => 'in',
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reference_type' => 'order_cancel',
            'reference_id' => $order->id,
            'notes' => "Pengembalian stok pembatalan pesanan {$order->order_number}.",
            'created_by' => $actorId,
            'created_at' => now(),
        ]);
    }
}
