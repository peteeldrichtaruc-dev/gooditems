<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Local-only reference sheet for the core components in both design
 * registers (/dev/components, ?register=product). Not a feature: it 404s
 * outside the local environment and holds no real data.
 */
class ComponentsController extends Controller
{
    public function show(Request $request): Response
    {
        $rows = collect([
            ['id' => 1, 'name' => 'Kape Bukid', 'owner' => 'Rosa Dimaculangan', 'status' => 'approved', 'products' => 12],
            ['id' => 2, 'name' => 'Luwad Studio', 'owner' => 'Miguel Aquino', 'status' => 'pending', 'products' => 0],
            ['id' => 3, 'name' => 'Habi Lane', 'owner' => 'Teresa Lim', 'status' => 'suspended', 'products' => 7],
        ]);

        $page = (int) $request->integer('page', 2);

        return Inertia::render('Dev/Components', [
            'register' => $request->query('register') === 'product' ? 'product' : 'brand',
            'rows' => $rows,
            'pagination' => (new LengthAwarePaginator(array_fill(0, 20, null), 134, 20, max(1, $page), [
                'path' => $request->url(),
                'query' => $request->only('register'),
            ]))->onEachSide(1)->toArray(),
        ]);
    }

    public function toast(Request $request): RedirectResponse
    {
        $type = $request->input('type') === 'error' ? 'error' : 'success';

        Inertia::flash('toast', [
            'type' => $type,
            'message' => $type === 'error'
                ? 'We couldn’t save the store. Check the highlighted fields and try again.'
                : 'Store details saved.',
        ]);

        return back();
    }
}
