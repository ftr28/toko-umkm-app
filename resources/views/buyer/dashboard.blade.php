<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Dashboard Buyer
                </h2>
                <p class="text-sm text-gray-500">
                    Selamat datang, {{ Auth::user()->name }} (Pembeli TokoKita).
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-sky-100 text-sky-800 w-fit">
                Peran: Buyer
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Ringkasan Aktivitas Pembeli --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Total Pesanan Saya</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_orders'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Berlangsung: {{ $stats['ongoing_orders'] }} &middot; Selesai: {{ $stats['completed_orders'] }}
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Item di Keranjang</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['cart_items_count'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">Total kuantitas produk di keranjang aktif</p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Alamat &amp; Notifikasi</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['saved_addresses_count'] }} alamat</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Notifikasi belum dibaca: {{ $stats['unread_notifications_count'] }}
                    </p>
                </div>
            </div>

            {{-- Riwayat Pesanan Terbaru --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Pesanan Terbaru Saya</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($recentOrders->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Anda belum memiliki pesanan.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">No. Pesanan</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Toko</th>
                                    <th class="px-6 py-3 text-right font-medium text-gray-600">Total</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="px-6 py-3 font-medium text-gray-900">{{ $order->order_number }}</td>
                                        <td class="px-6 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                        <td class="px-6 py-3 text-right text-gray-900">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                        <td class="px-6 py-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                {{ $order->status }}
                                            </span>
                                        </td>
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
