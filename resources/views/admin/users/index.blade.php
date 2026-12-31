<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manajemen Pengguna</h2>
            <a href="{{ route('admin.users.create') }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 w-fit">
                Tambah Pengguna
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            {{-- Statistik Role Ringkas --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-100">
                    <p class="text-xs text-gray-500">Total Pengguna</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-100">
                    <p class="text-xs text-gray-500">Admin</p>
                    <p class="text-2xl font-bold text-indigo-700 mt-1">{{ $summary['admin'] }}</p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-100">
                    <p class="text-xs text-gray-500">Seller</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $summary['seller'] }}</p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-100">
                    <p class="text-xs text-gray-500">Buyer</p>
                    <p class="text-2xl font-bold text-sky-700 mt-1">{{ $summary['buyer'] }}</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..."
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">

                <select name="role" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r }}" {{ $role === $r ? 'selected' : '' }}>{{ ucfirst($r) }}</option>
                    @endforeach
                </select>

                <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-gray-800 text-white text-sm rounded-md hover:bg-gray-700">Filter</button>
                    @if ($search !== '' || $role || $status)
                        <a href="{{ route('admin.users.index') }}" class="px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200 text-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
                <div class="overflow-x-auto">
                    @if ($users->isEmpty())
                        <p class="p-8 text-center text-sm text-gray-500">Belum ada pengguna yang sesuai filter.</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Nama</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Role</th>
                                    <th class="px-4 py-3 text-center font-medium text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-600">Bergabung</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-600">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($users as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-gray-900">{{ $item->name }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $item->email }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 uppercase">
                                                {{ $item->role }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $item->created_at?->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('admin.users.show', $item) }}" class="text-sky-600 hover:underline">Detail</a>
                                            <a href="{{ route('admin.users.edit', $item) }}" class="text-indigo-600 hover:underline">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="px-6 py-3 border-t border-gray-100">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
