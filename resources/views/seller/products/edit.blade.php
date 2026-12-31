<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-gray-900 leading-tight">Edit Produk: {{ $product->name }}</h2>
            <p class="mt-0.5 text-sm text-gray-500">Perbarui informasi, harga, atau gambar utama produk.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('seller.products.update', $product) }}" enctype="multipart/form-data"
                class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-6">
                @csrf
                @method('PUT')
                @include('seller.products._form', ['product' => $product])
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('seller.products.show', $product) }}"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
