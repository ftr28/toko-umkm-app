<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Dashboard Admin
                </h2>
                <p class="text-sm text-gray-500">
                    Selamat datang, {{ Auth::user()->name }} (Admin Platform TokoKita).
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 w-fit">
                Peran: Admin
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Ringkasan Pengguna & Toko --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Total Pengguna</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_users'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Seller: {{ $stats['total_sellers'] }} &middot; Buyer: {{ $stats['total_buyers'] }}
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Total Toko UMKM</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_stores'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Aktif: {{ $stats['active_stores'] }} &middot; Menunggu: {{ $stats['pending_stores'] }}
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Total Produk</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_products'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Stok menipis: {{ $stats['low_stock_products'] }}
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                    <p class="text-sm text-gray-500">Total Pesanan</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_orders'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">
                        Selesai: {{ $stats['completed_orders'] }} &middot; Menunggu bayar: {{ $stats['pending_payment_orders'] }}
                    </p>
                </div>
            </div>

            {{-- Perhatian Admin --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm rounded-lg p-5 border border-amber-200">
                    <p class="text-sm text-gray-500">Total Pembayaran</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_payments'] }}</p>
                    <p class="text-xs text-amber-700 mt-2">
                        Transfer manual menunggu verifikasi: {{ $stats['pending_manual_payments'] }}
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-amber-200">
                    <p class="text-sm text-gray-500">Verifikasi Pesanan</p>
                    <p class="text-2xl font-bold text-amber-700 mt-1">{{ $stats['awaiting_verification_orders'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">Status: awaiting_verification</p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-red-200">
                    <p class="text-sm text-gray-500">Komplain Belum Selesai</p>
                    <p class="text-2xl font-bold text-red-700 mt-1">{{ $stats['unresolved_complaints'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">Status: open / under_review</p>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-5 border border-indigo-200">
                    <p class="text-sm text-gray-500">Penarikan Saldo Tertunda</p>
                    <p class="text-2xl font-bold text-indigo-700 mt-1">{{ $stats['pending_withdrawals'] }}</p>
                    <p class="text-xs text-gray-500 mt-2">Pengguna nonaktif: {{ $stats['inactive_users'] }}</p>
                </div>
            </div>

            {{-- Pesanan Terbaru --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Pesanan Terbaru</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($recentOrders->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Belum ada data pesanan di platform.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">No. Pesanan</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Pembeli</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Toko</th>
                                    <th class="px-6 py-3 text-right font-medium text-gray-600">Total</th>
                                    <th class="px-6 py-3 text-left font-medium text-gray-600">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="px-6 py-3 font-medium text-gray-900">{{ $order->order_number }}</td>
                                        <td class="px-6 py-3 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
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
