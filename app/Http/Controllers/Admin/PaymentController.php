<?php

/**
 * Tujuan: Controller daftar, detail, verifikasi, dan penolakan pembayaran manual oleh Admin Platform.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const ALL_STATUSES = ['pending', 'paid', 'failed', 'expired', 'refunded'];

    private const ALL_METHODS = ['gateway', 'manual_transfer'];

    /**
     * Menampilkan daftar seluruh pembayaran dengan pencarian, filter status/metode, dan pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAnyAdmin', Payment::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $method = $request->query('method');

        $payments = Payment::query()
            ->with(['orders' => fn ($query) => $query->select('id', 'order_number', 'payment_group_code', 'buyer_id', 'store_id', 'status', 'total_amount')->with(['buyer:id,name', 'store:id,name'])])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('payment_group_code', 'like', "%{$search}%")
                        ->orWhereHas('orders', function ($orderQ) use ($search) {
                            $orderQ->where('order_number', 'like', "%{$search}%")
                                ->orWhereHas('buyer', fn ($buyerQ) => $buyerQ->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->when(in_array($status, self::ALL_STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($method, self::ALL_METHODS, true), fn ($query) => $query->where('method', $method))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = self::ALL_STATUSES;
        $methods = self::ALL_METHODS;

        return view('admin.payments.index', compact('payments', 'statuses', 'methods', 'search', 'status', 'method'));
    }

    /**
     * Menampilkan detail pembayaran beserta data Buyer, pesanan terkait, dan bukti transfer.
     */
    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load([
            'orders' => fn ($query) => $query->with(['buyer:id,name,email,phone', 'store:id,name']),
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    /**
     * Memverifikasi pembayaran transfer manual secara atomik dan menyinkronkan seluruh pesanan terkait menjadi paid.
     */
    public function verify(VerifyPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $admin = $request->user();
        $note = $request->validated()['admin_note'] ?? null;
        $errorMessage = null;

        DB::transaction(function () use ($payment, $admin, $note, &$errorMessage) {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::with('orders')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->method !== 'manual_transfer') {
                $errorMessage = 'Hanya pembayaran transfer manual yang dapat diverifikasi secara manual.';

                return;
            }

            if ($lockedPayment->status !== 'pending') {
                $errorMessage = "Pembayaran berstatus '{$lockedPayment->status}' tidak dapat diverifikasi ulang.";

                return;
            }

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'admin_note' => $note ?? $lockedPayment->admin_note,
            ]);

            foreach ($lockedPayment->orders as $order) {
                if (in_array($order->status, ['pending_payment', 'awaiting_verification'], true)) {
                    $fromStatus = $order->status;
                    $order->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    OrderStatusLog::create([
                        'order_id' => $order->id,
                        'from_status' => $fromStatus,
                        'to_status' => 'paid',
                        'changed_by' => $admin->id,
                        'actor_role' => $admin->role,
                        'notes' => $note ?: "Pembayaran manual {$lockedPayment->payment_group_code} diverifikasi oleh Admin.",
                        'created_at' => now(),
                    ]);
                }
            }
        });

        if ($errorMessage) {
            return redirect()
                ->route('admin.payments.show', $payment)
                ->withErrors(['status' => $errorMessage]);
        }

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran berhasil diverifikasi dan status pesanan diperbarui menjadi paid.');
    }

    /**
     * Menolak pembayaran transfer manual (status enum 'failed'), menyimpan alasan pada admin_note,
     * dan mengembalikan pesanan awaiting_verification menjadi pending_payment tanpa membatalkan stok.
     */
    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $admin = $request->user();
        $reason = $request->validated()['admin_note'];
        $errorMessage = null;

        DB::transaction(function () use ($payment, $admin, $reason, &$errorMessage) {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::with('orders')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->method !== 'manual_transfer') {
                $errorMessage = 'Hanya pembayaran transfer manual yang dapat ditolak secara manual.';

                return;
            }

            if ($lockedPayment->status !== 'pending') {
                $errorMessage = "Pembayaran berstatus '{$lockedPayment->status}' tidak dapat ditolak.";

                return;
            }

            $lockedPayment->update([
                'status' => 'failed',
                'admin_note' => $reason,
            ]);

            foreach ($lockedPayment->orders as $order) {
                if ($order->status === 'awaiting_verification') {
                    $order->update(['status' => 'pending_payment']);

                    OrderStatusLog::create([
                        'order_id' => $order->id,
                        'from_status' => 'awaiting_verification',
                        'to_status' => 'pending_payment',
                        'changed_by' => $admin->id,
                        'actor_role' => $admin->role,
                        'notes' => "Pembayaran manual ditolak: {$reason}",
                        'created_at' => now(),
                    ]);
                }
            }
        });

        if ($errorMessage) {
            return redirect()
                ->route('admin.payments.show', $payment)
                ->withErrors(['status' => $errorMessage]);
        }

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran ditolak dan alasan penolakan telah disimpan.');
    }
}
