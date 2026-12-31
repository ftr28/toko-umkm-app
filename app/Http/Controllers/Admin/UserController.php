<?php

/**
 * Tujuan: Controller manajemen pengguna oleh Admin Platform (tanpa hard delete untuk menjaga integritas transaksi).
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ALL_ROLES = ['admin', 'seller', 'buyer'];

    /**
     * Menampilkan daftar seluruh pengguna dengan pencarian, filter role/status, statistik ringkas, dan pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::query()
            ->with(['store:id,user_id,name,status'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, self::ALL_ROLES, true), fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'total' => User::count(),
            'admin' => User::role('admin')->count(),
            'seller' => User::role('seller')->count(),
            'buyer' => User::role('buyer')->count(),
        ];

        $roles = self::ALL_ROLES;

        return view('admin.users.index', compact('users', 'summary', 'roles', 'search', 'role', 'status'));
    }

    /**
     * Menampilkan formulir penambahan pengguna baru oleh Admin.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = self::ALL_ROLES;

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Menyimpan pengguna baru dengan password di-hash dan hanya memakai data tervalidasi.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail pengguna beserta informasi toko dan ringkasan relasi transaksi.
     */
    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['store:id,user_id,name,status,is_open'])
            ->loadCount(['orders', 'addresses', 'reviews', 'complaints']);

        $roles = self::ALL_ROLES;

        return view('admin.users.show', compact('user', 'roles'));
    }

    /**
     * Menampilkan formulir edit profil dasar pengguna.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', compact('user'));
    }

    /**
     * Memperbarui nama, email, telepon, dan password opsional pengguna (tanpa mengubah role/status).
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();
        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Mengaktifkan atau menonaktifkan akun pengguna secara atomik (melarang self-deactivation Admin).
     */
    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $this->authorize('updateStatus', $user);

        $newStatus = (bool) $request->validated()['is_active'];
        $errorMessage = null;

        DB::transaction(function () use ($user, $newStatus, &$errorMessage) {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ((bool) $lockedUser->is_active === $newStatus) {
                $errorMessage = 'Status pengguna sudah sesuai dengan nilai yang dipilih.';

                return;
            }

            $lockedUser->update(['is_active' => $newStatus]);
        });

        if ($errorMessage) {
            return redirect()
                ->route('admin.users.show', $user)
                ->withErrors(['is_active' => $errorMessage]);
        }

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "Akun pengguna berhasil {$label}.");
    }

    /**
     * Mengubah peran pengguna secara atomik (melarang Admin mengubah rolenya sendiri).
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $this->authorize('updateRole', $user);

        $newRole = $request->validated()['role'];
        $errorMessage = null;

        DB::transaction(function () use ($user, $newRole, &$errorMessage) {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role === $newRole) {
                $errorMessage = 'Peran pengguna sudah sesuai dengan nilai yang dipilih.';

                return;
            }

            $lockedUser->update(['role' => $newRole]);
        });

        if ($errorMessage) {
            return redirect()
                ->route('admin.users.show', $user)
                ->withErrors(['role' => $errorMessage]);
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "Peran pengguna berhasil diperbarui menjadi '{$newRole}'.");
    }
}
