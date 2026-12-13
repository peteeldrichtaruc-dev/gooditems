<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Storefront. The home page is a design shell with static sample content;
| stores, products, search and the cart arrive in roadmap chunks 1–4.
*/
Route::inertia('/', 'Storefront/Home')->name('home');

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
    'Product pages open once sellers start listing. The products on the home page are samples.',
))->name('products.show');

Route::get('/stores/{slug}', fn () => $comingSoon(
    'Stores',
    'Store pages open once the first sellers are approved. The stores on the home page are samples.',
))->name('stores.show');

Route::get('/cart', fn () => $comingSoon(
    'Your basket',
    'Your basket will hold items from several stores and check out in one go. It opens soon.',
))->name('cart');

Route::get('/sell', fn () => $comingSoon(
    'Sell on Gooditems',
    'Seller applications open soon. You’ll apply with your store name, what you sell and where you ship from, and our team reviews every application before your stall opens.',
))->name('sell');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
