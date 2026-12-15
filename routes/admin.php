<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\StoreController;
use Illuminate\Support\Facades\Route;

/*
| Platform staff area at /admin (moderators and admins). Loaded from
| bootstrap/app.php with the `web`, `auth` and `can:access-admin` middleware,
| the /admin prefix and the `admin.` name prefix. Admin-only sections add
| `can:manage-platform` on their own routes.
*/
Route::get('/', OverviewController::class)->name('overview');

// Store applications (moderators and admins).
Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
Route::get('/stores/{store}', [StoreController::class, 'show'])->name('stores.show');
Route::post('/stores/{store}/approve', [StoreController::class, 'approve'])->name('stores.approve');
Route::post('/stores/{store}/reject', [StoreController::class, 'reject'])->name('stores.reject');

// Categories (admins only).
Route::middleware('can:manage-platform')->group(function () {
    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('/categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
});

// Products on the storefront (moderators and admins).
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products/{product}/unpublish', [ProductController::class, 'unpublish'])->name('products.unpublish');

// Orders (moderators and admins, read-only).
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order:number}', [OrderController::class, 'show'])->name('orders.show');
