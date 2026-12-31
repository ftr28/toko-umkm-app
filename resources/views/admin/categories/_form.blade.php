<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Kategori <span class="text-red-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $category->name ?? '') }}" required
            placeholder="Contoh: Kuliner & Makanan Ringan"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="slug" class="block text-sm font-medium text-gray-700">Slug <span class="text-xs font-normal text-gray-500">(opsional, dibuat otomatis dari nama)</span></label>
        <input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug ?? '') }}"
            placeholder="contoh: kuliner-makanan-ringan"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono">
        @error('slug')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="icon" class="block text-sm font-medium text-gray-700">Ikon <span class="text-xs font-normal text-gray-500">(opsional, nama/path ikon)</span></label>
        <input type="text" id="icon" name="icon" value="{{ old('icon', $category->icon ?? '') }}"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('icon')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2.5 pt-1">
        <input type="checkbox" id="is_active" name="is_active" value="1"
            {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}
            class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
        <label for="is_active" class="text-sm font-medium text-gray-700">Kategori Aktif</label>
    </div>
</div>
