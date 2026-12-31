<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Dashboard Admin</h2>
                <p class="text-sm text-gray-500 mt-0.5">Ringkasan operasional platform e-commerce UMKM TokoKita.</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 w-fit">
                Admin Platform
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Banner Selamat Datang --}}
            <div class="rounded-xl bg-emerald-700 text-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">Selamat datang kembali, {{ Auth::user()->name }}</h3>
                    <p class="text-sm text-emerald-100 mt-1">
                        Pantau pengguna, verifikasi toko UMKM, pembayaran manual, dan pesanan terbaru dalam satu tempat.
                    </p>
                </div>
                <a href="{{ route('admin.payments.index', ['status' => 'pending', 'method' => 'manual_transfer']) }}"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-white text-emerald-800 text-sm font-semibold hover:bg-emerald-50 transition w-fit shrink-0">
                    Verifikasi Pembayaran ({{ $stats['pending_manual_payments'] }})
                </a>
            </div>

            {{-- KPI Utama --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-dashboard.stat-card
                    label="Total Pengguna"
                    :value="$stats['total_users']"
                    :subtext="'Seller: '.$stats['total_sellers'].' · Buyer: '.$stats['total_buyers'].' · Nonaktif: '.$stats['inactive_users']"
                    tone="emerald"
                    icon="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />

                <x-dashboard.stat-card
                    label="Total Toko UMKM"
                    :value="$stats['total_stores']"
                    :subtext="'Aktif: '.$stats['active_stores'].' · Menunggu: '.$stats['pending_stores']"
                    tone="emerald"
                    icon="M3 9l1-5h16l1 5M5 9v10a2 2 0 002 2h10a2 2 0 002-2V9M9 21V12h6v9" />

                <x-dashboard.stat-card
                    label="Total Produk"
                    :value="$stats['total_products']"
                    :subtext="'Stok menipis: '.$stats['low_stock_products']"
                    tone="blue"
                    icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />

                <x-dashboard.stat-card
                    label="Total Pesanan"
                    :value="$stats['total_orders']"
                    :subtext="'Selesai: '.$stats['completed_orders'].' · Menunggu bayar: '.$stats['pending_payment_orders']"
                    tone="emerald"
                    icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </div>

            {{-- Perlu Perhatian Admin --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-dashboard.stat-card
                    label="Verifikasi Pembayaran Manual"
                    :value="$stats['pending_manual_payments']"
                    :subtext="'Dari total '.$stats['total_payments'].' pembayaran'"
                    tone="amber"
                    icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />

                <x-dashboard.stat-card
                    label="Menunggu Verifikasi Order"
                    :value="$stats['awaiting_verification_orders']"
                    subtext="Status: awaiting_verification"
                    tone="amber"
                    icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />

                <x-dashboard.stat-card
                    label="Komplain Belum Selesai"
                    :value="$stats['unresolved_complaints']"
                    subtext="Status: open / under_review"
                    tone="red"
                    icon="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />

                <x-dashboard.stat-card
                    label="Penarikan Saldo Tertunda"
                    :value="$stats['pending_withdrawals']"
                    subtext="Menunggu proses pencairan"
                    tone="blue"
                    icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </div>

            {{-- Akses Cepat --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Akses Cepat</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <x-dashboard.quick-action
                        :href="route('admin.categories.index')"
                        title="Kategori"
                        description="Kelola kategori produk global"
                        icon="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    <x-dashboard.quick-action
                        :href="route('admin.stores.index')"
                        title="Toko UMKM"
                        description="Tinjau dan verifikasi toko"
                        icon="M3 9l1-5h16l1 5M5 9v10a2 2 0 002 2h10a2 2 0 002-2V9M9 21V12h6v9" />
                    <x-dashboard.quick-action
                        :href="route('admin.payments.index')"
                        title="Pembayaran"
                        description="Verifikasi transfer manual"
                        icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    <x-dashboard.quick-action
                        :href="route('admin.users.index')"
                        title="Manajemen Pengguna"
                        description="Kelola akun, peran, dan status"
                        icon="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </div>
            </div>

            {{-- Pesanan Terbaru --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Pesanan Terbaru</h3>
                    <span class="text-xs text-gray-500">5 transaksi terakhir</span>
                </div>
                <div class="overflow-x-auto">
                    @if ($recentOrders->isEmpty())
                        <div class="p-8 text-center text-sm text-gray-500">Belum ada data pesanan di platform.</div>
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
                                    <tr class="hover:bg-gray-50/70">
                                        <td class="px-6 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $order->order_number }}</td>
                                        <td class="px-6 py-3 text-gray-700">{{ $order->buyer?->name ?? '-' }}</td>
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
