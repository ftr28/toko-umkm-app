<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Kategori</h2>
            <a href="{{ route('admin.categories.edit', $category) }}" class="px-4 py-2 text-xs font-semibold text-white uppercase bg-indigo-600 rounded-md hover:bg-indigo-700">Edit</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-3 text-sm">
                <div><span class="font-medium text-gray-600">Nama:</span> <span class="text-gray-900">{{ $category->name }}</span></div>
                <div><span class="font-medium text-gray-600">Slug:</span> <span class="text-gray-900">{{ $category->slug }}</span></div>
                <div><span class="font-medium text-gray-600">Ikon:</span> <span class="text-gray-900">{{ $category->icon ?? '-' }}</span></div>
                <div><span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div><span class="font-medium text-gray-600">Jumlah Produk:</span> <span class="text-gray-900">{{ $category->products_count }}</span></div>
                <div class="pt-4 border-t border-gray-100">
                    <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">Kembali ke Daftar</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
