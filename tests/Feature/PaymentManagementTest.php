<?php

/**
 * Tujuan: Feature Test untuk manajemen pembayaran Buyer (lihat & unggah bukti) dan verifikasi/penolakan manual oleh Admin.
 * Menggunakan DatabaseTransactions dan Storage::fake('public') agar data dan disk asli tetap aman.
 */

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function createGroupedManualPayment(User $buyer, int $orderCount = 2): array
    {
        $groupCode = 'PAY-TEST-' . uniqid();
        $stores = Store::limit($orderCount)->get();
        $orders = [];
        $totalAmount = 0;

        foreach ($stores as $idx => $store) {
            $subtotal = 50000 + ($idx * 10000);
            $total = $subtotal + 10000;
            $totalAmount += $total;

            $orders[] = Order::create([
                'order_number' => 'INV/PAYTEST/' . uniqid(),
                'payment_group_code' => $groupCode,
                'buyer_id' => $buyer->id,
                'store_id' => $store->id,
                'shipping_address_snapshot' => [
                    'recipient_name' => $buyer->name,
                    'phone' => '081200000000',
                    'address_detail' => 'Jl. Test Pembayaran No. 1',
                ],
                'courier_name' => 'JNE Express',
                'courier_service' => 'REG',
                'shipping_cost' => 10000,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'platform_fee' => 0,
                'total_amount' => $total,
                'status' => 'pending_payment',
            ]);
        }

        $payment = Payment::create([
            'payment_group_code' => $groupCode,
            'method' => 'manual_transfer',
            'channel' => 'bca_manual',
            'amount' => $totalAmount,
            'status' => 'pending',
        ]);

        return [$payment, $orders];
    }

    private function fakePng(string $name, int $extraBytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        if ($extraBytes > 0) {
            $png .= str_repeat("\0", $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_authorization_blocks_guest_inactive_seller_and_other_buyer(): void
    {
        $this->get('/buyer/payments')->assertRedirect('/login');
        $this->get('/admin/payments')->assertRedirect('/login');

        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $buyer1 = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $buyer2 = User::where('email', 'buyer2@tokokita.test')->firstOrFail();

        $this->actingAs($seller)->get('/buyer/payments')->assertForbidden();
        $this->actingAs($seller)->get('/admin/payments')->assertForbidden();
        $this->actingAs($buyer1)->get('/admin/payments')->assertForbidden();

        $inactive = User::create([
            'name' => 'Inactive Test',
            'email' => 'inactive-pay-' . uniqid() . '@tokokita.test',
            'password' => Hash::make('secret123'),
            'role' => 'buyer',
            'is_active' => false,
        ]);
        $this->actingAs($inactive)->get('/buyer/payments')->assertRedirect('/login');

        [$payment] = $this->createGroupedManualPayment($buyer1, 1);
        $this->actingAs($buyer1)->get("/buyer/payments/{$payment->id}")->assertOk();
        $this->actingAs($buyer2)->get("/buyer/payments/{$payment->id}")->assertForbidden();
    }

    public function test_buyer_can_upload_proof_and_sync_grouped_orders_and_blocks_invalid_files(): void
    {
        Storage::fake('public');

        $buyer1 = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $buyer2 = User::where('email', 'buyer2@tokokita.test')->firstOrFail();
        [$payment, $orders] = $this->createGroupedManualPayment($buyer1, 2);
        $originalAmount = (float) $payment->amount;

        // Format tidak valid & ukuran berlebih ditolak.
        $this->actingAs($buyer1)->post("/buyer/payments/{$payment->id}/proof", [
            'proof_image' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('proof_image');

        $this->actingAs($buyer1)->post("/buyer/payments/{$payment->id}/proof", [
            'proof_image' => $this->fakePng('besar.png', 2200 * 1024),
        ])->assertSessionHasErrors('proof_image');

        // Buyer lain tidak boleh upload.
        $this->actingAs($buyer2)->post("/buyer/payments/{$payment->id}/proof", [
            'proof_image' => $this->fakePng('bukti.png'),
        ])->assertForbidden();

        // Upload valid (abaikan manipulasi amount/status).
        $this->actingAs($buyer1)->post("/buyer/payments/{$payment->id}/proof", [
            'proof_image' => $this->fakePng('bukti.png'),
            'amount' => 1,
            'status' => 'paid',
        ])->assertRedirect("/buyer/payments/{$payment->id}")->assertSessionHas('success');

        $payment->refresh();
        $this->assertNotNull($payment->proof_image);
        $this->assertSame('pending', $payment->status);
        $this->assertEquals($originalAmount, (float) $payment->amount);
        Storage::disk('public')->assertExists($payment->proof_image);

        foreach ($orders as $order) {
            $this->assertSame('awaiting_verification', $order->fresh()->status);
            $this->assertDatabaseHas('order_status_logs', [
                'order_id' => $order->id,
                'from_status' => 'pending_payment',
                'to_status' => 'awaiting_verification',
                'changed_by' => $buyer1->id,
                'actor_role' => 'buyer',
            ]);
        }

        // Upload ganda ditolak agar tidak menimpa bukti lama.
        $this->actingAs($buyer1)->post("/buyer/payments/{$payment->id}/proof", [
            'proof_image' => $this->fakePng('bukti2.png'),
        ])->assertSessionHasErrors('proof_image');
    }

    public function test_admin_can_verify_manual_payment_atomically_and_cannot_verify_twice_or_reject_after(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        [$payment, $orders] = $this->createGroupedManualPayment($buyer, 2);
        $originalAmount = (float) $payment->amount;

        // Simulasikan kedua order sudah awaiting_verification.
        foreach ($orders as $order) {
            $order->update(['status' => 'awaiting_verification']);
        }

        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee($payment->payment_group_code);
        $this->actingAs($admin)->get("/admin/payments/{$payment->id}")->assertOk();

        // Verifikasi sah (abaikan manipulasi amount).
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/verify", [
            'admin_note' => 'Mutasi bank sesuai',
            'amount' => 1,
        ])->assertRedirect("/admin/payments/{$payment->id}")->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertEquals($originalAmount, (float) $payment->amount);

        foreach ($orders as $order) {
            $this->assertSame('paid', $order->fresh()->status);
            $this->assertDatabaseHas('order_status_logs', [
                'order_id' => $order->id,
                'from_status' => 'awaiting_verification',
                'to_status' => 'paid',
                'changed_by' => $admin->id,
                'actor_role' => 'admin',
            ]);
        }

        // Verifikasi ganda & penolakan setelah lunas ditolak.
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/verify")->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/reject", [
            'admin_note' => 'Terlambat tolak',
        ])->assertSessionHasErrors('status');
    }

    public function test_admin_can_reject_manual_payment_with_reason_and_cannot_reject_twice_or_verify_after(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        [$payment, $orders] = $this->createGroupedManualPayment($buyer, 1);
        $orders[0]->update(['status' => 'awaiting_verification']);

        // Alasan penolakan wajib.
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/reject", [
            'admin_note' => '',
        ])->assertSessionHasErrors('admin_note');

        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/reject", [
            'admin_note' => 'Nominal transfer tidak sesuai',
        ])->assertRedirect("/admin/payments/{$payment->id}")->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('failed', $payment->status);
        $this->assertSame('Nominal transfer tidak sesuai', $payment->admin_note);
        $this->assertSame('pending_payment', $orders[0]->fresh()->status);
        $this->assertSame(1, OrderStatusLog::where('order_id', $orders[0]->id)->where('to_status', 'pending_payment')->count());

        // Penolakan ganda & verifikasi setelah ditolak gagal.
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/reject", [
            'admin_note' => 'Tolak lagi',
        ])->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/verify")->assertSessionHasErrors('status');
    }
}
