<?php

/**
 * Tujuan: Form Request validasi pembaruan data produk oleh Seller pemilik toko.
 */

namespace App\Http\Requests\Seller;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $this->user() !== null
            && $product !== null
            && $this->user()->can('update', $product);
    }

    protected function prepareForValidation(): void
    {
        $slugSource = $this->filled('slug') ? $this->input('slug') : $this->input('name');

        $this->merge([
            'slug' => Str::slug((string) $slugSource),
            'min_stock' => $this->filled('min_stock') ? $this->input('min_stock') : 5,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $storeId = $this->user()?->store?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'store_category_id' => [
                'nullable',
                'integer',
                Rule::exists('store_categories', 'id')->where(fn ($query) => $query->where('store_id', $storeId)),
            ],
            'sku' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'weight_gram' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'primary_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'slug.unique' => 'Slug produk sudah digunakan, silakan gunakan nama atau slug lain.',
            'category_id.required' => 'Kategori global wajib dipilih.',
            'category_id.exists' => 'Kategori global yang dipilih tidak valid.',
            'store_category_id.exists' => 'Etalase toko tidak valid atau bukan milik toko Anda.',
            'description.required' => 'Deskripsi produk wajib diisi.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.numeric' => 'Harga produk harus berupa angka.',
            'price.min' => 'Harga produk tidak boleh negatif.',
            'discount_price.numeric' => 'Harga diskon harus berupa angka.',
            'discount_price.min' => 'Harga diskon tidak boleh negatif.',
            'discount_price.lte' => 'Harga diskon tidak boleh melebihi harga normal.',
            'min_stock.integer' => 'Batas stok minimum harus berupa bilangan bulat.',
            'min_stock.min' => 'Batas stok minimum tidak boleh negatif.',
            'weight_gram.required' => 'Berat produk wajib diisi.',
            'weight_gram.integer' => 'Berat produk harus berupa bilangan bulat (gram).',
            'weight_gram.min' => 'Berat produk tidak boleh negatif.',
            'primary_image.image' => 'File harus berupa gambar yang valid.',
            'primary_image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'primary_image.max' => 'Ukuran gambar maksimal 2 MB (2048 KB).',
        ];
    }
}
