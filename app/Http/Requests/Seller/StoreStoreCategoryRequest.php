<?php

/**
 * Tujuan: Form Request validasi pembuatan etalase internal toko (StoreCategory) oleh Seller pemilik toko.
 */

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreStoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSeller() && $this->user()->store !== null;
    }

    protected function prepareForValidation(): void
    {
        $slugSource = $this->filled('slug') ? $this->input('slug') : $this->input('name');

        $this->merge([
            'slug' => Str::slug((string) $slugSource),
            'sort_order' => $this->input('sort_order', 0),
        ]);
    }

    public function rules(): array
    {
        $storeId = $this->user()?->store?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:120',
                Rule::unique('store_categories', 'slug')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'sort_order' => ['integer', 'min:0'],
        ];
    }
}
