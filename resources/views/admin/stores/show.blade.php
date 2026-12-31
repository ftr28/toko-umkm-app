<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Toko: {{ $store->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="font-medium text-gray-600">Pemilik:</span> {{ $store->owner?->name }} ({{ $store->owner?->email }})</div>
                <div><span class="font-medium text-gray-600">Status:</span> <span class="font-semibold">{{ $store->status }}</span></div>
                <div><span class="font-medium text-gray-600">Kategori Usaha:</span> {{ $store->business_category ?? '-' }}</div>
                <div><span class="font-medium text-gray-600">Telepon:</span> {{ $store->phone }}</div>
                <div><span class="font-medium text-gray-600">Jam Operasional:</span> {{ $store->operating_hours ?? '-' }}</div>
                <div><span class="font-medium text-gray-600">Alamat:</span> {{ $store->address }}</div>
                <div><span class="font-medium text-gray-600">Rekening:</span> {{ $store->bank_name }} - {{ $store->bank_account_number }} ({{ $store->bank_account_name }})</div>
                <div><span class="font-medium text-gray-600">Produk / Order / Etalase:</span> {{ $store->products_count }} / {{ $store->orders_count }} / {{ $store->store_categories_count }}</div>
                @if ($store->rejection_reason)
                    <div class="md:col-span-2 text-red-700"><span class="font-medium">Alasan Penolakan:</span> {{ $store->rejection_reason }}</div>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.stores.updateStatus', $store) }}" class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                @csrf
                @method('PATCH')
                <h3 class="text-base font-semibold text-gray-800">Ubah Status Verifikasi Toko</h3>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status" name="status" class="mt-1 block w-full sm:w-64 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @foreach (['pending', 'active', 'rejected', 'suspended'] as $st)
                            <option value="{{ $st }}" {{ old('status', $store->status) === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rejection_reason" class="block text-sm font-medium text-gray-700">Alasan Penolakan (wajib jika ditolak)</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">{{ old('rejection_reason', $store->rejection_reason) }}</textarea>
                    @error('rejection_reason')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100">
                    <a href="{{ route('admin.stores.index') }}" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali</a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
