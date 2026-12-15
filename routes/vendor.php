<?php

use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\FulfilmentController;
use App\Http\Controllers\Vendor\OrderController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\StoreProfileController;
use Illuminate\Support\Facades\Route;

/*
| Seller dashboard at /vendor. Loaded from bootstrap/app.php with the `web`,
| `auth` and `can:access-vendor` middleware (an approved store of one's own),
| the /vendor prefix and the `vendor.` name prefix.
*/
Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/store', [StoreProfileController::class, 'edit'])->name('store.edit');
Route::put('/store', [StoreProfileController::class, 'update'])->name('store.update');
Route::resource('products', ProductController::class)->except('show');

Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{subOrder:number}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{subOrder:number}/pack', [FulfilmentController::class, 'pack'])->name('orders.pack');
Route::post('/orders/{subOrder:number}/ship', [FulfilmentController::class, 'ship'])->name('orders.ship');
Route::put('/orders/{subOrder:number}/tracking', [FulfilmentController::class, 'tracking'])->name('orders.tracking');
Route::post('/orders/{subOrder:number}/deliver', [FulfilmentController::class, 'deliver'])->name('orders.deliver');
Route::post('/orders/{subOrder:number}/cancel', [FulfilmentController::class, 'cancel'])->name('orders.cancel');
