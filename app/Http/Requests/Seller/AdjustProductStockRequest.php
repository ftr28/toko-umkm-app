<?php

/**
 * Tujuan: Form Request validasi penyesuaian stok produk (in, out, adjustment) beserta catatan kartu stok.
 */

namespace App\Http\Requests\Seller;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustProductStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $this->user() !== null
            && $product !== null
            && $this->user()->can('adjustStock', $product);
    }

    public function rules(): array
    {
        $minQty = $this->input('type') === 'adjustment' ? 0 : 1;

        return [
            'type' => ['required', Rule::in(['in', 'out', 'adjustment'])],
            'quantity' => ['required', 'integer', "min:{$minQty}"],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis penyesuaian stok wajib dipilih.',
            'type.in' => 'Jenis penyesuaian stok harus berupa in, out, atau adjustment.',
            'quantity.required' => 'Jumlah stok wajib diisi.',
            'quantity.integer' => 'Jumlah stok harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah stok tidak boleh negatif (minimal 1 untuk stok masuk/keluar).',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
