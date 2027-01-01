<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Detail Pesanan: {{ $order->order_number }}</h2>
                <p class="mt-0.5 text-sm text-gray-500">Toko: {{ $order->store?->name ?? '-' }} &middot; {{ $order->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <x-dashboard.status-badge :status="$order->status" />
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Ringkasan Pesanan & Pengiriman --}}
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Toko</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $order->store?->name ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Kurir</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $order->courier_name }} - {{ $order->courier_service }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">No. Resi</dt>
                        <dd class="mt-1 font-mono text-gray-900">{{ $order->tracking_number ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status Pembayaran</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $order->payment?->status ?? '-' }} <span class="text-gray-500">({{ $order->payment?->method ?? '-' }})</span></dd>
                    </div>
                    @if (is_array($order->shipping_address_snapshot))
                        <div class="p-3.5 rounded-lg bg-gray-50 md:col-span-2">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat Tujuan</dt>
                            <dd class="mt-1 text-gray-900">
                                {{ $order->shipping_address_snapshot['recipient_name'] ?? '-' }},
                                {{ $order->shipping_address_snapshot['address_detail'] ?? '-' }}
                                <span class="text-gray-500">({{ $order->shipping_address_snapshot['phone'] ?? '-' }})</span>
                            </dd>
                        </div>
                    @endif
                    @if ($order->cancel_reason)
                        <div class="p-3.5 rounded-lg bg-red-50 border border-red-100 md:col-span-2">
                            <dt class="text-xs font-medium text-red-700 uppercase tracking-wider">Alasan Pembatalan</dt>
                            <dd class="mt-1 text-red-900">{{ $order->cancel_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Item Pesanan --}}
            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-900">Item Pesanan</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Produk</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Harga Satuan</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Qty</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ $item->product_name_snapshot }}</div>
                                        @if ($item->variant_name_snapshot)
                                            <div class="text-xs text-gray-500">Varian: {{ $item->variant_name_snapshot }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format((float) $item->price_snapshot, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 text-sm">
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Subtotal</td><td class="px-4 py-2 text-right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Ongkos Kirim</td><td class="px-4 py-2 text-right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Diskon Voucher</td><td class="px-4 py-2 text-right text-emerald-700">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2.5 text-right font-bold text-gray-900">Total Pembayaran</td><td class="px-4 py-2.5 text-right font-bold text-emerald-700 text-base">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
{{-- Unduh Invoice PDF --}}
<div class="bg-white shadow-sm rounded-xl p-5 border border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h3 class="text-base font-bold text-gray-900">Invoice Pesanan</h3>
        <p class="text-sm text-gray-500 mt-1">
            Unduh bukti rincian transaksi pesanan dalam format PDF.
        </p>
    </div>

    <a href="{{ route('buyer.orders.invoice', $order) }}"
        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
        Unduh Invoice PDF
    </a>
</div>

            {{-- Tindakan Buyer --}}
            @if ($order->status === 'pending_payment')
                <form method="POST" action="{{ route('buyer.orders.cancel', $order) }}"
                    onsubmit="return confirm('Batalkan pesanan ini?');"
                    class="bg-white shadow-sm rounded-xl p-6 border border-red-200 space-y-4">
                    @csrf
                    @method('PATCH')
                    <h3 class="text-base font-bold text-red-700">Batalkan Pesanan</h3>
                    <div>
                        <label for="cancel_reason" class="block text-sm font-medium text-gray-700">Alasan Pembatalan <span class="text-red-500">*</span></label>
                        <input type="text" id="cancel_reason" name="cancel_reason" value="{{ old('cancel_reason') }}" required
                            placeholder="Contoh: Salah memilih alamat pengiriman"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm">
                    </div>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm transition">
                        Batalkan Pesanan
                    </button>
                </form>
            @endif

            @if ($order->status === 'shipped')
                <form method="POST" action="{{ route('buyer.orders.confirmReceived', $order) }}"
                    onsubmit="return confirm('Konfirmasi bahwa pesanan sudah diterima dengan baik?');"
                    class="bg-white shadow-sm rounded-xl p-6 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    @csrf
                    @method('PATCH')
                    <p class="text-sm text-gray-700">Pesanan sudah dikirim. Konfirmasi apabila paket telah Anda terima.</p>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition w-fit">
                        Pesanan Diterima
                    </button>
                </form>
            @endif

            {{-- Riwayat Status --}}
            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-900">Riwayat Status Pesanan</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($order->statusLogs->isEmpty())
                        <p class="p-6 text-sm text-gray-500 text-center">Belum ada riwayat perubahan status.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Waktu</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Transisi</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Aktor</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($order->statusLogs as $log)
                                    <tr>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $log->from_status ?? '-' }} &rarr; {{ $log->to_status }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $log->changer?->name ?? 'Sistem' }} ({{ $log->actor_role ?? 'system' }})</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $log->notes ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            <div>
                <a href="{{ route('buyer.orders.index') }}"
                    class="inline-flex px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                    Kembali ke Pesanan Saya
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
