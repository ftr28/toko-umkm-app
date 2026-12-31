<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Dashboard Seller
                </h2>
                <p class="text-sm text-gray-500">
                    Selamat datang, {{ Auth::user()->name }} (Penjual TokoKita).
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 w-fit">
                Peran: Seller
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (! $store)
                <div class="bg-white shadow-sm rounded-lg p-6 border border-amber-200">
                    <h3 class="text-lg font-semibold text-gray-900">Toko Belum Tersedia</h3>
                    <p class="mt-2 text-sm text-gray-600">
                        Akun Anda belum terhubung dengan profil toko UMKM. Fitur pendaftaran toko akan tersedia pada tahap berikutnya.
                    </p>
                </div>
            @else
                {{-- Informasi Toko --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $store->name }}</h3>
                        <p class="text-sm text-gray-500 mt-1">
                            {{ $store->business_category ?? 'UMKM TokoKita' }} &middot; Status Toko: <span class="font-medium text-gray-800">{{ $store->status }}</span>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $store->isAcceptingOrders() ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }} w-fit">
                        {{ $store->isAcceptingOrders() ? 'Buka Menerima Pesanan' : 'Sedang Tutup / Tidak Aktif' }}
                    </span>
                </div>

                {{-- Statistik Toko --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                        <p class="text-sm text-gray-500">Total Produk Toko</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_products'] }}</p>
                        <p class="text-xs text-gray-500 mt-2">
                            Aktif: {{ $stats['active_products'] }} &middot; Stok menipis: {{ $stats['low_stock_products'] }}
                        </p>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-5 border border-gray-100">
                        <p class="text-sm text-gray-500">Total Pesanan Toko</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['total_orders'] }}</p>
                        <p class="text-xs text-gray-500 mt-2">
                            Selesai: {{ $stats['completed_orders'] }}
                        </p>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-5 border border-amber-200">
                        <p class="text-sm text-gray-500">Pesanan Perlu Diproses</p>
                        <p class="text-2xl font-bold text-amber-700 mt-1">{{ $stats['orders_to_process'] }}</p>
                        <p class="text-xs text-gray-500 mt-2">Status: paid / processing</p>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-5 border border-emerald-200">
                        <p class="text-sm text-gray-500">Saldo Toko Tersedia</p>
                        <p class="text-2xl font-bold text-emerald-700 mt-1">
                            Rp {{ number_format($stats['store_balance'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-gray-500 mt-2">
                            Penarikan tertunda: {{ $stats['pending_withdrawals'] }}
                        </p>
                    </div>
                </div>

                {{-- Pesanan Terbaru Toko --}}
                <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h3 class="text-base font-semibold text-gray-800">Pesanan Terbaru Toko</h3>
                    </div>
                    <div class="overflow-x-auto">
                        @if ($recentOrders->isEmpty())
                            <p class="p-6 text-sm text-gray-500">Belum ada pesanan masuk untuk toko ini.</p>
                        @else
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left font-medium text-gray-600">No. Pesanan</th>
                                        <th class="px-6 py-3 text-left font-medium text-gray-600">Pembeli</th>
                                        <th class="px-6 py-3 text-right font-medium text-gray-600">Total</th>
                                        <th class="px-6 py-3 text-left font-medium text-gray-600">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td class="px-6 py-3 font-medium text-gray-900">{{ $order->order_number }}</td>
                                            <td class="px-6 py-3 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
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
            @endif
        </div>
    </div>
</x-app-layout>
