<?php

/**
 * Tujuan: Feature Test untuk manajemen pesanan Seller & Buyer, otorisasi lintas pengguna,
 * transisi status, log status, pembatalan atomik, dan pencegahan pengembalian stok ganda.
 */

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function makeOrder(User $buyer, int $storeId, Product $product, string $status): Order
    {
        $unique = uniqid();
        $qty = 2;
        $subtotal = (float) $product->price * $qty;

        $order = Order::create([
            'order_number' => 'INV/TEST/' . $unique,
            'payment_group_code' => 'PAY-TEST-' . $unique,
            'buyer_id' => $buyer->id,
            'store_id' => $storeId,
            'shipping_address_snapshot' => [
                'recipient_name' => $buyer->name,
                'phone' => '081200000000',
                'address_detail' => 'Jl. Pengujian No. 1',
            ],
            'courier_name' => 'JNE Express',
            'courier_service' => 'REG',
            'shipping_cost' => 15000,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'platform_fee' => 0,
            'total_amount' => $subtotal + 15000,
            'status' => $status,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => null,
            'product_name_snapshot' => $product->name,
            'price_snapshot' => $product->price,
            'weight_snapshot' => $product->weight_gram,
            'quantity' => $qty,
            'subtotal' => $subtotal,
        ]);

        return $order;
    }

    public function test_guest_and_inactive_and_wrong_role_are_blocked(): void
    {
        $this->get('/seller/orders')->assertRedirect('/login');
        $this->get('/buyer/orders')->assertRedirect('/login');

        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();

        $this->actingAs($buyer)->get('/seller/orders')->assertForbidden();
        $this->actingAs($seller)->get('/buyer/orders')->assertForbidden();
        $this->actingAs($admin)->get('/seller/orders')->assertForbidden();
        $this->actingAs($admin)->get('/buyer/orders')->assertForbidden();

        $inactive = User::create([
            'name' => 'Inactive Buyer',
            'email' => 'inactive-' . uniqid() . '@tokokita.test',
            'password' => Hash::make('secret123'),
            'role' => 'buyer',
            'is_active' => false,
        ]);

        $this->actingAs($inactive)->get('/buyer/orders')->assertRedirect('/login');
    }

    public function test_seller_and_buyer_only_see_own_orders_and_block_cross_access(): void
    {
        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();
        $buyer1 = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $buyer2 = User::where('email', 'buyer2@tokokita.test')->firstOrFail();

        $ownSellerOrder = $seller1->store->orders()->firstOrFail();
        $otherSellerOrder = $seller2->store->orders()->firstOrFail();

        $this->actingAs($seller1)->get('/seller/orders?search=' . $ownSellerOrder->order_number)
            ->assertOk()
            ->assertSee($ownSellerOrder->order_number);

        $this->actingAs($seller1)->get("/seller/orders/{$ownSellerOrder->id}")->assertOk();
        $this->actingAs($seller1)->get("/seller/orders/{$otherSellerOrder->id}")->assertForbidden();

        $ownBuyerOrder = $buyer1->orders()->firstOrFail();
        $otherBuyerOrder = $buyer2->orders()->firstOrFail();

        $this->actingAs($buyer1)->get('/buyer/orders?search=' . $ownBuyerOrder->order_number)
            ->assertOk()
            ->assertSee($ownBuyerOrder->order_number);

        $this->actingAs($buyer1)->get("/buyer/orders/{$ownBuyerOrder->id}")->assertOk();
        $this->actingAs($buyer1)->get("/buyer/orders/{$otherBuyerOrder->id}")->assertForbidden();
    }

    public function test_seller_status_transitions_validation_and_field_tampering_protection(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $product = $seller->store->products()->firstOrFail();
        $order = $this->makeOrder($buyer, $seller->store->id, $product, 'paid');
        $originalTotal = (float) $order->total_amount;

        // Status tidak valid ditolak.
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'completed',
        ])->assertSessionHasErrors('status');

        // paid -> shipped langsung tanpa processing ditolak.
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'shipped',
            'tracking_number' => 'JNE123456',
        ])->assertSessionHasErrors('status');

        // Transisi sah: paid -> processing (abaikan manipulasi store_id, buyer_id, total_amount).
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'processing',
            'store_id' => 999,
            'buyer_id' => 999,
            'total_amount' => 1,
            'notes' => 'Pesanan sedang dikemas',
        ])->assertRedirect("/seller/orders/{$order->id}")->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('processing', $order->status);
        $this->assertSame($seller->store->id, $order->store_id);
        $this->assertSame($buyer->id, $order->buyer_id);
        $this->assertEquals($originalTotal, (float) $order->total_amount);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'from_status' => 'paid',
            'to_status' => 'processing',
            'changed_by' => $seller->id,
            'actor_role' => 'seller',
        ]);

        // shipped wajib nomor resi.
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'shipped',
        ])->assertSessionHasErrors('tracking_number');

        // Transisi sah: processing -> shipped.
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'shipped',
            'tracking_number' => 'RESI-UJI-001',
        ])->assertRedirect("/seller/orders/{$order->id}")->assertSessionHas('success');

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame('RESI-UJI-001', $order->fresh()->tracking_number);

        // Buyer tidak boleh memanggil route update status Seller.
        $this->actingAs($buyer)->patch("/seller/orders/{$order->id}/status", [
            'status' => 'processing',
        ])->assertForbidden();

        // Buyer mengonfirmasi pesanan diterima: shipped -> completed.
        $this->actingAs($buyer)->patch("/buyer/orders/{$order->id}/confirm-received")
            ->assertRedirect("/buyer/orders/{$order->id}")
            ->assertSessionHas('success');

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(3, OrderStatusLog::where('order_id', $order->id)->count());
    }

    public function test_buyer_cancel_restores_stock_once_and_rejects_double_cancel(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $product = $seller->store->products()->where('has_variants', false)->firstOrFail();
        $initialStock = (int) $product->stock;

        $order = $this->makeOrder($buyer, $seller->store->id, $product, 'pending_payment');

        // Pembatalan pertama berhasil dan mengembalikan stok +2.
        $this->actingAs($buyer)->patch("/buyer/orders/{$order->id}/cancel", [
            'cancel_reason' => 'Berubah pikiran',
        ])->assertRedirect("/buyer/orders/{$order->id}")->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($initialStock + 2, $product->fresh()->stock);
        $this->assertSame(1, StockMutation::where('reference_type', 'order_cancel')->where('reference_id', $order->id)->count());

        // Pembatalan kedua ditolak dan stok tidak bertambah lagi.
        $this->actingAs($buyer)->patch("/buyer/orders/{$order->id}/cancel", [
            'cancel_reason' => 'Coba batal lagi',
        ])->assertSessionHasErrors('cancel_reason');

        $this->assertSame($initialStock + 2, $product->fresh()->stock);
        $this->assertSame(1, StockMutation::where('reference_type', 'order_cancel')->where('reference_id', $order->id)->count());
    }

    public function test_seller_filter_by_status_works(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();

        $this->actingAs($seller)
            ->get('/seller/orders?status=completed')
            ->assertOk()
            ->assertSee('Daftar Pesanan Masuk');
    }
}
