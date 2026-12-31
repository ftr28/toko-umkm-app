<?php

/**
 * Tujuan: Mengisi tabel summary laporan (monthly_sales_summaries, product_sales_stats, seller_performance_stats) langsung dari agregasi data transaksi aktual.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReportingSummarySeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $validStatuses = ['paid', 'processing', 'shipped', 'completed'];

        // 1. monthly_sales_summaries (dihitung dari orders valid)
        $monthlyRows = DB::table('orders')
            ->selectRaw('store_id, YEAR(paid_at) as year, MONTH(paid_at) as month,
                COUNT(*) as total_orders,
                SUM(subtotal) as gross_sales,
                SUM(discount_amount) as total_discount,
                SUM(shipping_cost) as total_shipping,
                SUM(platform_fee) as total_platform_fee,
                SUM(subtotal - discount_amount + shipping_cost - platform_fee) as net_revenue')
            ->whereIn('status', $validStatuses)
            ->whereNotNull('paid_at')
            ->groupBy('store_id', DB::raw('YEAR(paid_at)'), DB::raw('MONTH(paid_at)'))
            ->get();

        $itemMonthlyMap = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('orders.store_id, YEAR(orders.paid_at) as year, MONTH(orders.paid_at) as month, SUM(order_items.quantity) as total_items')
            ->whereIn('orders.status', $validStatuses)
            ->whereNotNull('orders.paid_at')
            ->groupBy('orders.store_id', DB::raw('YEAR(orders.paid_at)'), DB::raw('MONTH(orders.paid_at)'))
            ->get()
            ->keyBy(fn ($r) => "{$r->store_id}-{$r->year}-{$r->month}");

        $summaryUpserts = [];
        foreach ($monthlyRows as $mr) {
            $k = "{$mr->store_id}-{$mr->year}-{$mr->month}";
            $summaryUpserts[] = [
                'store_id' => $mr->store_id,
                'year' => (int) $mr->year,
                'month' => (int) $mr->month,
                'total_orders' => (int) $mr->total_orders,
                'total_items_sold' => (int) ($itemMonthlyMap[$k]->total_items ?? 0),
                'gross_sales' => $mr->gross_sales,
                'total_discount' => $mr->total_discount,
                'total_shipping' => $mr->total_shipping,
                'total_platform_fee' => $mr->total_platform_fee,
                'net_revenue' => $mr->net_revenue,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (! empty($summaryUpserts)) {
            DB::table('monthly_sales_summaries')->upsert(
                $summaryUpserts,
                ['store_id', 'year', 'month'],
                ['total_orders', 'total_items_sold', 'gross_sales', 'total_discount', 'total_shipping', 'total_platform_fee', 'net_revenue', 'updated_at']
            );
        }

        // 2. product_sales_stats (dihitung dari order_items + orders valid)
        $prodStatRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('orders.store_id, order_items.product_id, order_items.variant_id,
                COALESCE(order_items.variant_id, 0) as variant_key,
                YEAR(orders.paid_at) as year, MONTH(orders.paid_at) as month,
                SUM(order_items.quantity) as quantity_sold,
                SUM(order_items.subtotal) as total_revenue,
                COUNT(DISTINCT orders.id) as order_count,
                MAX(orders.paid_at) as last_sold_at')
            ->whereIn('orders.status', $validStatuses)
            ->whereNotNull('orders.paid_at')
            ->groupBy('orders.store_id', 'order_items.product_id', 'order_items.variant_id', DB::raw('COALESCE(order_items.variant_id, 0)'), DB::raw('YEAR(orders.paid_at)'), DB::raw('MONTH(orders.paid_at)'))
            ->get();

        $prodStatUpserts = [];
        foreach ($prodStatRows as $pr) {
            $prodStatUpserts[] = [
                'store_id' => $pr->store_id,
                'product_id' => $pr->product_id,
                'variant_id' => $pr->variant_id,
                'variant_key' => (int) $pr->variant_key,
                'year' => (int) $pr->year,
                'month' => (int) $pr->month,
                'quantity_sold' => (int) $pr->quantity_sold,
                'total_revenue' => $pr->total_revenue,
                'order_count' => (int) $pr->order_count,
                'last_sold_at' => $pr->last_sold_at,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (! empty($prodStatUpserts)) {
            DB::table('product_sales_stats')->upsert(
                $prodStatUpserts,
                ['product_id', 'variant_key', 'year', 'month'],
                ['store_id', 'variant_id', 'quantity_sold', 'total_revenue', 'order_count', 'last_sold_at', 'updated_at']
            );
        }

        // 3. seller_performance_stats (dihitung dari orders + reviews)
        $perfRows = DB::table('orders')
            ->selectRaw("store_id, YEAR(created_at) as year, MONTH(created_at) as month,
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(CASE WHEN status = 'disputed' THEN 1 ELSE 0 END) as disputed_orders,
                SUM(CASE WHEN status IN ('paid','processing','shipped','completed') THEN subtotal ELSE 0 END) as gross_revenue,
                SUM(CASE WHEN status IN ('paid','processing','shipped','completed') THEN (subtotal - discount_amount + shipping_cost - platform_fee) ELSE 0 END) as net_revenue")
            ->groupBy('store_id', DB::raw('YEAR(created_at)'), DB::raw('MONTH(created_at)'))
            ->get();

        $reviewMonthlyMap = DB::table('reviews')
            ->join('orders', 'orders.id', '=', 'reviews.order_id')
            ->selectRaw('orders.store_id, YEAR(orders.created_at) as year, MONTH(orders.created_at) as month, ROUND(AVG(reviews.rating), 2) as avg_rating, COUNT(*) as total_reviews')
            ->groupBy('orders.store_id', DB::raw('YEAR(orders.created_at)'), DB::raw('MONTH(orders.created_at)'))
            ->get()
            ->keyBy(fn ($r) => "{$r->store_id}-{$r->year}-{$r->month}");

        $perfUpserts = [];
        foreach ($perfRows as $pf) {
            $k = "{$pf->store_id}-{$pf->year}-{$pf->month}";
            $revInfo = $reviewMonthlyMap[$k] ?? null;
            $perfUpserts[] = [
                'store_id' => $pf->store_id,
                'year' => (int) $pf->year,
                'month' => (int) $pf->month,
                'total_orders' => (int) $pf->total_orders,
                'completed_orders' => (int) $pf->completed_orders,
                'cancelled_orders' => (int) $pf->cancelled_orders,
                'disputed_orders' => (int) $pf->disputed_orders,
                'gross_revenue' => $pf->gross_revenue,
                'net_revenue' => $pf->net_revenue,
                'avg_rating' => $revInfo ? $revInfo->avg_rating : 0.00,
                'total_reviews' => $revInfo ? (int) $revInfo->total_reviews : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (! empty($perfUpserts)) {
            DB::table('seller_performance_stats')->upsert(
                $perfUpserts,
                ['store_id', 'year', 'month'],
                ['total_orders', 'completed_orders', 'cancelled_orders', 'disputed_orders', 'gross_revenue', 'net_revenue', 'avg_rating', 'total_reviews', 'updated_at']
            );
        }
    }
}
