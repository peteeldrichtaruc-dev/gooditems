<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Staff home. Metrics and queues arrive with their chunks (1, 2, 9, 10);
     * until then it explains what this role can do here.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Overview');
    }
}
