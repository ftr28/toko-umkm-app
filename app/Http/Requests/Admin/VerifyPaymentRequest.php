<?php

/**
 * Tujuan: Form Request validasi verifikasi pembayaran manual oleh Admin (hanya catatan opsional).
 */

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_note.max' => 'Catatan admin maksimal 1000 karakter.',
        ];
    }
}
