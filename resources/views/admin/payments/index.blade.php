<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-gray-900 leading-tight">Manajemen Pembayaran</h2>
            <p class="mt-0.5 text-sm text-gray-500">Pantau dan verifikasi pembayaran transaksi pengguna TokoKita.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">
            <form method="GET" action="{{ route('admin.payments.index') }}"
                class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode, no. order, atau buyer..."
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">

                <select name="status"
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <select name="method"
                    class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                    <option value="">Semua Metode</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m }}" {{ $method === $m ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition">
                        Filter
                    </button>
                    @if ($search !== '' || $status || $method)
                        <a href="{{ route('admin.payments.index') }}"
                            class="px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition text-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($payments->isEmpty())
                        <div class="p-10 text-center space-y-2">
                            <div class="mx-auto w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                            </div>
                            <h3 class="text-sm font-semibold text-gray-900">Belum ada data pembayaran yang sesuai filter.</h3>
                            <p class="text-sm text-gray-500">Ubah filter pencarian untuk melihat transaksi lainnya.</p>
                        </div>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Kode Pembayaran</th>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Pembeli</th>
                                    <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Metode</th>
                                    <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Pesanan</th>
                                    <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Nominal</th>
                                    <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($payments as $payment)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-900 whitespace-nowrap">{{ $payment->payment_group_code }}</td>
                                        <td class="px-4 py-3.5 text-gray-700">{{ $payment->orders->first()?->buyer?->name ?? '-' }}</td>
                                        <td class="px-4 py-3.5 text-gray-700">{{ $payment->method }}</td>
                                        <td class="px-4 py-3.5 text-center text-gray-700">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                                {{ $payment->orders->count() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-semibold text-gray-900 whitespace-nowrap">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                            <x-dashboard.status-badge :status="$payment->status" />
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <a href="{{ route('admin.payments.show', $payment) }}"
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
                @if ($payments->hasPages())
                    <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
