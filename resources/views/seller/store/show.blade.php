<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Profil Toko Saya</h2>
                <p class="mt-0.5 text-sm text-gray-500">Kelola informasi, operasional, dan rekening toko UMKM Anda.</p>
            </div>
            @if ($store)
                <a href="{{ route('seller.store.edit', $store) }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 rounded-xl font-semibold text-sm text-white hover:bg-emerald-700 shadow-sm transition w-fit">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit Toko
                </a>
            @else
                <a href="{{ route('seller.store.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 rounded-xl font-semibold text-sm text-white hover:bg-emerald-700 shadow-sm transition w-fit">
                    Daftarkan Toko
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-5">
            @if (! $store)
                <div class="bg-white shadow-sm rounded-xl p-8 border border-amber-200 text-center space-y-4">
                    <div class="mx-auto w-14 h-14 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9l9-6 9 6v11a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 22V12h6v10"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Toko Belum Terdaftar</h3>
                        <p class="mt-1 text-sm text-gray-600 max-w-md mx-auto">Anda belum memiliki profil toko UMKM. Daftarkan toko Anda untuk mulai mengelola etalase dan produk.</p>
                    </div>
                    <div>
                        <a href="{{ route('seller.store.create') }}"
                            class="inline-flex items-center justify-center px-5 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 shadow-sm transition">
                            Daftarkan Toko Sekarang
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-gradient-to-r from-emerald-600 to-emerald-700 rounded-xl p-6 text-white shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <p class="text-emerald-100 text-xs font-medium uppercase tracking-wider">{{ $store->business_category ?? 'UMKM TokoKita' }}</p>
                            <h3 class="text-2xl font-bold mt-1">{{ $store->name }}</h3>
                            <p class="text-emerald-100 text-sm mt-1 font-mono">{{ $store->slug }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-dashboard.status-badge :status="$store->status" />
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold {{ $store->is_open ? 'bg-white/20 text-white' : 'bg-red-500/80 text-white' }}">
                                {{ $store->is_open ? 'Buka' : 'Tutup Sementara' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="p-3.5 rounded-lg bg-gray-50">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Telepon</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $store->phone }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Jam Operasional</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $store->operating_hours ?? '-' }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status Verifikasi</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ $store->status }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-100">
                            <dt class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Saldo Toko</dt>
                            <dd class="mt-1 font-bold text-emerald-900 text-base">Rp {{ number_format((float) $store->balance, 0, ',', '.') }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50 md:col-span-2">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat Lengkap</dt>
                            <dd class="mt-1 text-gray-900">{{ $store->address }} <span class="text-gray-500">(Prov: {{ $store->province_id }}, Kota: {{ $store->city_id }})</span></dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50 md:col-span-2">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</dt>
                            <dd class="mt-1 text-gray-900 leading-relaxed">{{ $store->description ?? '-' }}</dd>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50 md:col-span-2">
                            <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Rekening Bank</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $store->bank_name }} - {{ $store->bank_account_number }} <span class="text-gray-600 font-normal">a.n. {{ $store->bank_account_name }}</span></dd>
                        </div>
                    </dl>

                    @if ($store->rejection_reason)
                        <div class="rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                            <span class="font-semibold">Alasan Penolakan:</span> {{ $store->rejection_reason }}
                        </div>
                    @endif

                    <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center gap-3">
                        <a href="{{ route('seller.dashboard') }}"
                            class="px-4 py-2 text-sm font-medium bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                            Kembali ke Dashboard
                        </a>
                        <a href="{{ route('seller.store-categories.index') }}"
                            class="px-4 py-2 text-sm font-semibold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 shadow-sm transition">
                            Kelola Etalase Toko ({{ $store->store_categories_count }})
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
