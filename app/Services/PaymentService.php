<?php

namespace App\Services;

use App\Models\OrderStatusLog;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function uploadManualProof(
        Payment $payment,
        UploadedFile $file,
        int $actorId,
        string $actorRole
    ): Payment {
        $uploadedPath = null;

        try {
            return DB::transaction(function () use (
                $payment,
                $file,
                $actorId,
                $actorRole,
                &$uploadedPath
            ) {
                $lockedPayment = Payment::with('orders')
                    ->whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPayment->method !== 'manual_transfer') {
                    throw ValidationException::withMessages([
                        'proof_image' => 'Unggah bukti hanya berlaku untuk pembayaran transfer manual.',
                    ]);
                }

                if ($lockedPayment->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'proof_image' => "Bukti transfer tidak dapat diunggah untuk pembayaran berstatus '{$lockedPayment->status}'.",
                    ]);
                }

                if ($lockedPayment->proof_image !== null) {
                    throw ValidationException::withMessages([
                        'proof_image' => 'Bukti transfer sudah pernah diunggah sebelumnya.',
                    ]);
                }

                $uploadedPath = $file->store('payment-proofs', 'public');

                if (!$uploadedPath) {
                    throw new \RuntimeException('Gagal menyimpan bukti transfer.');
                }

                $lockedPayment->update([
                    'proof_image' => $uploadedPath,
                ]);

                foreach ($lockedPayment->orders as $order) {
                    if ($order->status === 'pending_payment') {
                        $order->update([
                            'status' => 'awaiting_verification',
                        ]);

                        OrderStatusLog::create([
                            'order_id' => $order->id,
                            'from_status' => 'pending_payment',
                            'to_status' => 'awaiting_verification',
                            'changed_by' => $actorId,
                            'actor_role' => $actorRole,
                            'notes' => "Bukti transfer diunggah untuk grup pembayaran {$lockedPayment->payment_group_code}.",
                            'created_at' => now(),
                        ]);
                    }
                }

                return $lockedPayment->fresh('orders');
            });
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $e;
        }
    }

public function verifyManualPayment(
    Payment $payment,
    int $actorId,
    string $actorRole,
    ?string $note = null
): Payment {
    return DB::transaction(function () use (
        $payment,
        $actorId,
        $actorRole,
        $note
    ) {
        $lockedPayment = Payment::with('orders')
            ->whereKey($payment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPayment->method !== 'manual_transfer') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pembayaran transfer manual yang dapat diverifikasi secara manual.',
            ]);
        }

        if ($lockedPayment->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => "Pembayaran berstatus '{$lockedPayment->status}' tidak dapat diverifikasi ulang.",
            ]);
        }

        $lockedPayment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'admin_note' => $note ?? $lockedPayment->admin_note,
        ]);

        foreach ($lockedPayment->orders as $order) {
            if (in_array($order->status, [
                'pending_payment',
                'awaiting_verification'
            ], true)) {
                $fromStatus = $order->status;

                $order->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'paid',
                    'changed_by' => $actorId,
                    'actor_role' => $actorRole,
                    'notes' => $note ?: "Pembayaran manual {$lockedPayment->payment_group_code} diverifikasi oleh Admin.",
                    'created_at' => now(),
                ]);
            }
        }

        return $lockedPayment;
    });
}

public function rejectManualPayment(
    Payment $payment,
    string $reason,
    int $actorId,
    string $actorRole
): Payment {
    return DB::transaction(function () use (
        $payment,
        $reason,
        $actorId,
        $actorRole
    ) {
        $lockedPayment = Payment::with('orders')
            ->whereKey($payment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPayment->method !== 'manual_transfer') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pembayaran transfer manual yang dapat ditolak secara manual.',
            ]);
        }

        if ($lockedPayment->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => "Pembayaran berstatus '{$lockedPayment->status}' tidak dapat ditolak.",
            ]);
        }

        $lockedPayment->update([
            'status' => 'failed',
            'admin_note' => $reason,
        ]);

        foreach ($lockedPayment->orders as $order) {
            if ($order->status === 'awaiting_verification') {
                $order->update([
                    'status' => 'pending_payment',
                ]);

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => 'awaiting_verification',
                    'to_status' => 'pending_payment',
                    'changed_by' => $actorId,
                    'actor_role' => $actorRole,
                    'notes' => "Pembayaran manual ditolak: {$reason}",
                    'created_at' => now(),
                ]);
            }
        }

        return $lockedPayment;
    });
}
}