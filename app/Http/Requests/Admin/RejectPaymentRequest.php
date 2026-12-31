<?php

/**
 * Tujuan: Form Request validasi penolakan pembayaran manual oleh Admin dengan alasan wajib pada admin_note.
 */

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'admin_note' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_note.required' => 'Alasan penolakan pembayaran wajib diisi.',
            'admin_note.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }
}
