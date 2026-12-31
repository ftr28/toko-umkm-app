<?php

/**
 * Tujuan: Controller pengelolaan etalase/kategori internal toko (StoreCategory) oleh Seller pemilik toko.
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreStoreCategoryRequest;
use App\Http\Requests\Seller\UpdateStoreCategoryRequest;
use App\Models\StoreCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreCategoryController extends Controller
{
    /**
     * Menampilkan daftar etalase internal milik toko Seller yang login.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Daftarkan toko terlebih dahulu sebelum mengelola etalase toko.');
        }

        $this->authorize('viewAny', StoreCategory::class);

        $storeCategories = $store->storeCategories()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10);

        return view('seller.store-categories.index', compact('store', 'storeCategories'));
    }

    /**
     * Menampilkan formulir penambahan etalase internal toko.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Daftarkan toko terlebih dahulu sebelum mengelola etalase toko.');
        }

        $this->authorize('create', StoreCategory::class);

        return view('seller.store-categories.create', compact('store'));
    }

    /**
     * Menyimpan etalase internal baru pada toko milik Seller yang login.
     */
    public function store(StoreStoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', StoreCategory::class);

        $data = $request->validated();
        $data['store_id'] = $request->user()->store->id;

        StoreCategory::create($data);

        return redirect()
            ->route('seller.store-categories.index')
            ->with('success', 'Etalase toko berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir edit etalase internal milik Seller.
     */
    public function edit(StoreCategory $storeCategory): View
    {
        $this->authorize('update', $storeCategory);

        return view('seller.store-categories.edit', compact('storeCategory'));
    }

    /**
     * Memperbarui etalase internal milik Seller.
     */
    public function update(UpdateStoreCategoryRequest $request, StoreCategory $storeCategory): RedirectResponse
    {
        $this->authorize('update', $storeCategory);

        $storeCategory->update($request->validated());

        return redirect()
            ->route('seller.store-categories.index')
            ->with('success', 'Etalase toko berhasil diperbarui.');
    }

    /**
     * Menghapus etalase internal milik Seller (products.store_category_id otomatis SET NULL).
     */
    public function destroy(StoreCategory $storeCategory): RedirectResponse
    {
        $this->authorize('delete', $storeCategory);

        $storeCategory->delete();

        return redirect()
            ->route('seller.store-categories.index')
            ->with('success', 'Etalase toko berhasil dihapus.');
    }
}
