<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Detail Pembayaran: {{ $payment->payment_group_code }}</h2>
                <p class="mt-0.5 text-sm text-gray-500">Metode: {{ $payment->method }} @if($payment->channel) ({{ $payment->channel }}) @endif</p>
            </div>
            <x-dashboard.status-badge :status="$payment->status" />
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Kode Pembayaran</dt>
                        <dd class="mt-1 font-mono font-semibold text-gray-900">{{ $payment->payment_group_code }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-100">
                        <dt class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Nominal</dt>
                        <dd class="mt-1 font-bold text-emerald-900 text-base">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Pembeli</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $payment->orders->first()?->buyer?->name ?? '-' }} <span class="text-gray-500 font-normal">({{ $payment->orders->first()?->buyer?->email ?? '-' }})</span></dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Lunas</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                    </div>
                    @if ($payment->gateway_reference)
                        <div class="p-3.5 rounded-lg bg-gray-50 md:col-span-2">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Referensi Gateway</dt>
                            <dd class="mt-1 font-mono text-gray-900">{{ $payment->gateway_reference }}</dd>
                        </div>
                    @endif
                    @if ($payment->admin_note)
                        <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 md:col-span-2">
                            <dt class="text-xs font-medium text-amber-700 uppercase tracking-wider">Catatan Admin</dt>
                            <dd class="mt-1 text-amber-900">{{ $payment->admin_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Bukti Transfer --}}
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-3 text-sm">
                <h3 class="text-base font-bold text-gray-900">Bukti Transfer</h3>
                @if ($payment->proof_image)
                    <a href="{{ asset('storage/' . $payment->proof_image) }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-50 text-emerald-700 font-medium rounded-lg hover:bg-emerald-100 transition">
                        Lihat File Bukti Transfer
                    </a>
                @else
                    <p class="text-gray-500">Belum ada bukti transfer yang diunggah.</p>
                @endif
            </div>

            {{-- Pesanan Terkait --}}
            <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-900">Pesanan Terkait ({{ $payment->orders->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No. Pesanan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Toko</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($payment->orders as $order)
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-900">{{ $order->order_number }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-medium">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap"><x-dashboard.status-badge :status="$order->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Aksi Verifikasi / Tolak Admin --}}
            @if (Auth::user()->can('verify', $payment))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}"
                        onsubmit="return confirm('Verifikasi pembayaran manual ini sebagai lunas?');"
                        class="bg-white shadow-sm rounded-xl p-6 border border-emerald-200 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-bold text-emerald-800">Verifikasi Pembayaran</h3>
                        <div>
                            <label for="verify_note" class="block text-sm font-medium text-gray-700">Catatan Admin (opsional)</label>
                            <textarea id="verify_note" name="admin_note" rows="2"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('admin_note') }}</textarea>
                        </div>
                        <button type="submit"
                            class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
                            Verifikasi (Lunas)
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}"
                        onsubmit="return confirm('Tolak pembayaran manual ini?');"
                        class="bg-white shadow-sm rounded-xl p-6 border border-red-200 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-bold text-red-700">Tolak Pembayaran</h3>
                        <div>
                            <label for="reject_note" class="block text-sm font-medium text-gray-700">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <textarea id="reject_note" name="admin_note" rows="2" required
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm">{{ old('admin_note') }}</textarea>
                        </div>
                        <button type="submit"
                            class="px-5 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm transition">
                            Tolak Pembayaran
                        </button>
                    </form>
                </div>
            @endif

            <div>
                <a href="{{ route('admin.payments.index') }}"
                    class="inline-flex px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                    Kembali ke Daftar Pembayaran
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
