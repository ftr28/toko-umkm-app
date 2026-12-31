<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Produk <span class="text-red-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="slug" class="block text-sm font-medium text-gray-700">Slug <span class="text-xs font-normal text-gray-500">(opsional, dibuat otomatis dari nama)</span></label>
        <input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug ?? '') }}"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono">
        @error('slug')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori Global <span class="text-red-500">*</span></label>
        <select id="category_id" name="category_id" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" {{ (string) old('category_id', $product->category_id ?? '') === (string) $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="store_category_id" class="block text-sm font-medium text-gray-700">Etalase Toko <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
        <select id="store_category_id" name="store_category_id"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            <option value="">-- Tanpa Etalase --</option>
            @foreach ($storeCategories as $storeCategory)
                <option value="{{ $storeCategory->id }}" {{ (string) old('store_category_id', $product->store_category_id ?? '') === (string) $storeCategory->id ? 'selected' : '' }}>
                    {{ $storeCategory->name }}
                </option>
            @endforeach
        </select>
        @error('store_category_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="sku" class="block text-sm font-medium text-gray-700">SKU <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
        <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono">
        @error('sku')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="weight_gram" class="block text-sm font-medium text-gray-700">Berat (gram) <span class="text-red-500">*</span></label>
        <input type="number" id="weight_gram" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram ?? 0) }}" min="0" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('weight_gram')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="price" class="block text-sm font-medium text-gray-700">Harga Normal (Rp) <span class="text-red-500">*</span></label>
        <input type="number" id="price" name="price" value="{{ old('price', isset($product) ? (float) $product->price : '') }}" min="0" step="0.01" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="discount_price" class="block text-sm font-medium text-gray-700">Harga Diskon <span class="text-xs font-normal text-gray-500">(Rp, opsional)</span></label>
        <input type="number" id="discount_price" name="discount_price" value="{{ old('discount_price', isset($product) && $product->discount_price !== null ? (float) $product->discount_price : '') }}" min="0" step="0.01"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('discount_price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    @if (! isset($product))
        <div>
            <label for="stock" class="block text-sm font-medium text-gray-700">Stok Awal <span class="text-red-500">*</span></label>
            <input type="number" id="stock" name="stock" value="{{ old('stock', 0) }}" min="0" required
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            @error('stock')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @else
        <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
            <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider">Stok Saat Ini</label>
            <p class="mt-1 text-sm text-gray-700">
                <span class="font-bold text-gray-900">{{ $product->stock }}</span> unit
                <span class="text-xs text-gray-500 block mt-0.5">Ubah melalui form Penyesuaian Stok di halaman Detail Produk agar tercatat pada kartu stok.</span>
            </p>
        </div>
    @endif

    <div>
        <label for="min_stock" class="block text-sm font-medium text-gray-700">Batas Stok Minimum</label>
        <input type="number" id="min_stock" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 5) }}" min="0"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('min_stock')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi Produk <span class="text-red-500">*</span></label>
        <textarea id="description" name="description" rows="4" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('description', $product->description ?? '') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="primary_image" class="block text-sm font-medium text-gray-700">Gambar Utama Produk <span class="text-xs font-normal text-gray-500">(JPG/PNG/WEBP, maks. 2 MB)</span></label>
        @if (isset($product) && $product->primaryImage)
            <div class="mt-2 mb-3 flex items-center gap-3">
                <img src="{{ asset('storage/' . $product->primaryImage->image_path) }}" alt="{{ $product->name }}"
                    class="h-16 w-16 object-cover rounded-lg border border-gray-200">
                <span class="text-xs text-gray-500">Biarkan kosong jika tidak ingin mengganti gambar saat ini.</span>
            </div>
        @endif
        <input type="file" id="primary_image" name="primary_image" accept=".jpg,.jpeg,.png,.webp,image/*"
            class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
        @error('primary_image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="md:col-span-2 flex items-center gap-2.5 pt-1">
        <input type="checkbox" id="is_active" name="is_active" value="1"
            {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}
            class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
        <label for="is_active" class="text-sm font-medium text-gray-700">Produk Aktif (ditampilkan di katalog)</label>
    </div>
</div>
