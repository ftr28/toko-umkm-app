<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Etalase Toko: {{ $store->name }}</h2>
            <a href="{{ route('seller.store-categories.create') }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                Tambah Etalase
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($storeCategories->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Belum ada etalase internal untuk toko Anda.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Nama</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Slug</th>
                                    <th class="px-6 py-3 text-center font-medium text-gray-600">Urutan</th>
                                    <th class="px-6 py-3 text-center font-medium text-gray-600">Produk</th>
                                    <th class="px-6 py-3 text-right font-medium text-gray-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($storeCategories as $item)
                                    <tr>
                                        <td class="px-6 py-3 font-medium text-gray-900">{{ $item->name }}</td>
                                        <td class="px-6 py-3 text-gray-600">{{ $item->slug }}</td>
                                        <td class="px-6 py-3 text-center text-gray-700">{{ $item->sort_order }}</td>
                                        <td class="px-6 py-3 text-center text-gray-700">{{ $item->products_count }}</td>
                                        <td class="px-6 py-3 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('seller.store-categories.edit', $item) }}" class="text-indigo-600 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('seller.store-categories.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus etalase ini?');">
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
                    {{ $storeCategories->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
