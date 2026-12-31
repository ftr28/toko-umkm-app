<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Detail Kategori</h2>
                <p class="mt-0.5 text-sm text-gray-500">Informasi lengkap kategori produk global.</p>
            </div>
            <a href="{{ route('admin.categories.edit', $category) }}"
                class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-sm transition w-fit">
                Edit Kategori
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-5">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $category->name }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Slug</dt>
                        <dd class="mt-1 font-mono text-gray-900">{{ $category->slug }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Ikon</dt>
                        <dd class="mt-1 text-gray-900">{{ $category->icon ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Produk</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $category->products_count }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50 sm:col-span-2">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </dd>
                    </div>
                </dl>
                <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    <a href="{{ route('admin.categories.index') }}"
                        class="px-4 py-2 text-sm font-medium bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        Kembali ke Daftar
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
