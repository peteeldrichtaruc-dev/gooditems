<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DeviceController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProblemController;
use App\Http\Controllers\Account\ReviewController;
use App\Http\Controllers\Account\TwoFactorController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Dev\ComponentsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seo\RobotsController;
use App\Http\Controllers\Seo\SitemapController;
use App\Http\Controllers\Storefront\BasketController;
use App\Http\Controllers\Storefront\BasketItemController;
use App\Http\Controllers\Storefront\BrowseController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LegalController;
use App\Http\Controllers\Storefront\ProductPageController;
use App\Http\Controllers\Storefront\SellController;
use App\Http\Controllers\Storefront\StoreApplicationController;
use App\Http\Controllers\Storefront\StoreIndexController;
use App\Http\Controllers\Storefront\StorePageController;
use App\Http\Controllers\Webhooks\PayMongoWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Storefront. The cart arrives in chunk 4.
*/
Route::get('/', HomeController::class)->name('home');

// Content-Security-Policy violation reports from browsers (no session, no CSRF).
Route::post('/csp-report', CspReportController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('csp-report');

// For search engines.
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// Browsing and search: /products?q=… is the search results page.
Route::get('/products', [BrowseController::class, 'index'])->middleware('throttle:search')->name('products.index');
Route::get('/categories/{slug}', [BrowseController::class, 'category'])->middleware('throttle:search')->name('categories.show');
// Old search address; keeps the query.
Route::get('/search', fn (Request $request) => redirect()->route('products.index', $request->query()))->name('search');

Route::get('/products/{slug}', ProductPageController::class)->name('products.show');

// The Stalls page: every approved store, with a name search and an aisle filter.
Route::get('/stores', StoreIndexController::class)->middleware('throttle:search')->name('stores.index');
Route::get('/stores/{slug}', StorePageController::class)->name('stores.show');

// Basket lines, for guests (session) and signed-in shoppers alike.
Route::prefix('basket/items')->name('basket.items.')->middleware('throttle:60,1')->group(function () {
    Route::post('/{product:slug}', [BasketItemController::class, 'store'])->name('store');
    Route::patch('/{product:slug}', [BasketItemController::class, 'update'])->name('update');
    Route::delete('/{product:slug}', [BasketItemController::class, 'destroy'])->name('destroy');
});

Route::get('/basket', BasketController::class)->name('basket');
Route::redirect('/cart', '/basket', 301);

// Checkout: signed in with a confirmed email (order emails go there).
Route::middleware(['auth', 'verified'])->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'show'])->name('show');
    Route::post('/', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('store');
});

// Selling: the landing page is public; applying needs a confirmed email.
Route::get('/sell', SellController::class)->name('sell');

// Terms of Use, Seller Agreement, Privacy Policy and Returns & Refunds Policy (resources/legal).
Route::get('/terms', LegalController::class)->defaults('document', 'terms')->name('legal.terms');
Route::get('/seller-terms', LegalController::class)->defaults('document', 'seller-terms')->name('legal.seller-terms');
Route::get('/privacy', LegalController::class)->defaults('document', 'privacy')->name('legal.privacy');
Route::get('/refunds', LegalController::class)->defaults('document', 'refunds')->name('legal.refunds');

Route::middleware(['auth', 'verified'])->prefix('sell')->name('sell.')->group(function () {
    Route::get('/apply', [StoreApplicationController::class, 'create'])->name('apply');
    Route::post('/apply', [StoreApplicationController::class, 'store'])->middleware('throttle:store-application')->name('apply.store');
    Route::get('/application', [StoreApplicationController::class, 'show'])->name('application');
    Route::get('/application/edit', [StoreApplicationController::class, 'edit'])->name('application.edit');
    Route::put('/application', [StoreApplicationController::class, 'update'])->middleware('throttle:store-application')->name('application.update');
});

// PayMongo's events (signature-checked, no session needed).
Route::post('/webhooks/paymongo', PayMongoWebhookController::class)
    ->middleware('throttle:120,1')->name('webhooks.paymongo');

Route::middleware('auth')->group(function () {
    // Saved delivery addresses.
    Route::prefix('account/addresses')->name('account.addresses.')->controller(AddressController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/new', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{address}/edit', 'edit')->name('edit');
        Route::put('/{address}', 'update')->name('update');
        Route::patch('/{address}/default', 'makeDefault')->name('default');
        Route::delete('/{address}', 'destroy')->name('destroy');
    });

    // Order history (orders stay readable after the email is changed).
    Route::get('/account/orders', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('/account/orders/{order:number}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::post('/account/orders/{order:number}/pay', [OrderController::class, 'pay'])
        ->middleware('throttle:10,1')->name('account.orders.pay');

    // Problems with delivered parcels.
    Route::get('/account/problems', [ProblemController::class, 'index'])->name('account.problems.index');
    Route::get('/account/problems/new/{subOrder:number}', [ProblemController::class, 'create'])->name('account.problems.create');
    Route::post('/account/problems/new/{subOrder:number}', [ProblemController::class, 'store'])
        ->middleware('throttle:10,1')->name('account.problems.store');
    Route::get('/account/problems/{problem}', [ProblemController::class, 'show'])->name('account.problems.show');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/account/problems/{problem}/escalate', [ProblemController::class, 'escalate'])->name('account.problems.escalate');
        Route::post('/account/problems/{problem}/refunds/{refund}/confirm', [ProblemController::class, 'confirmRefund'])->name('account.problems.refunds.confirm');
        Route::post('/account/problems/{problem}/refunds/{refund}/dispute', [ProblemController::class, 'disputeRefund'])->name('account.problems.refunds.dispute');
    });

    Route::get('/account/security', [TwoFactorController::class, 'show'])->name('account.security.show');
    Route::post('/account/security/two-factor', [TwoFactorController::class, 'confirm'])
        ->middleware('throttle:5,1')->name('account.security.two-factor.confirm');
    Route::delete('/account/security/two-factor', [TwoFactorController::class, 'disable'])
        ->middleware('throttle:5,1')->name('account.security.two-factor.disable');

    Route::get('/account/devices', [DeviceController::class, 'index'])->name('account.devices.index');
    Route::delete('/account/devices', [DeviceController::class, 'destroyOthers'])
        ->middleware('throttle:5,1')->name('account.devices.destroy-others');

    Route::get('/account/reviews', [ReviewController::class, 'index'])->name('account.reviews.index');
    Route::get('/account/reviews/new/{item}', [ReviewController::class, 'create'])->name('account.reviews.create');
    Route::post('/account/reviews/new/{item}', [ReviewController::class, 'store'])
        ->middleware('throttle:10,1')->name('account.reviews.store');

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
