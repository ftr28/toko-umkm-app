<?php

/**
 * Tujuan: Controller daftar, detail, verifikasi, dan penolakan pembayaran manual oleh Admin Platform.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function verify(
    VerifyPaymentRequest $request,
    Payment $payment
): RedirectResponse {
    $admin = $request->user();

    app(PaymentService::class)->verifyManualPayment(
        $payment,
        $admin->id,
        $admin->role,
        $request->validated()['admin_note'] ?? null
    );

    return redirect()
        ->route('admin.payments.show', $payment)
        ->with('success', 'Pembayaran berhasil diverifikasi dan status pesanan diperbarui menjadi paid.');
}

    /**
     * Menolak pembayaran transfer manual (status enum 'failed'), menyimpan alasan pada admin_note,
     * dan mengembalikan pesanan awaiting_verification menjadi pending_payment tanpa membatalkan stok.
     */
    public function reject(
    RejectPaymentRequest $request,
    Payment $payment
): RedirectResponse {
    $admin = $request->user();

    app(PaymentService::class)->rejectManualPayment(
        $payment,
        $request->validated()['admin_note'],
        $admin->id,
        $admin->role
    );

    return redirect()
        ->route('admin.payments.show', $payment)
        ->with('success', 'Pembayaran ditolak dan alasan penolakan telah disimpan.');
}
}
