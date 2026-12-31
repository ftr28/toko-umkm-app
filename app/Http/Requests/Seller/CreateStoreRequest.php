<?php

/**
 * Tujuan: Form Request validasi pendaftaran toko UMKM baru oleh Seller (maksimal satu toko per Seller).
 */

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isSeller()
            && ! $user->store()->withTrashed()->exists();
    }

    protected function prepareForValidation(): void
    {
        $slugSource = $this->filled('slug') ? $this->input('slug') : $this->input('name');

        $this->merge([
            'slug' => Str::slug((string) $slugSource),
            'is_open' => $this->boolean('is_open', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('stores', 'slug')],
            'business_category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'phone' => ['required', 'string', 'max:20'],
            'operating_hours' => ['nullable', 'string', 'max:100'],
            'province_id' => ['required', 'integer', 'min:1'],
            'city_id' => ['required', 'integer', 'min:1'],
            'address' => ['required', 'string'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:255'],
            'is_open' => ['boolean'],
        ];
    }
}
