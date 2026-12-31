<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pembayaran: {{ $payment->payment_group_code }}</h2>
                <p class="text-sm text-gray-500">Metode: {{ $payment->method }} @if($payment->channel) ({{ $payment->channel }}) @endif</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 w-fit">
                Status: {{ $payment->status }}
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

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="font-medium text-gray-600">Kode Pembayaran:</span> {{ $payment->payment_group_code }}</div>
                <div><span class="font-medium text-gray-600">Nominal:</span> <span class="font-semibold text-gray-900">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span></div>
                <div><span class="font-medium text-gray-600">Pembeli:</span> {{ $payment->orders->first()?->buyer?->name ?? '-' }} ({{ $payment->orders->first()?->buyer?->email ?? '-' }})</div>
                <div><span class="font-medium text-gray-600">Tanggal Lunas:</span> {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</div>
                @if ($payment->gateway_reference)
                    <div class="md:col-span-2"><span class="font-medium text-gray-600">Referensi Gateway:</span> {{ $payment->gateway_reference }}</div>
                @endif
                @if ($payment->admin_note)
                    <div class="md:col-span-2 p-3 rounded bg-amber-50 border border-amber-200 text-amber-800">
                        <span class="font-medium">Catatan Admin:</span> {{ $payment->admin_note }}
                    </div>
                @endif
            </div>

            {{-- Bukti Transfer --}}
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-2 text-sm">
                <h3 class="text-base font-semibold text-gray-800">Bukti Transfer</h3>
                @if ($payment->proof_image)
                    <a href="{{ asset('storage/' . $payment->proof_image) }}" target="_blank" rel="noopener"
                        class="inline-flex px-4 py-2 bg-gray-100 text-gray-800 rounded-md hover:bg-gray-200">
                        Lihat File Bukti Transfer
                    </a>
                @else
                    <p class="text-gray-500">Belum ada bukti transfer yang diunggah.</p>
                @endif
            </div>

            {{-- Pesanan Terkait --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Pesanan Terkait ({{ $payment->orders->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">No. Pesanan</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Toko</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Total</th>
                                <th class="px-4 py-3 text-center font-medium text-gray-600">Status Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($payment->orders as $order)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $order->order_number }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">{{ $order->status }}</td>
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
                        class="bg-white shadow-sm rounded-lg p-6 border border-emerald-200 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-semibold text-emerald-800">Verifikasi Pembayaran</h3>
                        <div>
                            <label for="verify_note" class="block text-sm font-medium text-gray-700">Catatan Admin (opsional)</label>
                            <textarea id="verify_note" name="admin_note" rows="2"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('admin_note') }}</textarea>
                        </div>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-md hover:bg-emerald-700">Verifikasi (Lunas)</button>
                    </form>

                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}"
                        onsubmit="return confirm('Tolak pembayaran manual ini?');"
                        class="bg-white shadow-sm rounded-lg p-6 border border-red-200 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-semibold text-red-700">Tolak Pembayaran</h3>
                        <div>
                            <label for="reject_note" class="block text-sm font-medium text-gray-700">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <textarea id="reject_note" name="admin_note" rows="2" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm">{{ old('admin_note') }}</textarea>
                        </div>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">Tolak Pembayaran</button>
                    </form>
                </div>
            @endif

            <div>
                <a href="{{ route('admin.payments.index') }}" class="inline-flex px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali ke Daftar Pembayaran</a>
            </div>
        </div>
    </div>
</x-app-layout>
