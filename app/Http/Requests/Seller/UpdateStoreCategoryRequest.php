<?php

/**
 * Tujuan: Form Request validasi pembaruan etalase internal toko (StoreCategory) oleh Seller pemilik toko.
 */

namespace App\Http\Requests\Seller;

use App\Models\StoreCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateStoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StoreCategory|null $storeCategory */
        $storeCategory = $this->route('store_category');

        return $this->user() !== null
            && $storeCategory !== null
            && $this->user()->can('update', $storeCategory);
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
        /** @var StoreCategory|null $storeCategory */
        $storeCategory = $this->route('store_category');
        $storeId = $this->user()?->store?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:120',
                Rule::unique('store_categories', 'slug')
                    ->where(fn ($query) => $query->where('store_id', $storeId))
                    ->ignore($storeCategory?->id),
            ],
            'sort_order' => ['integer', 'min:0'],
        ];
    }
}
