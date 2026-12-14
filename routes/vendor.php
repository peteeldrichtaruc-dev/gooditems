<?php

use App\Http\Controllers\Vendor\DashboardController;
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
