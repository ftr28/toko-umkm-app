<?php

/**
 * Tujuan: Form Request validasi pembaruan status pesanan oleh Seller (dengan aturan transisi yang ketat).
 */

namespace App\Http\Requests\Seller;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    /**
     * Daftar transisi status yang diizinkan bagi Seller.
     */
    public const ALLOWED_TRANSITIONS = [
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
    ];

    public function authorize(): bool
    {
        /** @var Order|null $order */
        $order = $this->route('order');

        return $this->user() !== null
            && $order !== null
            && $this->user()->can('updateStatus', $order);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['processing', 'shipped', 'cancelled'])],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:100'],
            'cancel_reason' => ['nullable', 'required_if:status,cancelled', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pesanan wajib dipilih.',
            'status.in' => 'Status tujuan tidak diizinkan untuk penjual.',
            'tracking_number.required_if' => 'Nomor resi wajib diisi saat mengubah status menjadi dikirim (shipped).',
            'tracking_number.max' => 'Nomor resi maksimal 100 karakter.',
            'cancel_reason.required_if' => 'Alasan pembatalan wajib diisi saat membatalkan pesanan.',
            'cancel_reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
