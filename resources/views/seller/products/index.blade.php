<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Produk Saya</h2>
                <p class="text-sm text-gray-500">Toko: {{ $store->name }}</p>
            </div>
            <a href="{{ route('seller.products.create') }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                Tambah Produk
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('seller.products.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama produk..."
                    class="lg:col-span-2 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                <select name="category_id" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) $categoryId === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <div class="flex gap-2">
                    <input type="number" name="min_price" value="{{ $minPrice }}" min="0" placeholder="Min Rp"
                        class="w-1/2 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <input type="number" name="max_price" value="{{ $maxPrice }}" min="0" placeholder="Max Rp"
                        class="w-1/2 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-gray-800 text-white text-sm rounded-md hover:bg-gray-700">Filter</button>
                    @if ($search !== '' || $categoryId || $status || $minPrice || $maxPrice)
                        <a href="{{ route('seller.products.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200 text-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($products->isEmpty())
                        <div class="p-8 text-center text-sm text-gray-500 space-y-2">
                            <p>Belum ada produk yang sesuai filter.</p>
                            <a href="{{ route('seller.products.create') }}" class="inline-flex text-indigo-600 font-medium hover:underline">Tambah produk pertama Anda</a>
                        </div>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Produk</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Kategori</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-600">Harga</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Stok</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($products as $product)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                @if ($product->primaryImage)
                                                    <img src="{{ asset('storage/' . $product->primaryImage->image_path) }}" alt="{{ $product->name }}"
                                                        class="h-10 w-10 rounded object-cover border border-gray-200 shrink-0">
                                                @else
                                                    <div class="h-10 w-10 rounded bg-gray-100 border border-gray-200 flex items-center justify-center text-[10px] text-gray-400 shrink-0">
                                                        No Img
                                                    </div>
                                                @endif
                                                <div>
                                                    <div class="font-medium text-gray-900">{{ $product->name }}</div>
                                                    @if ($product->sku)
                                                        <div class="text-xs text-gray-500">SKU: {{ $product->sku }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-700">
                                            <div>{{ $product->category?->name ?? '-' }}</div>
                                            @if ($product->storeCategory)
                                                <div class="text-xs text-gray-500">{{ $product->storeCategory->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="font-medium text-gray-900">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
                                            @if ($product->discount_price !== null)
                                                <div class="text-xs text-emerald-700">Promo: Rp {{ number_format((float) $product->discount_price, 0, ',', '.') }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="{{ $product->isLowStock() ? 'text-red-700 font-semibold' : 'text-gray-800' }}">
                                                {{ $product->stock }}
                                            </span>
                                            @if ($product->isLowStock())
                                                <div class="text-[11px] text-red-600">Menipis</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $product->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('seller.products.show', $product) }}" class="text-sky-600 hover:underline">Detail</a>
                                            <a href="{{ route('seller.products.edit', $product) }}" class="text-indigo-600 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('seller.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Hapus produk ini? Riwayat transaksi tetap tersimpan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="px-6 py-3 border-t border-gray-100">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
