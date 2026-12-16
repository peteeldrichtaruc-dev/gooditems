<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ModerationLogController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\ProblemController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Platform staff area at /admin (moderators and admins). Loaded from
| bootstrap/app.php with the `web`, `auth` and `can:access-admin` middleware,
| the /admin prefix and the `admin.` name prefix. Admin-only sections add
| `can:manage-platform` on their own routes.
*/
Route::get('/', OverviewController::class)->name('overview');
Route::get('/log', ModerationLogController::class)->name('log');

// Store applications (moderators and admins).
Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
Route::get('/stores/{store}', [StoreController::class, 'show'])->name('stores.show');
Route::post('/stores/{store}/approve', [StoreController::class, 'approve'])->name('stores.approve');
Route::post('/stores/{store}/reject', [StoreController::class, 'reject'])->name('stores.reject');
Route::post('/stores/{store}/suspend', [StoreController::class, 'suspend'])->name('stores.suspend');
Route::post('/stores/{store}/reinstate', [StoreController::class, 'reinstate'])->name('stores.reinstate');

// Categories, settings and commission (admins only).
Route::middleware('can:manage-platform')->group(function () {
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payouts/{payout}', [PayoutController::class, 'show'])->name('payouts.show');
    Route::put('/payouts/{payout}/paid', [PayoutController::class, 'paid'])->name('payouts.paid');
    Route::put('/payouts/{payout}/decline', [PayoutController::class, 'decline'])->name('payouts.decline');
    Route::post('/stores/{store}/settlements', [SettlementController::class, 'store'])->name('settlements.store');
    Route::put('/settlements/{settlement}/void', [SettlementController::class, 'void'])->name('settlements.void');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('/categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');

    // Settings and commission.
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}/role', [UserController::class, 'role'])->name('users.role');
    Route::post('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reinstate', [UserController::class, 'reinstate'])->name('users.reinstate');
    Route::put('/settings/shipping', [SettingsController::class, 'updateShipping'])->name('settings.shipping');
    Route::put('/settings/settlement', [SettingsController::class, 'updateSettlementDetails'])->name('settings.settlement');
    Route::put('/settings/cod-limit', [SettingsController::class, 'updateCodLimit'])->name('settings.cod_limit');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/commission', [SettingsController::class, 'updateCommission'])->name('settings.commission');
    Route::put('/stores/{store}/commission', [SettingsController::class, 'updateStoreCommission'])->name('stores.commission');
});

// Products on the storefront (moderators and admins).
// Problem reports: every one to read, escalated ones to decide (moderators and admins).
Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show');
Route::post('/problems/{problem}/decide', [ProblemController::class, 'decide'])->middleware('throttle:30,1')->name('problems.decide');

Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/reviews/{review}/hide', [ReviewController::class, 'hide'])->name('reviews.hide');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products/{product}/unpublish', [ProductController::class, 'unpublish'])->name('products.unpublish');

// Orders (moderators and admins, read-only).
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order:number}', [OrderController::class, 'show'])->name('orders.show');
