<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">Detail Pengguna: {{ $user->name }}</h2>
                <p class="mt-0.5 text-sm text-gray-500">{{ $user->email }}</p>
            </div>
            <a href="{{ route('admin.users.edit', $user) }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-emerald-600 rounded-xl font-semibold text-sm text-white hover:bg-emerald-700 shadow-sm transition w-fit">
                Edit Profil
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $roleClasses = match ($user->role) {
                    'admin' => 'bg-emerald-100 text-emerald-800',
                    'seller' => 'bg-blue-100 text-blue-800',
                    default => 'bg-gray-100 text-gray-700',
                };
            @endphp

            <div class="bg-white shadow-sm rounded-xl p-6 border border-gray-100">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</dt>
                        <dd class="mt-1 font-semibold text-gray-900">{{ $user->name }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Email</dt>
                        <dd class="mt-1 text-gray-900">{{ $user->email }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Telepon</dt>
                        <dd class="mt-1 text-gray-900">{{ $user->phone ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Bergabung</dt>
                        <dd class="mt-1 text-gray-900">{{ $user->created_at?->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Role</dt>
                        <dd class="mt-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium uppercase {{ $roleClasses }}">{{ $user->role }}</span>
                        </dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </dd>
                    </div>
                    <div class="p-3.5 rounded-lg bg-gray-50 sm:col-span-2">
                        <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">Ringkasan Relasi</dt>
                        <dd class="mt-1 text-gray-900">
                            {{ $user->orders_count }} order &middot; {{ $user->addresses_count }} alamat &middot; {{ $user->reviews_count }} ulasan &middot; {{ $user->complaints_count }} komplain
                        </dd>
                    </div>
                    @if ($user->store)
                        <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-100 sm:col-span-2">
                            <dt class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Toko UMKM</dt>
                            <dd class="mt-1">
                                <a href="{{ route('admin.stores.show', $user->store) }}" class="font-semibold text-emerald-800 hover:underline">
                                    {{ $user->store->name }} ({{ $user->store->status }})
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if (Auth::id() !== $user->id)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Ubah Status Aktif --}}
                    <form method="POST" action="{{ route('admin.users.updateStatus', $user) }}"
                        onsubmit="return confirm('{{ $user->is_active ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' }}');"
                        class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-bold text-gray-900">Status Akun</h3>
                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                        <p class="text-sm text-gray-600">
                            Saat ini akun berstatus <strong>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</strong>. Data transaksi tetap aman saat akun dinonaktifkan.
                        </p>
                        <button type="submit"
                            class="px-5 py-2 text-sm font-semibold text-white rounded-lg shadow-sm transition {{ $user->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                            {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                        </button>
                    </form>

                    {{-- Ubah Role --}}
                    <form method="POST" action="{{ route('admin.users.updateRole', $user) }}"
                        onsubmit="return confirm('Ubah peran pengguna ini?');"
                        class="bg-white shadow-sm rounded-xl p-6 border border-gray-100 space-y-4">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-bold text-gray-900">Peran Pengguna</h3>
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700">Pilih Role</label>
                            <select id="role" name="role"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}" {{ $user->role === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="px-5 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 shadow-sm transition">
                            Simpan Role
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                    Ini adalah akun Admin yang sedang Anda gunakan. Demi keamanan, Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.
                </div>
            @endif

            <div>
                <a href="{{ route('admin.users.index') }}"
                    class="inline-flex px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                    Kembali ke Daftar Pengguna
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
