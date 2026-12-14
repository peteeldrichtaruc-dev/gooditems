<?php

use App\Http\Controllers\Admin\OverviewController;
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
