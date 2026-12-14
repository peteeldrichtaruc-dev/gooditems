<?php

use App\Http\Controllers\Dev\ComponentsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\SellController;
use App\Http\Controllers\Storefront\StoreApplicationController;
use App\Http\Controllers\Storefront\StorePageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Storefront. Stores, products, search and the cart arrive in roadmap chunks 1–4;
| until then the home page shows demo data locally and empty states elsewhere.
*/
Route::get('/', HomeController::class)->name('home');

// Placeholders so every storefront link lands somewhere honest until its chunk ships.
$comingSoon = fn (string $title, string $message) => Inertia::render('Storefront/ComingSoon', [
    'title' => $title,
    'message' => $message,
]);

Route::get('/search', fn (Request $request) => $comingSoon(
    'Search',
    $request->filled('q')
        ? 'Search isn’t open yet, so we couldn’t look for “'.str($request->string('q'))->limit(60).'”. It arrives once the first stalls are stocked.'
        : 'Search isn’t open yet. It arrives once the first stalls are stocked.',
))->name('search');

Route::get('/categories/{slug}', fn () => $comingSoon(
    'Aisles',
    'Aisles open once sellers start listing products.',
))->name('categories.show');

Route::get('/products/{slug}', fn () => $comingSoon(
    'Products',
    'Product pages open soon.',
))->name('products.show');

Route::get('/stores/{slug}', StorePageController::class)->name('stores.show');

Route::get('/cart', fn () => $comingSoon(
    'Your basket',
    'Your basket will hold items from several stores and check out in one go. It opens soon.',
))->name('cart');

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
