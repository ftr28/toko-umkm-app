<?php

namespace App\Console\Commands;

use App\Models\MonthlySalesSummary;
use App\Models\ProductSalesStat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateSalesSummary extends Command
{
    protected $signature = 'summary';

    protected $description = 'Membuat rekap penjualan bulanan dan statistik produk';

    public function handle(): int
    {
        $period = now()->subMonth();
        $year = (int) $period->year;
        $month = (int) $period->month;

        $start = $period->copy()->startOfMonth();
        $end = $period->copy()->endOfMonth();

        DB::transaction(function () use ($year, $month, $start, $end) {
            $storeIds = DB::table('orders')
                ->where('status', 'completed')
                ->whereBetween('completed_at', [$start, $end])
                ->distinct()
                ->pluck('store_id');

            foreach ($storeIds as $storeId) {
                $orders = DB::table('orders')
                    ->where('store_id', $storeId)
                    ->where('status', 'completed')
                    ->whereBetween('completed_at', [$start, $end]);

                $totalOrders = (clone $orders)->count();

                $totalItems = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.store_id', $storeId)
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$start, $end])
                    ->sum('order_items.quantity');

                $sales = (clone $orders)
                    ->selectRaw('
                        COALESCE(SUM(subtotal), 0) as gross_sales,
                        COALESCE(SUM(discount_amount), 0) as total_discount,
                        COALESCE(SUM(shipping_cost), 0) as total_shipping,
                        COALESCE(SUM(platform_fee), 0) as total_platform_fee
                    ')
                    ->first();

                MonthlySalesSummary::updateOrCreate(
                    [
                        'store_id' => $storeId,
                        'year' => $year,
                        'month' => $month,
                    ],
                    [
                        'total_orders' => $totalOrders,
                        'total_items_sold' => $totalItems,
                        'gross_sales' => $sales->gross_sales,
                        'total_discount' => $sales->total_discount,
                        'total_shipping' => $sales->total_shipping,
                        'total_platform_fee' => $sales->total_platform_fee,
                        'net_revenue' => $sales->gross_sales
                            - $sales->total_discount
                            - $sales->total_platform_fee,
                    ]
                );

                $productStats = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.store_id', $storeId)
                    ->where('orders.status', 'completed')
                    ->whereBetween('orders.completed_at', [$start, $end])
                    ->select(
                        'order_items.product_id',
                        'order_items.variant_id'
                    )
                    ->selectRaw('COALESCE(order_items.variant_id, 0) as variant_key')
                    ->selectRaw('SUM(order_items.quantity) as quantity_sold')
                    ->selectRaw('SUM(order_items.subtotal) as total_revenue')
                    ->selectRaw('COUNT(DISTINCT order_items.order_id) as order_count')
                    ->selectRaw('MAX(orders.completed_at) as last_sold_at')
                    ->groupBy(
                        'order_items.product_id',
                        'order_items.variant_id'
                    )
                    ->get();

                ProductSalesStat::where('store_id', $storeId)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->delete();

                foreach ($productStats as $stat) {
                    ProductSalesStat::create([
                        'store_id' => $storeId,
                        'product_id' => $stat->product_id,
                        'variant_id' => $stat->variant_id,
                        'variant_key' => $stat->variant_key,
                        'year' => $year,
                        'month' => $month,
                        'quantity_sold' => $stat->quantity_sold,
                        'total_revenue' => $stat->total_revenue,
                        'order_count' => $stat->order_count,
                        'last_sold_at' => $stat->last_sold_at,
                    ]);
                }
            }
        });

        $this->info("Rekap penjualan bulan {$month}/{$year} berhasil dibuat.");

        return self::SUCCESS;
    }
}
