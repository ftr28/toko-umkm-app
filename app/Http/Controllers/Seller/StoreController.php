<?php

/**
 * Tujuan: Controller pengelolaan profil toko UMKM milik Seller yang sedang login.
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\CreateStoreRequest;
use App\Http\Requests\Seller\UpdateStoreRequest;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    /**
     * Menampilkan profil toko milik Seller (atau empty state jika belum memiliki toko).
     */
    public function show(Request $request): View
    {
        $store = $request->user()->store;

        if ($store) {
            $this->authorize('view', $store);
            $store->loadCount(['products', 'orders', 'storeCategories']);
        }

        return view('seller.store.show', compact('store'));
    }

    /**
     * Menampilkan formulir pendaftaran toko baru bagi Seller yang belum memiliki toko.
     */
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->store()->withTrashed()->exists()) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Setiap penjual hanya dapat memiliki satu toko.');
        }

        $this->authorize('create', Store::class);

        return view('seller.store.create');
    }

    /**
     * Menyimpan pendaftaran toko baru dengan pemilik diambil dari user login.
     */
    public function store(CreateStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', Store::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['status'] = 'pending';
        $data['balance'] = 0;

        Store::create($data);

        return redirect()
            ->route('seller.store.show')
            ->with('success', 'Pendaftaran toko berhasil disimpan dan menunggu verifikasi Admin.');
    }

    /**
     * Menampilkan formulir edit profil toko milik Seller.
     */
    public function edit(Store $store): View
    {
        $this->authorize('update', $store);

        return view('seller.store.edit', compact('store'));
    }

    /**
     * Memperbarui profil toko milik Seller tanpa mengizinkan perubahan kepemilikan atau status.
     */
    public function update(UpdateStoreRequest $request, Store $store): RedirectResponse
    {
        $this->authorize('update', $store);

        $store->update($request->validated());

        return redirect()
            ->route('seller.store.show')
            ->with('success', 'Profil toko berhasil diperbarui.');
    }
}
