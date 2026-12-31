<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen Toko UMKM</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('admin.stores.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col sm:flex-row gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, slug, atau kategori usaha..."
                    class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    @foreach (['pending', 'active', 'rejected', 'suspended'] as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md hover:bg-gray-700">Filter</button>
                @if ($search !== '' || $status)
                    <a href="{{ route('admin.stores.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200 text-center">Reset</a>
                @endif
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($stores->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Belum ada toko yang sesuai filter.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Nama Toko</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Pemilik</th>
                                    <th class="px-6 py-3 text-center font-medium text-gray-600">Produk / Order</th>
                                    <th class="px-6 py-3 text-center font-medium text-gray-600">Status</th>
                                    <th class="px-6 py-3 text-right font-medium text-gray-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($stores as $store)
                                    <tr>
                                        <td class="px-6 py-3 font-medium text-gray-900">{{ $store->name }}</td>
                                        <td class="px-6 py-3 text-gray-700">{{ $store->owner?->name ?? '-' }}</td>
                                        <td class="px-6 py-3 text-center text-gray-700">{{ $store->products_count }} / {{ $store->orders_count }}</td>
                                        <td class="px-6 py-3 text-center">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">{{ $store->status }}</span>
                                        </td>
                                        <td class="px-6 py-3 text-right">
                                            <a href="{{ route('admin.stores.show', $store) }}" class="text-indigo-600 hover:underline">Detail / Verifikasi</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="px-6 py-3 border-t border-gray-100">
                    {{ $stores->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
