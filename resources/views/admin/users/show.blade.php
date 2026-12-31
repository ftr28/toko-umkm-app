<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pengguna: {{ $user->name }}</h2>
                <p class="text-sm text-gray-500">{{ $user->email }}</p>
            </div>
            <a href="{{ route('admin.users.edit', $user) }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                Edit Profil
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><span class="font-medium text-gray-600">Nama:</span> <span class="text-gray-900">{{ $user->name }}</span></div>
                <div><span class="font-medium text-gray-600">Email:</span> <span class="text-gray-900">{{ $user->email }}</span></div>
                <div><span class="font-medium text-gray-600">Telepon:</span> <span class="text-gray-900">{{ $user->phone ?? '-' }}</span></div>
                <div><span class="font-medium text-gray-600">Bergabung:</span> <span class="text-gray-900">{{ $user->created_at?->format('d/m/Y H:i') }}</span></div>
                <div><span class="font-medium text-gray-600">Role:</span> <span class="uppercase font-semibold text-indigo-700">{{ $user->role }}</span></div>
                <div><span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div><span class="font-medium text-gray-600">Ringkasan Relasi:</span> {{ $user->orders_count }} order &middot; {{ $user->addresses_count }} alamat &middot; {{ $user->reviews_count }} ulasan &middot; {{ $user->complaints_count }} komplain</div>
                @if ($user->store)
                    <div><span class="font-medium text-gray-600">Toko UMKM:</span> <a href="{{ route('admin.stores.show', $user->store) }}" class="text-indigo-600 hover:underline">{{ $user->store->name }} ({{ $user->store->status }})</a></div>
                @endif
            </div>

            @if (Auth::id() !== $user->id)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Ubah Status Aktif --}}
                    <form method="POST" action="{{ route('admin.users.updateStatus', $user) }}"
                        onsubmit="return confirm('{{ $user->is_active ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' }}');"
                        class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-semibold text-gray-800">Status Akun</h3>
                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                        <p class="text-sm text-gray-600">
                            Saat ini akun berstatus <strong>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</strong>. Data transaksi tetap aman saat akun dinonaktifkan.
                        </p>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-md {{ $user->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                            {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                        </button>
                    </form>

                    {{-- Ubah Role --}}
                    <form method="POST" action="{{ route('admin.users.updateRole', $user) }}"
                        onsubmit="return confirm('Ubah peran pengguna ini?');"
                        class="bg-white shadow-sm rounded-lg p-6 border border-gray-100 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-semibold text-gray-800">Peran Pengguna</h3>
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700">Pilih Role</label>
                            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}" {{ $user->role === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700">
                            Simpan Role
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-md bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                    Ini adalah akun Admin yang sedang Anda gunakan. Demi keamanan, Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.
                </div>
            @endif

            <div>
                <a href="{{ route('admin.users.index') }}" class="inline-flex px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Kembali ke Daftar Pengguna</a>
            </div>
        </div>
    </div>
</x-app-layout>
