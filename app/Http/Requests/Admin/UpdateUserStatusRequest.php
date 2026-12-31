<?php

/**
 * Tujuan: Form Request validasi perubahan status aktif/nonaktif pengguna oleh Admin.
 */

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required' => 'Status aktif pengguna wajib dipilih.',
            'is_active.boolean' => 'Nilai status aktif tidak valid.',
        ];
    }
}
