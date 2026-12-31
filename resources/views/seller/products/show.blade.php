<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Produk: {{ $product->name }}</h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('seller.products.edit', $product) }}"
                    class="px-4 py-2 text-xs font-semibold text-white uppercase bg-indigo-600 rounded-md hover:bg-indigo-700">
                    Edit Produk
                </a>
                <form method="POST" action="{{ route('seller.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini? Riwayat transaksi tetap tersimpan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 text-xs font-semibold text-white uppercase bg-red-600 rounded-md hover:bg-red-700">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            {{-- Informasi Produk --}}
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    @if ($product->primaryImage)
                        <img src="{{ asset('storage/' . $product->primaryImage->image_path) }}" alt="{{ $product->name }}"
                            class="w-full h-56 object-cover rounded-lg border border-gray-200">
                    @else
                        <div class="w-full h-56 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center text-sm text-gray-400">
                            Belum ada gambar
                        </div>
                    @endif
                </div>

                <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><span class="font-medium text-gray-600">Nama:</span> <span class="text-gray-900">{{ $product->name }}</span></div>
                    <div><span class="font-medium text-gray-600">Slug:</span> <span class="text-gray-900">{{ $product->slug }}</span></div>
                    <div><span class="font-medium text-gray-600">Kategori:</span> <span class="text-gray-900">{{ $product->category?->name ?? '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">Etalase Toko:</span> <span class="text-gray-900">{{ $product->storeCategory?->name ?? '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">SKU:</span> <span class="text-gray-900">{{ $product->sku ?? '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">Berat:</span> <span class="text-gray-900">{{ $product->weight_gram }} gram</span></div>
                    <div><span class="font-medium text-gray-600">Harga Normal:</span> <span class="text-gray-900 font-semibold">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span></div>
                    <div><span class="font-medium text-gray-600">Harga Diskon:</span> <span class="text-emerald-700">{{ $product->discount_price !== null ? 'Rp ' . number_format((float) $product->discount_price, 0, ',', '.') : '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">Stok:</span>
                        <span class="font-semibold {{ $product->isLowStock() ? 'text-red-700' : 'text-gray-900' }}">{{ $product->stock }}</span>
                        <span class="text-xs text-gray-500">(Min: {{ $product->min_stock }})</span>
                    </div>
                    <div><span class="font-medium text-gray-600">Status:</span>
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $product->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="sm:col-span-2 pt-2 border-t border-gray-100">
                        <span class="font-medium text-gray-600 block mb-1">Deskripsi:</span>
                        <p class="text-gray-800 whitespace-pre-line">{{ $product->description }}</p>
                    </div>
                </div>
            </div>

            {{-- Form Penyesuaian Stok --}}
            <form method="POST" action="{{ route('seller.products.adjustStock', $product) }}"
                class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                @csrf
                @method('PATCH')
                <h3 class="text-base font-semibold text-gray-800">Penyesuaian Stok</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-start">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700">Jenis</label>
                        <select id="type" name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="in" {{ old('type') === 'in' ? 'selected' : '' }}>Stok Masuk (+)</option>
                            <option value="out" {{ old('type') === 'out' ? 'selected' : '' }}>Stok Keluar (-)</option>
                            <option value="adjustment" {{ old('type') === 'adjustment' ? 'selected' : '' }}>Stok Opname (=)</option>
                        </select>
                        @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="quantity" class="block text-sm font-medium text-gray-700">Jumlah</label>
                        <input type="number" id="quantity" name="quantity" value="{{ old('quantity', 1) }}" min="0" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @error('quantity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700">Catatan</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Restok dari gudang"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @error('notes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                    <a href="{{ route('seller.products.index') }}" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali ke Daftar</a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-gray-800 rounded-md hover:bg-gray-700">Simpan Stok</button>
                </div>
            </form>

            {{-- Riwayat Mutasi Stok Terbaru --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Riwayat Mutasi Stok Terbaru</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($product->stockMutations->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Belum ada riwayat mutasi stok.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Waktu</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Jenis</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Qty</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Sebelum &rarr; Sesudah</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Catatan</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($product->stockMutations as $mutation)
                                    <tr>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $mutation->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 font-medium">{{ $mutation->type }}</td>
                                        <td class="px-4 py-3 text-center">{{ $mutation->quantity }}</td>
                                        <td class="px-4 py-3 text-center">{{ $mutation->stock_before }} &rarr; {{ $mutation->stock_after }}</td>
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
