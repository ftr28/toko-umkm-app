<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pembayaran: {{ $payment->payment_group_code }}</h2>
                <p class="text-sm text-gray-500">Metode: {{ $payment->method }} @if($payment->channel) ({{ $payment->channel }}) @endif</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 w-fit">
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
                <div><span class="font-medium text-gray-600">Metode:</span> {{ $payment->method }}</div>
                <div><span class="font-medium text-gray-600">Tanggal Lunas:</span> {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</div>
                @if ($payment->admin_note)
                    <div class="md:col-span-2 p-3 rounded bg-amber-50 border border-amber-200 text-amber-800">
                        <span class="font-medium">Catatan Admin:</span> {{ $payment->admin_note }}
                    </div>
                @endif
            </div>

            {{-- Daftar Pesanan dalam Grup Pembayaran --}}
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
                                    <td class="px-4 py-3 font-medium text-indigo-600">
                                        <a href="{{ route('buyer.orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $order->store?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">{{ $order->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Bukti Transfer --}}
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                <h3 class="text-base font-semibold text-gray-800">Bukti Transfer</h3>
                @if ($payment->proof_image)
                    <div class="space-y-2 text-sm">
                        <p class="text-emerald-700 font-medium">Bukti transfer telah diunggah.</p>
                        <a href="{{ asset('storage/' . $payment->proof_image) }}" target="_blank" rel="noopener"
                            class="inline-flex px-4 py-2 bg-gray-100 text-gray-800 rounded-md hover:bg-gray-200">
                            Lihat File Bukti Transfer
                        </a>
                    </div>
                @elseif (Auth::user()->can('uploadProof', $payment))
                    <form method="POST" action="{{ route('buyer.payments.uploadProof', $payment) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="proof_image" class="block text-sm font-medium text-gray-700">Unggah Bukti Transfer (JPG, JPEG, PNG, PDF — maks. 2 MB)</label>
                            <input type="file" id="proof_image" name="proof_image" required accept=".jpg,.jpeg,.png,.pdf"
                                class="mt-2 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Unggah Bukti Transfer</button>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Bukti transfer tidak tersedia atau tidak dapat diunggah untuk pembayaran ini.</p>
                @endif
            </div>

            <div>
                <a href="{{ route('buyer.payments.index') }}" class="inline-flex px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali ke Pembayaran Saya</a>
            </div>
        </div>
    </div>
</x-app-layout>
