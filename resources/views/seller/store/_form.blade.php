<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nama Toko <span class="text-red-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $store->name ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="slug" class="block text-sm font-medium text-gray-700">Slug Toko <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
        <input type="text" id="slug" name="slug" value="{{ old('slug', $store->slug ?? '') }}"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono">
        @error('slug')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="business_category" class="block text-sm font-medium text-gray-700">Kategori Usaha</label>
        <input type="text" id="business_category" name="business_category" value="{{ old('business_category', $store->business_category ?? '') }}"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('business_category')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">Telepon <span class="text-red-500">*</span></label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $store->phone ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="operating_hours" class="block text-sm font-medium text-gray-700">Jam Operasional</label>
        <input type="text" id="operating_hours" name="operating_hours" value="{{ old('operating_hours', $store->operating_hours ?? '') }}"
            placeholder="Contoh: 08:00 - 17:00 WIB"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('operating_hours')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="province_id" class="block text-sm font-medium text-gray-700">ID Provinsi <span class="text-red-500">*</span></label>
            <input type="number" id="province_id" name="province_id" value="{{ old('province_id', $store->province_id ?? '') }}" required min="1"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            @error('province_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="city_id" class="block text-sm font-medium text-gray-700">ID Kota <span class="text-red-500">*</span></label>
            <input type="number" id="city_id" name="city_id" value="{{ old('city_id', $store->city_id ?? '') }}" required min="1"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            @error('city_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="address" class="block text-sm font-medium text-gray-700">Alamat Lengkap <span class="text-red-500">*</span></label>
        <textarea id="address" name="address" rows="2" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('address', $store->address ?? '') }}</textarea>
        @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi Toko</label>
        <textarea id="description" name="description" rows="3"
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('description', $store->description ?? '') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="bank_name" class="block text-sm font-medium text-gray-700">Nama Bank <span class="text-red-500">*</span></label>
        <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $store->bank_name ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('bank_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="bank_account_number" class="block text-sm font-medium text-gray-700">Nomor Rekening <span class="text-red-500">*</span></label>
        <input type="text" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $store->bank_account_number ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm font-mono">
        @error('bank_account_number')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="bank_account_name" class="block text-sm font-medium text-gray-700">Nama Pemilik Rekening <span class="text-red-500">*</span></label>
        <input type="text" id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $store->bank_account_name ?? '') }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
        @error('bank_account_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex items-center gap-2.5 md:pt-6">
        <input type="checkbox" id="is_open" name="is_open" value="1"
            {{ old('is_open', $store->is_open ?? true) ? 'checked' : '' }}
            class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
        <label for="is_open" class="text-sm font-medium text-gray-700">Toko Sedang Buka</label>
    </div>
</div>
