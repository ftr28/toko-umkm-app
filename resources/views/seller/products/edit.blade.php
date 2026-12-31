<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Produk: {{ $product->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('seller.products.update', $product) }}" enctype="multipart/form-data"
                class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-6">
                @csrf
                @method('PUT')
                @include('seller.products._form', ['product' => $product])
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100">
                    <a href="{{ route('seller.products.show', $product) }}" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali</a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Perbarui Produk</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
