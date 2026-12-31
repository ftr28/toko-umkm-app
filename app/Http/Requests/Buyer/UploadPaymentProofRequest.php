<?php

/**
 * Tujuan: Form Request validasi unggah bukti transfer manual oleh Buyer.
 */

namespace App\Http\Requests\Buyer;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Payment|null $payment */
        $payment = $this->route('payment');

        return $this->user() !== null
            && $payment !== null
            && $this->user()->can('view', $payment);
    }

    public function rules(): array
    {
        return [
            'proof_image' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'proof_image.required' => 'File bukti transfer wajib diunggah.',
            'proof_image.file' => 'Bukti transfer harus berupa file yang valid.',
            'proof_image.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau PDF.',
            'proof_image.max' => 'Ukuran bukti transfer maksimal 2 MB (2048 KB).',
        ];
    }
}
