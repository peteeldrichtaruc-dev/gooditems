<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminMetrics;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Staff home: what's waiting, then the period's figures beside the
     * period before. Money only reaches admins (`manage-platform`).
     */
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate(['range' => ['nullable', Rule::in(array_keys(AdminMetrics::RANGES))]]);
        $metrics = AdminMetrics::for($filters['range'] ?? '30d');
        $admin = $request->user()->can('manage-platform');

        return Inertia::render('Admin/Overview', [
            'range' => $metrics->range,
            'ranges' => collect(AdminMetrics::RANGES)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'period' => [
                'from' => $metrics->start->format('j M Y'),
                'to' => $metrics->end->format('j M Y'),
            ],
            'moderation' => $metrics->moderation(),
            // Absent (not zero) for moderators: no money leaves the server.
            'sales' => $admin ? $metrics->sales() : null,
            'newUsers' => $admin ? $metrics->newUsers() : null,
            'payouts' => $admin ? $metrics->pendingPayouts() : null,
        ]);
    }
}
