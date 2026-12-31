<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Detail Produk: {{ $product->name }}</h2>
                <p class="mt-0.5 text-sm text-gray-500 font-mono">{{ $product->slug }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('seller.products.edit', $product) }}"
                    class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-sm transition">
                    Edit Produk
                </a>
                <form method="POST" action="{{ route('seller.products.destroy', $product) }}"
                    onsubmit="return confirm('Hapus produk ini? Riwayat transaksi tetap tersimpan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-xl hover:bg-red-700 shadow-sm transition">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Informasi Produk --}}
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    @if ($product->primaryImage)
                        <img src="{{ asset('storage/' . $product->primaryImage->image_path) }}" alt="{{ $product->name }}"
                            class="w-full h-60 object-cover rounded-xl border border-gray-200">
                    @else
                        <div class="w-full h-60 rounded-xl bg-gray-100 border border-dashed border-gray-300 flex flex-col items-center justify-center text-sm text-gray-400">
                            <svg class="w-8 h-8 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Belum ada gambar
                        </div>
                    @endif
                </div>

                <dl class="md:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori Global</dt>
                        <dd class="mt-0.5 font-semibold text-gray-900">{{ $product->category?->name ?? '-' }}</dd>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Etalase Toko</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $product->storeCategory?->name ?? '-' }}</dd>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">SKU</dt>
                        <dd class="mt-0.5 font-mono text-gray-900">{{ $product->sku ?? '-' }}</dd>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Berat</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $product->weight_gram }} gram</dd>
                    </div>
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-100">
                        <dt class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Harga Normal</dt>
                        <dd class="mt-0.5 font-bold text-emerald-900 text-base">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</dd>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Harga Diskon</dt>
                        <dd class="mt-0.5 font-semibold text-emerald-700">
                            {{ $product->discount_price !== null ? 'Rp ' . number_format((float) $product->discount_price, 0, ',', '.') : '-' }}
                        </dd>
                    </div>
                    <div class="p-3 rounded-lg {{ $product->isLowStock() ? 'bg-red-50 border border-red-100' : 'bg-gray-50' }}">
                        <dt class="text-xs font-medium {{ $product->isLowStock() ? 'text-red-700' : 'text-gray-500' }} uppercase tracking-wider">Stok</dt>
                        <dd class="mt-0.5">
                            <span class="font-bold text-base {{ $product->isLowStock() ? 'text-red-700' : 'text-gray-900' }}">{{ $product->stock }}</span>
                            <span class="text-xs text-gray-500 ml-1">(Min: {{ $product->min_stock }})</span>
                        </dd>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $product->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </dd>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Deskripsi</dt>
                        <dd class="text-gray-800 whitespace-pre-line leading-relaxed">{{ $product->description }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Form Penyesuaian Stok --}}
            <form method="POST" action="{{ route('seller.products.adjustStock', $product) }}"
                class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <h3 class="text-base font-bold text-gray-900">Penyesuaian Stok</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Setiap perubahan stok dicatat secara atomik pada riwayat mutasi stok.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-start">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700">Jenis</label>
                        <select id="type" name="type"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            <option value="in" {{ old('type') === 'in' ? 'selected' : '' }}>Stok Masuk (+)</option>
                            <option value="out" {{ old('type') === 'out' ? 'selected' : '' }}>Stok Keluar (-)</option>
                            <option value="adjustment" {{ old('type') === 'adjustment' ? 'selected' : '' }}>Stok Opname (=)</option>
                        </select>
                        @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="quantity" class="block text-sm font-medium text-gray-700">Jumlah</label>
                        <input type="number" id="quantity" name="quantity" value="{{ old('quantity', 1) }}" min="0" required
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        @error('quantity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700">Catatan</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Restok dari gudang"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        @error('notes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                    <a href="{{ route('seller.products.index') }}"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                        Kembali ke Daftar
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
                        Simpan Stok
                    </button>
                </div>
            </form>

            {{-- Riwayat Mutasi Stok Terbaru --}}
            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-900">Riwayat Mutasi Stok Terbaru</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($product->stockMutations->isEmpty())
                        <p class="p-6 text-sm text-gray-500 text-center">Belum ada riwayat mutasi stok.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Waktu</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Jenis</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Sebelum &rarr; Sesudah</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Catatan</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($product->stockMutations as $mutation)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $mutation->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 font-medium">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $mutation->type === 'in' ? 'bg-emerald-100 text-emerald-800' : ($mutation->type === 'out' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                                {{ $mutation->type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-semibold">{{ $mutation->quantity }}</td>
                                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $mutation->stock_before }} &rarr; {{ $mutation->stock_after }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $mutation->notes ?? '-' }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $mutation->creator?->name ?? 'Sistem' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
