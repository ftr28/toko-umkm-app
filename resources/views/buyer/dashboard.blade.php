<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Dashboard Buyer</h2>
                <p class="text-sm text-gray-500 mt-0.5">Ringkasan aktivitas belanja Anda di TokoKita.</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">
                Pembeli
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Banner Selamat Datang --}}
            <div class="rounded-xl bg-emerald-700 text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">Halo, {{ Auth::user()->name }}</h3>
                    <p class="text-sm text-emerald-100 mt-1">
                        Pantau status pesanan, konfirmasi penerimaan, dan unggah bukti pembayaran Anda dengan mudah.
                    </p>
                </div>
                <a href="{{ route('buyer.orders.index') }}"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-white text-emerald-800 text-sm font-semibold hover:bg-emerald-50 transition w-fit shrink-0">
                    Lihat Pesanan Saya
                </a>
            </div>

            {{-- Ringkasan Aktivitas --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-dashboard.stat-card
                    label="Total Pesanan Saya"
                    :value="$stats['total_orders']"
                    :subtext="'Berlangsung: '.$stats['ongoing_orders'].' · Selesai: '.$stats['completed_orders']"
                    tone="emerald"
                    icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />

                <x-dashboard.stat-card
                    label="Item di Keranjang"
                    :value="$stats['cart_items_count']"
                    subtext="Total kuantitas produk di keranjang aktif"
                    tone="blue"
                    icon="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />

                <x-dashboard.stat-card
                    label="Alamat Tersimpan"
                    :value="$stats['saved_addresses_count'].' alamat'"
                    :subtext="'Notifikasi belum dibaca: '.$stats['unread_notifications_count']"
                    tone="amber"
                    icon="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            </div>

            {{-- Akses Cepat --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Akses Cepat</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-dashboard.quick-action
                        :href="route('buyer.orders.index')"
                        title="Pesanan Saya"
                        description="Lacak status, batalkan, atau konfirmasi terima barang"
                        icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    <x-dashboard.quick-action
                        :href="route('buyer.payments.index')"
                        title="Pembayaran Saya"
                        description="Lihat status dan unggah bukti transfer manual"
                        icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </div>
            </div>

            {{-- Riwayat Pesanan Terbaru --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Pesanan Terbaru Saya</h3>
                    <a href="{{ route('buyer.orders.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Lihat semua</a>
                </div>
                <div class="overflow-x-auto">
                    @if ($recentOrders->isEmpty())
                        <div class="p-8 text-center text-sm text-gray-500">Anda belum memiliki pesanan.</div>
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
                                    <tr class="hover:bg-gray-50/70">
                                        <td class="px-6 py-3 font-medium whitespace-nowrap">
                                            <a href="{{ route('buyer.orders.show', $order) }}" class="text-emerald-700 hover:underline">{{ $order->order_number }}</a>
                                        </td>
                                        <td class="px-6 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                        <td class="px-6 py-3 text-right font-medium text-gray-900 whitespace-nowrap">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            <x-dashboard.status-badge :status="$order->status" />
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
