<?php

/**
 * Tujuan: Resource Controller CRUD produk milik Seller beserta pengelolaan gambar utama dan mutasi stok.
 */

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\AdjustProductStockRequest;
use App\Http\Requests\Seller\StoreProductRequest;
use App\Http\Requests\Seller\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk milik toko Seller yang login dengan pencarian, filter, dan pagination.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Daftarkan toko terlebih dahulu sebelum mengelola produk.');
        }

        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');

        $products = $store->products()
            ->with(['category:id,name', 'storeCategory:id,name', 'primaryImage'])
            ->filter([
                'search' => $search !== '' ? $search : null,
                'category_id' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
            ])
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::active()->orderBy('name')->get(['id', 'name']);

        return view('seller.products.index', compact(
            'store',
            'products',
            'categories',
            'search',
            'categoryId',
            'status',
            'minPrice',
            'maxPrice'
        ));
    }

    /**
     * Menampilkan formulir penambahan produk baru.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return redirect()
                ->route('seller.store.show')
                ->with('error', 'Daftarkan toko terlebih dahulu sebelum menambahkan produk.');
        }

        $this->authorize('create', Product::class);

        $categories = Category::active()->orderBy('name')->get(['id', 'name']);
        $storeCategories = $store->storeCategories()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('seller.products.create', compact('store', 'categories', 'storeCategories'));
    }

    /**
     * Menyimpan produk baru beserta mutasi stok awal dan gambar utama opsional dalam satu transaksi.
     */
   public function store(StoreProductRequest $request): RedirectResponse
{
    $this->authorize('create', Product::class);

    $user = $request->user();

    app(ProductService::class)->createProduct(
        $request->except('primary_image'),
        $user->store,
        $user,
        $request->file('primary_image')
    );

    return redirect()
        ->route('seller.products.index')
        ->with('success', 'Produk berhasil ditambahkan.');
}

    /**
     * Menampilkan detail produk milik Seller beserta riwayat mutasi stok terbaru.
     */
    public function show(Product $product): View
    {
        $this->authorize('view', $product);

        $product->load([
            'category:id,name',
            'storeCategory:id,name',
            'images',
            'primaryImage',
            'stockMutations' => fn ($query) => $query->with('creator:id,name')->latest('created_at')->limit(10),
        ]);

        return view('seller.products.show', compact('product'));
    }

    /**
     * Menampilkan formulir edit produk milik Seller.
     */
    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        $product->load('primaryImage');
        $store = auth()->user()->store;
        $categories = Category::active()->orderBy('name')->get(['id', 'name']);
        $storeCategories = $store->storeCategories()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('seller.products.edit', compact('product', 'categories', 'storeCategories'));
    }

    /**
     * Memperbarui informasi produk dan mengganti gambar utama secara aman bila ada file baru.
     */
    public function update(
    UpdateProductRequest $request,
    Product $product
): RedirectResponse {
    $this->authorize('update', $product);

    app(ProductService::class)->updateProduct(
        $product,
        $request->except('primary_image'),
        $request->file('primary_image')
    );

    return redirect()
        ->route('seller.products.show', $product)
        ->with('success', 'Produk berhasil diperbarui.');
}

    /**
     * Menyesuaikan stok produk secara atomik dan mencatat buku besar mutasi stok.
     */
    public function adjustStock(
    AdjustProductStockRequest $request,
    Product $product
): RedirectResponse {
    $this->authorize('adjustStock', $product);

    $validated = $request->validated();
    $user = $request->user();

    app(ProductService::class)->adjustStock(
        $product,
        $validated['type'],
        (int) $validated['quantity'],
        $validated['notes'] ?? null,
        $user
    );

    return redirect()
        ->route('seller.products.show', $product)
        ->with('success', 'Stok produk berhasil diperbarui.');
}

    /**
     * Menghapus produk secara lembut (SoftDeletes) agar riwayat transaksi dan mutasi stok tetap utuh.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()
            ->route('seller.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}
