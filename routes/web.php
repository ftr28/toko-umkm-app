<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Buyer\DashboardController as BuyerDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
use App\Http\Controllers\Seller\StoreCategoryController as SellerStoreCategoryController;
use App\Http\Controllers\Seller\StoreController as SellerStoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Redirect umum pasca-login/akses /dashboard berdasarkan peran pengguna di database.
Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->dashboardRouteName());
})->middleware(['auth', 'active'])->name('dashboard');

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('categories', AdminCategoryController::class);
        Route::get('/stores', [AdminStoreController::class, 'index'])->name('stores.index');
        Route::get('/stores/{store}', [AdminStoreController::class, 'show'])->name('stores.show');
        Route::patch('/stores/{store}/status', [AdminStoreController::class, 'updateStatus'])->name('stores.updateStatus');
    });

Route::middleware(['auth', 'active', 'role:seller'])
    ->prefix('seller')
    ->name('seller.')
    ->group(function () {
        Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/store', [SellerStoreController::class, 'show'])->name('store.show');
        Route::get('/store/create', [SellerStoreController::class, 'create'])->name('store.create');
        Route::post('/store', [SellerStoreController::class, 'store'])->name('store.store');
        Route::get('/store/{store}/edit', [SellerStoreController::class, 'edit'])->name('store.edit');
        Route::put('/store/{store}', [SellerStoreController::class, 'update'])->name('store.update');
        Route::resource('store-categories', SellerStoreCategoryController::class)->except(['show']);
        Route::patch('/products/{product}/stock', [SellerProductController::class, 'adjustStock'])->name('products.adjustStock');
        Route::resource('products', SellerProductController::class);
    });

Route::middleware(['auth', 'active', 'role:buyer'])
    ->prefix('buyer')
    ->name('buyer.')
    ->group(function () {
        Route::get('/dashboard', [BuyerDashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
