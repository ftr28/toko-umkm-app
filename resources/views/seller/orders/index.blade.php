<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-gray-900 leading-tight">Daftar Pesanan Masuk</h2>
            <p class="mt-0.5 text-sm text-gray-500">Toko: <span class="font-medium text-gray-700">{{ $store->name }}</span></p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">
            <form method="GET" action="{{ route('seller.orders.index') }}"
                class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor pesanan..."
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">

                <select name="status"
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <input type="date" name="date_from" value="{{ $dateFrom }}"
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">

                <input type="date" name="date_to" value="{{ $dateTo }}"
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">

                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition">
                        Filter
                    </button>
                    @if ($search !== '' || $status || $dateFrom || $dateTo)
                        <a href="{{ route('seller.orders.index') }}"
                            class="px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition text-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="flex justify-end">
    <a href="{{ route('seller.reports.sales.export', [
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ]) }}"
        class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition">
        Export Excel
    </a>
</div>

            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($orders->isEmpty())
                        <div class="p-10 text-center space-y-2">
                            <div class="mx-auto w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                            <h3 class="text-sm font-semibold text-gray-900">Belum ada pesanan yang sesuai filter</h3>
                            <p class="text-sm text-gray-500">Pesanan baru dari pembeli akan tampil di sini.</p>
                        </div>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No. Pesanan</th>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Pembeli</th>
                                    <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Item</th>
                                    <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                                    <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($orders as $order)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-900 whitespace-nowrap">{{ $order->order_number }}</td>
                                        <td class="px-4 py-3.5 text-gray-600 whitespace-nowrap">{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3.5 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
                                        <td class="px-4 py-3.5 text-center text-gray-700">{{ $order->items->sum('quantity') }}</td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap font-semibold text-gray-900">
                                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                            <x-dashboard.status-badge :status="$order->status" />
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <a href="{{ route('seller.orders.show', $order) }}"
                                                class="inline-flex items-center px-3 py-1 text-xs font-medium text-emerald-700 bg-emerald-50 rounded-md hover:bg-emerald-100 transition">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                @if ($orders->hasPages())
                    <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
