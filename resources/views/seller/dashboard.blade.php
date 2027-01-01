<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Dashboard Seller</h2>
                <p class="text-sm text-gray-500 mt-0.5">Kelola toko UMKM, produk, dan pesanan masuk Anda.</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">
                Seller UMKM
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (! $store)
                <div class="rounded-xl bg-white border border-amber-200 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Toko Belum Tersedia</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Halo, {{ Auth::user()->name }}. Akun Anda belum terhubung dengan profil toko UMKM. Daftarkan toko Anda untuk mulai berjualan di TokoKita.
                        </p>
                    </div>
                    <a href="{{ route('seller.store.create') }}"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition w-fit shrink-0">
                        Daftarkan Toko
                    </a>
                </div>
            @else
                {{-- Banner Toko Seller --}}
                <div class="rounded-xl bg-emerald-700 text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-emerald-100 uppercase tracking-wide">Halo, {{ Auth::user()->name }}</p>
                        <h3 class="text-xl font-bold mt-0.5">{{ $store->name }}</h3>
                        <p class="text-sm text-emerald-100 mt-1">
                            {{ $store->business_category ?? 'UMKM TokoKita' }} &middot; Status verifikasi: <span class="font-semibold text-white">{{ $store->status }}</span>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold w-fit shrink-0 {{ $store->isAcceptingOrders() ? 'bg-white text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $store->isAcceptingOrders() ? 'Buka Menerima Pesanan' : 'Sedang Tutup / Tidak Aktif' }}
                    </span>
                </div>

                {{-- Statistik Toko --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <x-dashboard.stat-card
                        label="Total Produk Toko"
                        :value="$stats['total_products']"
                        :subtext="'Aktif: '.$stats['active_products'].' · Stok menipis: '.$stats['low_stock_products']"
                        tone="emerald"
                        icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />

                    <x-dashboard.stat-card
                        label="Total Pesanan Toko"
                        :value="$stats['total_orders']"
                        :subtext="'Selesai: '.$stats['completed_orders']"
                        tone="blue"
                        icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />

                    <x-dashboard.stat-card
                        label="Pesanan Perlu Diproses"
                        :value="$stats['orders_to_process']"
                        subtext="Status: paid / processing"
                        tone="amber"
                        icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />

                    <x-dashboard.stat-card
                        label="Saldo Toko Tersedia"
                        :value="'Rp '.number_format($stats['store_balance'], 0, ',', '.')"
                        :subtext="'Penarikan tertunda: '.$stats['pending_withdrawals']"
                        tone="emerald"
                        icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                </div>
                {{-- Grafik Penjualan --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Grafik Tren Pendapatan --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-900">
            Tren Pendapatan
        </h3>
        <p class="text-sm text-gray-500 mt-1 mb-4">
            Pendapatan pesanan selesai selama 12 bulan terakhir.
        </p>
        <div class="relative h-72">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    {{-- Grafik Produk Terlaris --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="text-base font-semibold text-gray-900">
            10 Produk Terlaris
        </h3>
        <p class="text-sm text-gray-500 mt-1 mb-4">
            Berdasarkan jumlah produk terjual.
        </p>
        <div class="relative h-72">
            <canvas id="topProductsChart"></canvas>
        </div>
    </div>

</div>
                {{-- Akses Cepat --}}
                <div>
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Akses Cepat</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <x-dashboard.quick-action
                            :href="route('seller.store.show')"
                            title="Toko Saya"
                            description="Profil dan operasional toko"
                            icon="M3 9l1-5h16l1 5M5 9v10a2 2 0 002 2h10a2 2 0 002-2V9M9 21V12h6v9" />
                        <x-dashboard.quick-action
                            :href="route('seller.store-categories.index')"
                            title="Etalase Toko"
                            description="Atur kategori internal toko"
                            icon="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        <x-dashboard.quick-action
                            :href="route('seller.products.index')"
                            title="Produk Saya"
                            description="Kelola katalog dan stok"
                            icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        <x-dashboard.quick-action
                            :href="route('seller.orders.index')"
                            title="Pesanan"
                            description="Proses pesanan masuk"
                            icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </div>
                </div>

                {{-- Pesanan Terbaru Toko --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Pesanan Terbaru Toko</h3>
                        <a href="{{ route('seller.orders.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Lihat semua</a>
                    </div>
                    <div class="overflow-x-auto">
                        @if ($recentOrders->isEmpty())
                            <div class="p-8 text-center text-sm text-gray-500">Belum ada pesanan masuk untuk toko ini.</div>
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
                                        <tr class="hover:bg-gray-50/70">
                                            <td class="px-6 py-3 font-medium whitespace-nowrap">
                                                <a href="{{ route('seller.orders.show', $order) }}" class="text-emerald-700 hover:underline">{{ $order->order_number }}</a>
                                            </td>
                                            <td class="px-6 py-3 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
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
            @endif
        </div>
    </div>
    @push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Grafik Tren Pendapatan
        const salesCanvas = document.getElementById('salesChart');

        if (salesCanvas) {
            new Chart(salesCanvas, {
                type: 'line',
                data: {
                    labels: @json($salesChartLabels ?? []),
                    datasets: [{
                        label: 'Pendapatan',
                        data: @json($salesChartData ?? []),
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.12)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => 'Rp ' + value.toLocaleString('id-ID')
                            }
                        }
                    }
                }
            });
        }

        // Grafik 10 Produk Terlaris
        const productsCanvas = document.getElementById('topProductsChart');

        if (productsCanvas) {
            new Chart(productsCanvas, {
                type: 'bar',
                data: {
                    labels: @json($topProductsLabels ?? []),
                    datasets: [{
                        label: 'Jumlah Terjual',
                        data: @json($topProductsData ?? []),
                        backgroundColor: '#10b981',
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
</x-app-layout>
