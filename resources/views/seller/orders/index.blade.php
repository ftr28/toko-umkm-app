<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Daftar Pesanan Masuk</h2>
            <p class="text-sm text-gray-500">Toko: {{ $store->name }}</p>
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

            <form method="GET" action="{{ route('seller.orders.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor pesanan..."
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <input type="date" name="date_from" value="{{ $dateFrom }}"
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                <input type="date" name="date_to" value="{{ $dateTo }}"
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-gray-800 text-white text-sm rounded-md hover:bg-gray-700">Filter</button>
                    @if ($search !== '' || $status || $dateFrom || $dateTo)
                        <a href="{{ route('seller.orders.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200 text-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($orders->isEmpty())
                        <p class="p-8 text-center text-sm text-gray-500">Belum ada pesanan yang sesuai filter.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">No. Pesanan</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Tanggal</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Pembeli</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Item</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-600">Total</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($orders as $order)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $order->order_number }}</td>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-center text-gray-700">{{ $order->items->sum('quantity') }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-gray-900">
                                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                {{ $order->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <a href="{{ route('seller.orders.show', $order) }}" class="text-indigo-600 hover:underline">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="px-6 py-3 border-t border-gray-100">
                    {{ $orders->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
