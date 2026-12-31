<?php

/**
 * Tujuan: Mengisi data transaksi lengkap dan konsisten (payments, orders, order_items, status logs, stock mutations, reviews, complaints, withdrawals, store_balance_logs, notifications, audit_logs).
 */

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderAndFulfillmentSeeder extends Seeder
{
    public function run(): void
    {
        // Idempoten berbasis keberadaan order simulasi pertama
        if (DB::table('orders')->where('order_number', 'INV/TK/2026/0001')->exists()) {
            return;
        }

        DB::transaction(function () {
            $baseNow = Carbon::now();
            $admins = DB::table('users')->where('role', 'admin')->orderBy('id')->pluck('id')->values();
            $buyers = DB::table('users')->where('role', 'buyer')->orderBy('id')->get()->values();
            $stores = DB::table('stores')->orderBy('id')->get()->values();
            $courierServices = DB::table('courier_services')
                ->join('couriers', 'couriers.id', '=', 'courier_services.courier_id')
                ->select('courier_services.id', 'couriers.name as courier_name', 'courier_services.name as service_name')
                ->get()
                ->values();

            // 52 order lintas 4 bulan: 28 completed, 6 shipped, 4 processing, 4 paid, 2 awaiting_verification, 3 pending_payment, 2 disputed, 2 cancelled, 1 refunded
            $statusPlan = array_merge(
                array_fill(0, 28, 'completed'),
                array_fill(0, 6, 'shipped'),
                array_fill(0, 4, 'processing'),
                array_fill(0, 4, 'paid'),
                array_fill(0, 2, 'awaiting_verification'),
                array_fill(0, 3, 'pending_payment'),
                array_fill(0, 2, 'disputed'),
                array_fill(0, 2, 'cancelled'),
                ['refunded']
            );

            // Pasangan 10 split-checkout (20 order berbagi 10 payment_group_code) + 32 single checkout = 42 payments (>= 40)
            $groupCodes = [];
            for ($i = 0; $i < 52; $i++) {
                if ($i < 20) {
                    $pairIdx = intdiv($i, 2) + 1;
                    $groupCodes[$i] = sprintf('PAY-TK-2026-%04d', $pairIdx);
                } else {
                    $groupCodes[$i] = sprintf('PAY-TK-2026-%04d', $i - 9);
                }
            }

            $groupTotals = [];
            $groupStatus = [];
            $groupPaidAt = [];
            $groupCreatedAt = [];
            $createdOrders = [];
            $storeNetCredits = [];
            $productSoldCounts = [];
            $voucherUsedCounts = [];

            foreach ($statusPlan as $idx => $finalStatus) {
                $seq = $idx + 1;
                $orderNumber = sprintf('INV/TK/2026/%04d', $seq);
                $groupCode = $groupCodes[$idx];

                // Pastikan pasangan split checkout memakai buyer dan bulan yang sama
                $buyerIdx = ($idx < 20) ? intdiv($idx, 2) : ($idx % count($buyers));
                $buyer = $buyers[$buyerIdx];
                $store = $stores[($idx + ($idx < 20 && $idx % 2 === 1 ? 1 : 0)) % count($stores)];
                $address = DB::table('user_addresses')->where('user_id', $buyer->id)->first();
                $srv = $courierServices[$idx % count($courierServices)];

                $monthOffset = $idx < 12 ? 3 : ($idx < 24 ? 2 : ($idx < 38 ? 1 : 0));
                $createdAt = $baseNow->copy()->subMonths($monthOffset)->subDays(($idx % 20) + 1)->setTime(9 + ($idx % 10), 15, 0);

                $storeProducts = DB::table('products')->where('store_id', $store->id)->orderBy('id')->get()->values();
                $p1 = $storeProducts[0];
                $p2 = $storeProducts[($idx % (count($storeProducts) - 1)) + 1];

                $lineItems = [];
                foreach ([$p1, $p2] as $itemIdx => $prod) {
                    $qty = ($itemIdx === 0) ? (($idx % 2) + 1) : 1;
                    $variant = null;
                    $price = (float) ($prod->discount_price ?? $prod->price);
                    if ($prod->has_variants) {
                        $variant = DB::table('product_variants')->where('product_id', $prod->id)->first();
                        $price = (float) $variant->price;
                    }
                    $lineSub = round($price * $qty, 2);
                    $lineItems[] = [
                        'product' => $prod,
                        'variant' => $variant,
                        'price' => $price,
                        'qty' => $qty,
                        'subtotal' => $lineSub,
                    ];
                }

                $subtotal = round(array_sum(array_column($lineItems, 'subtotal')), 2);
                $shippingCost = 12000.00;

                // Pakai voucher pada setiap order kelipatan 4 jika memenuhi min_purchase
                $voucherId = null;
                $discountAmount = 0.00;
                if ($idx % 4 === 0) {
                    $voucher = DB::table('vouchers')->where('store_id', $store->id)->first();
                    if ($voucher && $subtotal >= (float) $voucher->min_purchase) {
                        $voucherId = $voucher->id;
                        if ($voucher->type === 'fixed') {
                            $discountAmount = min((float) $voucher->value, $subtotal);
                        } else {
                            $rawDisc = round($subtotal * ((float) $voucher->value / 100), 2);
                            $discountAmount = $voucher->max_discount ? min($rawDisc, (float) $voucher->max_discount) : $rawDisc;
                        }
                        if ($finalStatus !== 'cancelled') {
                            $voucherUsedCounts[$voucherId] = ($voucherUsedCounts[$voucherId] ?? 0) + 1;
                        }
                    }
                }

                $platformFee = 0.00;
                $totalAmount = round($subtotal - $discountAmount + $shippingCost, 2);

                $isPaid = in_array($finalStatus, ['paid', 'processing', 'shipped', 'completed', 'disputed', 'refunded'], true);
                $paidAt = $isPaid ? $createdAt->copy()->addHours(1) : null;
                $shippedAt = in_array($finalStatus, ['shipped', 'completed', 'disputed', 'refunded'], true) ? $createdAt->copy()->addDays(1) : null;
                $completedAt = ($finalStatus === 'completed') ? $createdAt->copy()->addDays(4) : null;
                $cancelledAt = ($finalStatus === 'cancelled') ? $createdAt->copy()->addHours(25) : null;

                $orderId = DB::table('orders')->insertGetId([
                    'order_number' => $orderNumber,
                    'payment_group_code' => $groupCode,
                    'buyer_id' => $buyer->id,
                    'store_id' => $store->id,
                    'voucher_id' => $voucherId,
                    'courier_service_id' => $srv->id,
                    'shipping_address_snapshot' => json_encode([
                        'label' => $address->label,
                        'recipient_name' => $address->recipient_name,
                        'phone' => $address->phone,
                        'province_id' => $address->province_id,
                        'city_id' => $address->city_id,
                        'district' => $address->district,
                        'postal_code' => $address->postal_code,
                        'address_detail' => $address->address_detail,
                    ], JSON_UNESCAPED_UNICODE),
                    'courier_name' => $srv->courier_name,
                    'courier_service' => $srv->service_name,
                    'shipping_cost' => $shippingCost,
                    'tracking_number' => $shippedAt ? sprintf('TKRESI%06d', $seq) : null,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'platform_fee' => $platformFee,
                    'total_amount' => $totalAmount,
                    'status' => $finalStatus,
                    'buyer_note' => 'Mohon dikemas rapi dan aman.',
                    'cancel_reason' => $finalStatus === 'cancelled' ? 'Batas waktu pembayaran terlewati' : null,
                    'paid_at' => $paidAt?->format('Y-m-d H:i:s'),
                    'shipped_at' => $shippedAt?->format('Y-m-d H:i:s'),
                    'completed_at' => $completedAt?->format('Y-m-d H:i:s'),
                    'cancelled_at' => $cancelledAt?->format('Y-m-d H:i:s'),
                    'created_at' => $createdAt->format('Y-m-d H:i:s'),
                    'updated_at' => ($completedAt ?? $shippedAt ?? $paidAt ?? $createdAt)->format('Y-m-d H:i:s'),
                ]);

                $createdOrderItems = [];
                foreach ($lineItems as $li) {
                    $oiId = DB::table('order_items')->insertGetId([
                        'order_id' => $orderId,
                        'product_id' => $li['product']->id,
                        'variant_id' => $li['variant']?->id,
                        'product_name_snapshot' => $li['product']->name,
                        'variant_name_snapshot' => $li['variant']?->name,
                        'price_snapshot' => $li['price'],
                        'weight_snapshot' => $li['product']->weight_gram,
                        'quantity' => $li['qty'],
                        'subtotal' => $li['subtotal'],
                        'created_at' => $createdAt->format('Y-m-d H:i:s'),
                        'updated_at' => $createdAt->format('Y-m-d H:i:s'),
                    ]);
                    $createdOrderItems[] = ['id' => $oiId, 'product_id' => $li['product']->id, 'variant_id' => $li['variant']?->id, 'qty' => $li['qty']];

                    if (in_array($finalStatus, ['paid', 'processing', 'shipped', 'completed'], true)) {
                        $productSoldCounts[$li['product']->id] = ($productSoldCounts[$li['product']->id] ?? 0) + $li['qty'];
                    }
                }

                // Riwayat order_status_logs konsisten hingga status akhir (>= 150 baris)
                $logSteps = match ($finalStatus) {
                    'pending_payment' => [[null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt]],
                    'awaiting_verification' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'awaiting_verification', $buyer->id, 'buyer', 'Bukti transfer diunggah', $createdAt->copy()->addMinutes(20)],
                    ],
                    'paid' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                    ],
                    'processing' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                        ['paid', 'processing', $store->user_id, 'seller', 'Pesanan sedang dikemas', $paidAt->copy()->addHours(2)],
                    ],
                    'shipped' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                        ['paid', 'processing', $store->user_id, 'seller', 'Pesanan sedang dikemas', $paidAt->copy()->addHours(2)],
                        ['processing', 'shipped', $store->user_id, 'seller', 'Nomor resi diinput', $shippedAt],
                    ],
                    'completed' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                        ['paid', 'processing', $store->user_id, 'seller', 'Pesanan sedang dikemas', $paidAt->copy()->addHours(2)],
                        ['processing', 'shipped', $store->user_id, 'seller', 'Nomor resi diinput', $shippedAt],
                        ['shipped', 'completed', $buyer->id, 'buyer', 'Pesanan diterima pembeli', $completedAt],
                    ],
                    'disputed' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                        ['paid', 'processing', $store->user_id, 'seller', 'Pesanan sedang dikemas', $paidAt->copy()->addHours(2)],
                        ['processing', 'shipped', $store->user_id, 'seller', 'Nomor resi diinput', $shippedAt],
                        ['shipped', 'disputed', $buyer->id, 'buyer', 'Pembeli mengajukan komplain', $shippedAt->copy()->addDays(1)],
                    ],
                    'cancelled' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'cancelled', null, 'scheduler', 'Kedaluwarsa batas waktu bayar', $cancelledAt],
                    ],
                    'refunded' => [
                        [null, 'pending_payment', $buyer->id, 'buyer', 'Pesanan dibuat', $createdAt],
                        ['pending_payment', 'paid', null, 'system', 'Pembayaran berhasil', $paidAt],
                        ['paid', 'processing', $store->user_id, 'seller', 'Pesanan sedang dikemas', $paidAt->copy()->addHours(2)],
                        ['processing', 'shipped', $store->user_id, 'seller', 'Nomor resi diinput', $shippedAt],
                        ['shipped', 'disputed', $buyer->id, 'buyer', 'Komplain barang rusak', $shippedAt->copy()->addDays(1)],
                        ['disputed', 'refunded', $admins[0], 'admin', 'Mediasi Admin: refund disetujui', $shippedAt->copy()->addDays(2)],
                    ],
                };

                foreach ($logSteps as $step) {
                    DB::table('order_status_logs')->insert([
                        'order_id' => $orderId,
                        'from_status' => $step[0],
                        'to_status' => $step[1],
                        'changed_by' => $step[2],
                        'actor_role' => $step[3],
                        'notes' => $step[4],
                        'created_at' => $step[5]->format('Y-m-d H:i:s'),
                    ]);
                }

                // Mutasi stok keluar untuk pesanan (ditambah mutasi masuk kembali untuk yang cancelled)
                if ($seq <= 45) {
                    $item0 = $createdOrderItems[0];
                    DB::table('stock_mutations')->insert([
                        'product_id' => $item0['product_id'],
                        'variant_id' => $item0['variant_id'],
                        'type' => 'out',
                        'quantity' => $item0['qty'],
                        'stock_before' => 40,
                        'stock_after' => 40 - $item0['qty'],
                        'reference_type' => 'order',
                        'reference_id' => $orderId,
                        'notes' => 'Pengurangan stok otomatis pesanan ' . $orderNumber,
                        'created_by' => $buyer->id,
                        'created_at' => $createdAt->format('Y-m-d H:i:s'),
                    ]);
                    if ($finalStatus === 'cancelled') {
                        DB::table('stock_mutations')->insert([
                            'product_id' => $item0['product_id'],
                            'variant_id' => $item0['variant_id'],
                            'type' => 'in',
                            'quantity' => $item0['qty'],
                            'stock_before' => 40 - $item0['qty'],
                            'stock_after' => 40,
                            'reference_type' => 'order_cancel',
                            'reference_id' => $orderId,
                            'notes' => 'Pengembalian stok otomatis pesanan ' . $orderNumber,
                            'created_by' => null,
                            'created_at' => $cancelledAt->format('Y-m-d H:i:s'),
                        ]);
                    }
                }

                $groupTotals[$groupCode] = round(($groupTotals[$groupCode] ?? 0) + $totalAmount, 2);
                $groupStatus[$groupCode] = $finalStatus;
                $groupPaidAt[$groupCode] = $paidAt;
                $groupCreatedAt[$groupCode] = $createdAt;

                $createdOrders[] = [
                    'id' => $orderId,
                    'order_number' => $orderNumber,
                    'store_id' => $store->id,
                    'seller_user_id' => $store->user_id,
                    'buyer_id' => $buyer->id,
                    'status' => $finalStatus,
                    'total_amount' => $totalAmount,
                    'platform_fee' => $platformFee,
                    'items' => $createdOrderItems,
                    'completed_at' => $completedAt,
                    'shipped_at' => $shippedAt,
                    'created_at' => $createdAt,
                ];
            }

            // 42 Payments (10 gabungan split checkout + 32 tunggal)
            $pIdx = 0;
            foreach ($groupTotals as $gCode => $gAmount) {
                $pIdx++;
                $ordStatus = $groupStatus[$gCode];
                $pStatus = match ($ordStatus) {
                    'pending_payment', 'awaiting_verification' => 'pending',
                    'cancelled' => 'expired',
                    'refunded' => 'refunded',
                    default => 'paid',
                };
                $method = ($ordStatus === 'awaiting_verification' || $pIdx % 4 === 0) ? 'manual_transfer' : 'gateway';
                DB::table('payments')->insert([
                    'payment_group_code' => $gCode,
                    'method' => $method,
                    'channel' => $method === 'gateway' ? ($pIdx % 2 === 0 ? 'bca_va' : 'qris') : 'bank_transfer',
                    'amount' => $gAmount,
                    'status' => $pStatus,
                    'proof_image' => $method === 'manual_transfer' ? 'payment-proofs/' . $gCode . '.jpg' : null,
                    'gateway_reference' => $method === 'gateway' ? 'SNAP-' . $gCode : null,
                    'payload_json' => $method === 'gateway' ? json_encode(['transaction_status' => $pStatus === 'paid' ? 'settlement' : $pStatus, 'order_id' => $gCode]) : null,
                    'admin_note' => $method === 'manual_transfer' && $pStatus === 'paid' ? 'Mutasi rekening terverifikasi' : null,
                    'paid_at' => $groupPaidAt[$gCode]?->format('Y-m-d H:i:s'),
                    'created_at' => $groupCreatedAt[$gCode]->format('Y-m-d H:i:s'),
                    'updated_at' => ($groupPaidAt[$gCode] ?? $groupCreatedAt[$gCode])->format('Y-m-d H:i:s'),
                ]);
            }

            // Update used_count voucher & sold_count produk
            foreach ($voucherUsedCounts as $vId => $cnt) {
                DB::table('vouchers')->where('id', $vId)->update(['used_count' => $cnt]);
            }
            foreach ($productSoldCounts as $prodId => $cnt) {
                DB::table('products')->where('id', $prodId)->update(['sold_count' => $cnt]);
            }

            // Store balance logs (credit per completed order) + 24 Reviews (>= 20)
            $reviewCount = 0;
            $runningBalances = [];
            foreach ($createdOrders as $co) {
                if ($co['status'] === 'completed') {
                    $netAmount = round($co['total_amount'] - $co['platform_fee'], 2);
                    $before = $runningBalances[$co['store_id']] ?? 0.00;
                    $after = round($before + $netAmount, 2);
                    $runningBalances[$co['store_id']] = $after;

                    DB::table('store_balance_logs')->insert([
                        'store_id' => $co['store_id'],
                        'order_id' => $co['id'],
                        'withdrawal_id' => null,
                        'type' => 'credit',
                        'amount' => $netAmount,
                        'balance_before' => $before,
                        'balance_after' => $after,
                        'description' => 'Dana penjualan pesanan ' . $co['order_number'] . ' selesai',
                        'created_at' => $co['completed_at']->format('Y-m-d H:i:s'),
                    ]);

                    if ($reviewCount < 24) {
                        $firstItem = $co['items'][0];
                        $rating = ($reviewCount % 5 === 0) ? 4 : 5;
                        DB::table('reviews')->insert([
                            'order_id' => $co['id'],
                            'order_item_id' => $firstItem['id'],
                            'product_id' => $firstItem['product_id'],
                            'buyer_id' => $co['buyer_id'],
                            'rating' => $rating,
                            'comment' => 'Produk UMKM sangat bagus, pengemasan rapi dan pengiriman tepat waktu.',
                            'photo_path' => null,
                            'seller_reply' => ($reviewCount < 15) ? 'Terima kasih sudah berbelanja di TokoKita!' : null,
                            'replied_at' => ($reviewCount < 15) ? $co['completed_at']->copy()->addHours(5)->format('Y-m-d H:i:s') : null,
                            'created_at' => $co['completed_at']->copy()->addHours(2)->format('Y-m-d H:i:s'),
                            'updated_at' => $co['completed_at']->copy()->addHours(5)->format('Y-m-d H:i:s'),
                        ]);
                        $reviewCount++;
                    }
                }
            }

            // Sinkronkan rating_avg produk berdasarkan reviews
            $ratingAvgs = DB::table('reviews')
                ->select('product_id', DB::raw('ROUND(AVG(rating), 2) as avg_rating'))
                ->groupBy('product_id')
                ->get();
            foreach ($ratingAvgs as $ra) {
                DB::table('products')->where('id', $ra->product_id)->update(['rating_avg' => $ra->avg_rating]);
            }

            // 10 Complaints (2 disputed + 1 refunded + 7 completed yang pernah dikomplain lalu diselesaikan ke seller)
            $complaintTargets = array_merge(
                array_values(array_filter($createdOrders, fn ($o) => $o['status'] === 'disputed')),
                array_values(array_filter($createdOrders, fn ($o) => $o['status'] === 'refunded')),
                array_slice(array_values(array_filter($createdOrders, fn ($o) => $o['status'] === 'completed')), 0, 7)
            );
            foreach ($complaintTargets as $cIdx => $co) {
                $cStatus = match ($co['status']) {
                    'disputed' => $cIdx === 0 ? 'open' : 'under_review',
                    'refunded' => 'resolved_refund',
                    default => 'resolved_seller',
                };
                DB::table('complaints')->insert([
                    'order_id' => $co['id'],
                    'buyer_id' => $co['buyer_id'],
                    'reason' => $cIdx % 2 === 0 ? 'Kemasan penyok saat pengiriman' : 'Varian kurang sesuai deskripsi',
                    'description' => 'Mohon bantuan pengecekan paket pesanan ' . $co['order_number'],
                    'evidence_path' => 'complaints/bukti-' . ($cIdx + 1) . '.jpg',
                    'seller_response' => $cStatus === 'open' ? null : 'Paket sudah dicek dan dilapisi bubble wrap sebelum dikirim.',
                    'seller_evidence' => null,
                    'status' => $cStatus,
                    'admin_note' => str_starts_with($cStatus, 'resolved_') ? 'Keputusan mediasi Admin telah ditetapkan.' : null,
                    'resolved_by' => str_starts_with($cStatus, 'resolved_') ? $admins[0] : null,
                    'resolved_at' => str_starts_with($cStatus, 'resolved_') ? $co['created_at']->copy()->addDays(3)->format('Y-m-d H:i:s') : null,
                    'created_at' => $co['created_at']->copy()->addDays(2)->format('Y-m-d H:i:s'),
                    'updated_at' => $co['created_at']->copy()->addDays(3)->format('Y-m-d H:i:s'),
                ]);
            }

            // 10 Withdrawals (tidak melebihi saldo yang tersedia per toko) + sinkron store_balance_logs
            $wStatuses = ['approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'pending', 'pending', 'rejected', 'rejected'];
            $wCount = 0;
            foreach ($stores as $sIdx => $st) {
                $avail = $runningBalances[$st->id] ?? 0.00;
                if ($avail < 60000) {
                    continue;
                }
                $loops = ($sIdx < 2) ? 2 : 1;
                for ($k = 0; $k < $loops && $wCount < 10; $k++) {
                    $wStatus = $wStatuses[$wCount];
                    $wAmount = 50000.00;
                    if ($runningBalances[$st->id] < $wAmount) {
                        break;
                    }
                    $wDate = $baseNow->copy()->subDays(10 - $wCount)->format('Y-m-d H:i:s');
                    $wId = DB::table('withdrawals')->insertGetId([
                        'store_id' => $st->id,
                        'amount' => $wAmount,
                        'bank_name' => $st->bank_name,
                        'bank_account_number' => $st->bank_account_number,
                        'bank_account_name' => $st->bank_account_name,
                        'status' => $wStatus,
                        'proof_image' => $wStatus === 'approved' ? 'withdrawals/transfer-' . ($wCount + 1) . '.jpg' : null,
                        'admin_note' => $wStatus === 'rejected' ? 'Nama pemilik rekening perlu konfirmasi ulang' : ($wStatus === 'approved' ? 'Dana berhasil ditransfer' : null),
                        'processed_by' => $wStatus === 'pending' ? null : $admins[1],
                        'processed_at' => $wStatus === 'pending' ? null : $wDate,
                        'created_at' => $wDate,
                        'updated_at' => $wDate,
                    ]);

                    // Debit saat pengajuan withdraw
                    $before = $runningBalances[$st->id];
                    $after = round($before - $wAmount, 2);
                    $runningBalances[$st->id] = $after;
                    DB::table('store_balance_logs')->insert([
                        'store_id' => $st->id,
                        'order_id' => null,
                        'withdrawal_id' => $wId,
                        'type' => 'debit',
                        'amount' => $wAmount,
                        'balance_before' => $before,
                        'balance_after' => $after,
                        'description' => 'Reservasi pengajuan pencairan dana #' . $wId,
                        'created_at' => $wDate,
                    ]);

                    // Kredit pengembalian jika withdraw ditolak
                    if ($wStatus === 'rejected') {
                        $beforeRef = $runningBalances[$st->id];
                        $afterRef = round($beforeRef + $wAmount, 2);
                        $runningBalances[$st->id] = $afterRef;
                        DB::table('store_balance_logs')->insert([
                            'store_id' => $st->id,
                            'order_id' => null,
                            'withdrawal_id' => $wId,
                            'type' => 'credit',
                            'amount' => $wAmount,
                            'balance_before' => $beforeRef,
                            'balance_after' => $afterRef,
                            'description' => 'Pengembalian saldo pencairan dana #' . $wId . ' ditolak',
                            'created_at' => $wDate,
                        ]);
                    }
                    $wCount++;
                }
            }

            // Sinkronkan kolom balance pada tabel stores
            foreach ($runningBalances as $sid => $bal) {
                DB::table('stores')->where('id', $sid)->update(['balance' => $bal]);
            }

            // 32 Notifications (>= 30)
            for ($n = 1; $n <= 32; $n++) {
                $targetUser = ($n <= 8) ? $stores[$n - 1]->user_id : $buyers[($n - 9) % count($buyers)]->id;
                DB::table('notifications')->insert([
                    'user_id' => $targetUser,
                    'type' => $n <= 8 ? 'low_stock' : 'order_status',
                    'data' => json_encode([
                        'title' => $n <= 8 ? 'Peringatan Stok Produk' : 'Pembaruan Status Pesanan',
                        'message' => $n <= 8 ? 'Mohon periksa stok produk yang mendekati batas minimum.' : 'Status pesanan Anda telah diperbarui.',
                    ], JSON_UNESCAPED_UNICODE),
                    'read_at' => $n % 3 === 0 ? $baseNow->format('Y-m-d H:i:s') : null,
                    'created_at' => $baseNow->copy()->subDays($n % 15)->format('Y-m-d H:i:s'),
                    'updated_at' => $baseNow->format('Y-m-d H:i:s'),
                ]);
            }

            // 4 Audit Logs moderasi Admin
            foreach ($stores->take(4) as $aIdx => $st) {
                DB::table('audit_logs')->insert([
                    'admin_id' => $admins[0],
                    'action' => 'approve_store',
                    'target_type' => 'Store',
                    'target_id' => $st->id,
                    'reason' => 'Verifikasi dokumen NIB/identitas UMKM lengkap (' . ($aIdx + 1) . ')',
                    'created_at' => $baseNow->copy()->subMonths(4)->format('Y-m-d H:i:s'),
                ]);
            }
        });
    }
}
