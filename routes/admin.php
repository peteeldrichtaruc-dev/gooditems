<?php

use App\Http\Controllers\Admin\OverviewController;
use Illuminate\Support\Facades\Route;

/*
| Platform staff area at /admin (moderators and admins). Loaded from
| bootstrap/app.php with the `web`, `auth` and `can:access-admin` middleware,
| the /admin prefix and the `admin.` name prefix. Admin-only sections add
| `can:manage-platform` on their own routes.
*/
Route::get('/', OverviewController::class)->name('overview');
