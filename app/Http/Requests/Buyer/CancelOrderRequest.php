<?php

/**
 * Tujuan: Form Request validasi pembatalan pesanan oleh Buyer sebelum pembayaran dilakukan.
 */

namespace App\Http\Requests\Buyer;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order|null $order */
        $order = $this->route('order');

        return $this->user() !== null
            && $order !== null
            && $this->user()->can('view', $order);
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancel_reason.required' => 'Alasan pembatalan pesanan wajib diisi.',
            'cancel_reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ];
    }
}
