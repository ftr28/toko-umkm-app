<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Profil Toko Saya</h2>
            @if ($store)
                <a href="{{ route('seller.store.edit', $store) }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                    Edit Toko
                </a>
            @else
                <a href="{{ route('seller.store.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                    Daftarkan Toko
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            @if (! $store)
                <div class="bg-white shadow-sm rounded-lg p-6 border border-amber-200 space-y-3">
                    <h3 class="text-lg font-semibold text-gray-900">Toko Belum Terdaftar</h3>
                    <p class="text-sm text-gray-600">Anda belum memiliki profil toko UMKM. Daftarkan toko Anda untuk mulai mengelola etalase dan produk.</p>
                    <a href="{{ route('seller.store.create') }}" class="inline-flex px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Daftarkan Toko Sekarang</a>
                </div>
            @else
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div><span class="font-medium text-gray-600">Nama Toko:</span> <span class="text-gray-900">{{ $store->name }}</span></div>
                    <div><span class="font-medium text-gray-600">Slug:</span> <span class="text-gray-900">{{ $store->slug }}</span></div>
                    <div><span class="font-medium text-gray-600">Kategori Usaha:</span> <span class="text-gray-900">{{ $store->business_category ?? '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">Status Verifikasi:</span> <span class="font-semibold">{{ $store->status }}</span></div>
                    <div><span class="font-medium text-gray-600">Telepon:</span> <span class="text-gray-900">{{ $store->phone }}</span></div>
                    <div><span class="font-medium text-gray-600">Jam Operasional:</span> <span class="text-gray-900">{{ $store->operating_hours ?? '-' }}</span></div>
                    <div><span class="font-medium text-gray-600">Status Operasional:</span> <span class="text-gray-900">{{ $store->is_open ? 'Buka' : 'Tutup Sementara' }}</span></div>
                    <div><span class="font-medium text-gray-600">Saldo Toko:</span> <span class="text-gray-900">Rp {{ number_format((float) $store->balance, 0, ',', '.') }}</span></div>
                    <div class="md:col-span-2"><span class="font-medium text-gray-600">Alamat:</span> <span class="text-gray-900">{{ $store->address }} (Prov: {{ $store->province_id }}, Kota: {{ $store->city_id }})</span></div>
                    <div class="md:col-span-2"><span class="font-medium text-gray-600">Deskripsi:</span> <span class="text-gray-900">{{ $store->description ?? '-' }}</span></div>
                    <div class="md:col-span-2"><span class="font-medium text-gray-600">Rekening Bank:</span> <span class="text-gray-900">{{ $store->bank_name }} - {{ $store->bank_account_number }} a.n. {{ $store->bank_account_name }}</span></div>
                    @if ($store->rejection_reason)
                        <div class="md:col-span-2 text-red-700"><span class="font-medium">Alasan Penolakan:</span> {{ $store->rejection_reason }}</div>
                    @endif
                    <div class="md:col-span-2 pt-3 border-t border-gray-100 flex items-center gap-3">
                        <a href="{{ route('seller.dashboard') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">Kembali ke Dashboard</a>
                        <a href="{{ route('seller.store-categories.index') }}" class="px-4 py-2 bg-gray-800 text-white rounded-md hover:bg-gray-700">Kelola Etalase Toko ({{ $store->store_categories_count }})</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
