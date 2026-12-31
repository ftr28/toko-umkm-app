<?php

/**
 * Tujuan: Controller pengelolaan dan verifikasi status toko UMKM oleh Admin Platform.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStoreStatusRequest;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    /**
     * Menampilkan daftar seluruh toko UMKM dengan pencarian, filter status, dan pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Store::class);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $stores = Store::query()
            ->with(['owner:id,name,email'])
            ->withCount(['products', 'orders'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('business_category', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['pending', 'active', 'rejected', 'suspended'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.stores.index', compact('stores', 'search', 'status'));
    }

    /**
     * Menampilkan detail profil toko UMKM untuk peninjauan Admin.
     */
    public function show(Store $store): View
    {
        $this->authorize('view', $store);

        $store->load(['owner:id,name,email,phone'])
            ->loadCount(['products', 'orders', 'storeCategories']);

        return view('admin.stores.show', compact('store'));
    }

    /**
     * Memperbarui status verifikasi toko UMKM oleh Admin.
     */
    public function updateStatus(UpdateStoreStatusRequest $request, Store $store): RedirectResponse
    {
        $this->authorize('manageStatus', $store);

        $validated = $request->validated();
        $newStatus = $validated['status'];

        $store->update([
            'status' => $newStatus,
            'rejection_reason' => $newStatus === 'rejected' ? ($validated['rejection_reason'] ?? null) : null,
            'verified_at' => $newStatus === 'active' ? ($store->verified_at ?? now()) : $store->verified_at,
        ]);

        return redirect()
            ->route('admin.stores.show', $store)
            ->with('success', 'Status verifikasi toko berhasil diperbarui.');
    }
}
