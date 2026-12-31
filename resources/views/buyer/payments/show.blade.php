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
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Metode</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $payment->method }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Lunas</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                    </div>
                    @if ($payment->admin_note)
                        <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 md:col-span-2">
                            <dt class="text-xs font-medium text-amber-700 uppercase tracking-wider">Catatan Admin</dt>
                            <dd class="mt-1 text-amber-900">{{ $payment->admin_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Daftar Pesanan dalam Grup Pembayaran --}}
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
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-emerald-700">
                                        <a href="{{ route('buyer.orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-medium">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap"><x-dashboard.status-badge :status="$order->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Bukti Transfer --}}
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-4">
                <h3 class="text-base font-bold text-gray-900">Bukti Transfer</h3>
                @if ($payment->proof_image)
                    <div class="space-y-3 text-sm">
                        <p class="text-emerald-700 font-medium">Bukti transfer telah diunggah.</p>
                        <a href="{{ asset('storage/' . $payment->proof_image) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center px-4 py-2 bg-emerald-50 text-emerald-700 font-medium rounded-lg hover:bg-emerald-100 transition">
                            Lihat File Bukti Transfer
                        </a>
                    </div>
                @elseif (Auth::user()->can('uploadProof', $payment))
                    <form method="POST" action="{{ route('buyer.payments.uploadProof', $payment) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="proof_image" class="block text-sm font-medium text-gray-700">Unggah Bukti Transfer <span class="text-xs font-normal text-gray-500">(JPG, JPEG, PNG, PDF — maks. 2 MB)</span></label>
                            <input type="file" id="proof_image" name="proof_image" required accept=".jpg,.jpeg,.png,.pdf"
                                class="mt-2 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                        </div>
                        <button type="submit"
                            class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
                            Unggah Bukti Transfer
                        </button>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Bukti transfer tidak tersedia atau tidak dapat diunggah untuk pembayaran ini.</p>
                @endif
            </div>

            <div>
                <a href="{{ route('buyer.payments.index') }}"
                    class="inline-flex px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                    Kembali ke Pembayaran Saya
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
