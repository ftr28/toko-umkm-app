<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pesanan: {{ $order->order_number }}</h2>
                <p class="text-sm text-gray-500">Tanggal: {{ $order->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 w-fit">
                Status: {{ $order->status }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan Pembeli, Pengiriman & Pembayaran --}}
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="font-medium text-gray-600">Pembeli:</span> {{ $order->buyer?->name ?? '-' }} ({{ $order->buyer?->phone ?? '-' }})</div>
                <div><span class="font-medium text-gray-600">Kurir:</span> {{ $order->courier_name }} - {{ $order->courier_service }}</div>
                <div><span class="font-medium text-gray-600">No. Resi:</span> {{ $order->tracking_number ?? '-' }}</div>
                <div><span class="font-medium text-gray-600">Status Pembayaran:</span> {{ $order->payment?->status ?? '-' }} ({{ $order->payment?->method ?? '-' }})</div>
                @if (is_array($order->shipping_address_snapshot))
                    <div class="md:col-span-2">
                        <span class="font-medium text-gray-600">Alamat Pengiriman:</span>
                        {{ $order->shipping_address_snapshot['recipient_name'] ?? '-' }},
                        {{ $order->shipping_address_snapshot['address_detail'] ?? '-' }}
                        ({{ $order->shipping_address_snapshot['phone'] ?? '-' }})
                    </div>
                @endif
                @if ($order->buyer_note)
                    <div class="md:col-span-2"><span class="font-medium text-gray-600">Catatan Pembeli:</span> {{ $order->buyer_note }}</div>
                @endif
                @if ($order->cancel_reason)
                    <div class="md:col-span-2 text-red-700"><span class="font-medium">Alasan Pembatalan:</span> {{ $order->cancel_reason }}</div>
                @endif
            </div>

            {{-- Item Pesanan --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Item Pesanan</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Produk</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Harga Satuan</th>
                                <th class="px-4 py-3 text-center font-medium text-gray-600">Qty</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $item->product_name_snapshot }}</div>
                                        @if ($item->variant_name_snapshot)
                                            <div class="text-xs text-gray-500">Varian: {{ $item->variant_name_snapshot }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format((float) $item->price_snapshot, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right font-medium">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 text-sm">
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Subtotal</td><td class="px-4 py-2 text-right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Ongkos Kirim</td><td class="px-4 py-2 text-right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2 text-right text-gray-600">Diskon Voucher</td><td class="px-4 py-2 text-right text-emerald-700">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="px-4 py-2 text-right font-semibold text-gray-900">Total Transaksi</td><td class="px-4 py-2 text-right font-semibold text-gray-900">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Form Pembaruan Status (hanya jika transisi diizinkan) --}}
            @if (! empty($allowedNextStatuses))
                <form method="POST" action="{{ route('seller.orders.updateStatus', $order) }}"
                    onsubmit="return confirm('Perbarui status pesanan ini?');"
                    class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                    @csrf
                    @method('PATCH')
                    <h3 class="text-base font-semibold text-gray-800">Perbarui Status Pesanan</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Status Baru</label>
                            <select id="status" name="status" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @foreach ($allowedNextStatuses as $next)
                                    <option value="{{ $next }}" {{ old('status') === $next ? 'selected' : '' }}>{{ $next }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="tracking_number" class="block text-sm font-medium text-gray-700">Nomor Resi (wajib untuk shipped)</label>
                            <input type="text" id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="cancel_reason" class="block text-sm font-medium text-gray-700">Alasan Pembatalan (wajib untuk cancelled)</label>
                            <input type="text" id="cancel_reason" name="cancel_reason" value="{{ old('cancel_reason') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700">Catatan (opsional)</label>
                            <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2 border-t border-gray-100">
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Simpan Status</button>
                    </div>
                </form>
            @endif

            {{-- Riwayat Status --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Riwayat Status Pesanan</h3>
                </div>
                <div class="overflow-x-auto">
                    @if ($order->statusLogs->isEmpty())
                        <p class="p-6 text-sm text-gray-500">Belum ada riwayat perubahan status.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Waktu</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Transisi</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Aktor</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($order->statusLogs as $log)
                                    <tr>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 font-medium">{{ $log->from_status ?? '-' }} &rarr; {{ $log->to_status }}</td>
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
                <a href="{{ route('seller.orders.index') }}" class="inline-flex px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali ke Daftar Pesanan</a>
            </div>
        </div>
    </div>
</x-app-layout>
