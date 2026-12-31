<?php

/**
 * Tujuan: Form Request validasi perubahan peran (role) pengguna oleh Admin.
 */

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['admin', 'seller', 'buyer'])],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran harus berupa admin, seller, atau buyer.',
        ];
    }
}
