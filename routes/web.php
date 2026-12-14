<?php

use App\Http\Controllers\Dev\ComponentsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Storefront\BasketController;
use App\Http\Controllers\Storefront\BasketItemController;
use App\Http\Controllers\Storefront\BrowseController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductPageController;
use App\Http\Controllers\Storefront\SellController;
use App\Http\Controllers\Storefront\StoreApplicationController;
use App\Http\Controllers\Storefront\StorePageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Storefront. The cart arrives in chunk 4.
*/
Route::get('/', HomeController::class)->name('home');

// Browsing and search: /products?q=… is the search results page.
Route::get('/products', [BrowseController::class, 'index'])->name('products.index');
Route::get('/categories/{slug}', [BrowseController::class, 'category'])->name('categories.show');
// Old search address; keeps the query.
Route::get('/search', fn (Request $request) => redirect()->route('products.index', $request->query()))->name('search');

Route::get('/products/{slug}', ProductPageController::class)->name('products.show');

Route::get('/stores/{slug}', StorePageController::class)->name('stores.show');

// Basket lines, for guests (session) and signed-in shoppers alike.
Route::prefix('basket/items')->name('basket.items.')->middleware('throttle:60,1')->group(function () {
    Route::post('/{product:slug}', [BasketItemController::class, 'store'])->name('store');
    Route::patch('/{product:slug}', [BasketItemController::class, 'update'])->name('update');
    Route::delete('/{product:slug}', [BasketItemController::class, 'destroy'])->name('destroy');
});

Route::get('/basket', BasketController::class)->name('basket');
Route::redirect('/cart', '/basket', 301);

// Selling: the landing page is public; applying needs a confirmed email.
Route::get('/sell', SellController::class)->name('sell');

Route::middleware(['auth', 'verified'])->prefix('sell')->name('sell.')->group(function () {
    Route::get('/apply', [StoreApplicationController::class, 'create'])->name('apply');
    Route::post('/apply', [StoreApplicationController::class, 'store'])->name('apply.store');
    Route::get('/application', [StoreApplicationController::class, 'show'])->name('application');
    Route::get('/application/edit', [StoreApplicationController::class, 'edit'])->name('application.edit');
    Route::put('/application', [StoreApplicationController::class, 'update'])->name('application.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

/*
| Local-only component reference sheet. Returns 404 outside APP_ENV=local.
*/
Route::middleware('local-only')->prefix('dev')->name('dev.')->group(function () {
    Route::get('/components', [ComponentsController::class, 'show'])->name('components');
    Route::post('/components/toast', [ComponentsController::class, 'toast'])->name('components.toast');
});
