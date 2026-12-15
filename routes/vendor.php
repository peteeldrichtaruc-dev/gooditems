<?php

use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\EarningsController;
use App\Http\Controllers\Vendor\FulfilmentController;
use App\Http\Controllers\Vendor\OrderController;
use App\Http\Controllers\Vendor\PayoutAccountController;
use App\Http\Controllers\Vendor\PayoutController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\ReviewController;
use App\Http\Controllers\Vendor\StoreProfileController;
use Illuminate\Support\Facades\Route;

/*
| Seller dashboard at /vendor. Loaded from bootstrap/app.php with `web` and
| `auth`, the /vendor prefix and the `vendor.` name prefix. Each group adds
| its own gate:
| - fulfil-orders: an approved store, or a suspended one finishing the orders
|   shoppers already placed (pack, ship, cancel);
| - access-vendor: everything else, approved stores only.
*/
Route::middleware('can:fulfil-orders')->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{subOrder:number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{subOrder:number}/pack', [FulfilmentController::class, 'pack'])->name('orders.pack');
    Route::post('/orders/{subOrder:number}/ship', [FulfilmentController::class, 'ship'])->name('orders.ship');
    Route::put('/orders/{subOrder:number}/tracking', [FulfilmentController::class, 'tracking'])->name('orders.tracking');
    Route::post('/orders/{subOrder:number}/deliver', [FulfilmentController::class, 'deliver'])->name('orders.deliver');
    Route::post('/orders/{subOrder:number}/cancel', [FulfilmentController::class, 'cancel'])->name('orders.cancel');
});

Route::middleware('can:access-vendor')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/store', [StoreProfileController::class, 'edit'])->name('store.edit');
    Route::put('/store', [StoreProfileController::class, 'update'])->name('store.update');
    Route::resource('products', ProductController::class)->except('show');

    // Reviews of the stall's products, with one reply each.
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::put('/reviews/{review}/reply', [ReviewController::class, 'reply'])->middleware('throttle:30,1')->name('reviews.reply');

    // Earnings and where payouts go.
    Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
    Route::post('/earnings/payouts', [PayoutController::class, 'store'])->middleware('throttle:10,1')->name('earnings.payouts.store');
    Route::get('/payout-account', [PayoutAccountController::class, 'edit'])->name('earnings.account.edit');
    Route::put('/payout-account', [PayoutAccountController::class, 'update'])->name('earnings.account.update');
});
