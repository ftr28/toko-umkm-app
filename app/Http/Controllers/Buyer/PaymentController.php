<?php

/**
 * Tujuan: Controller manajemen pembayaran milik Buyer (daftar, detail, dan unggah bukti transfer manual).
 */

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\UploadPaymentProofRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const ALL_STATUSES = ['pending', 'paid', 'failed', 'expired', 'refunded'];

    /**
     * Menampilkan daftar pembayaran milik Buyer yang login melalui relasi grup pesanan.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAnyBuyer', Payment::class);

        $userId = $request->user()->id;
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $payments = Payment::query()
            ->whereHas('orders', fn ($query) => $query->where('buyer_id', $userId))
            ->with(['orders' => fn ($query) => $query->select('id', 'order_number', 'payment_group_code', 'buyer_id', 'store_id', 'status', 'total_amount')->with('store:id,name')])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('payment_group_code', 'like', "%{$search}%")
                        ->orWhereHas('orders', fn ($orderQ) => $orderQ->where('order_number', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, self::ALL_STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = self::ALL_STATUSES;

        return view('buyer.payments.index', compact('payments', 'statuses', 'search', 'status'));
    }

    /**
     * Menampilkan detail pembayaran grup milik Buyer beserta seluruh pesanan terkait.
     */
    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load([
            'orders' => fn ($query) => $query->with('store:id,name'),
        ]);

        return view('buyer.payments.show', compact('payment'));
    }

    /**
     * Mengunggah bukti transfer manual untuk pembayaran pending milik Buyer dan menyinkronkan pesanan ke awaiting_verification.
     */
    public function uploadProof(
    UploadPaymentProofRequest $request,
    Payment $payment
): RedirectResponse {
    $this->authorize('view', $payment);

    $user = $request->user();

    app(PaymentService::class)->uploadManualProof(
        $payment,
        $request->file('proof_image'),
        $user->id,
        $user->role
    );

    return redirect()
        ->route('buyer.payments.show', $payment)
        ->with('success', 'Bukti transfer berhasil diunggah dan menunggu verifikasi Admin.');
}
}
