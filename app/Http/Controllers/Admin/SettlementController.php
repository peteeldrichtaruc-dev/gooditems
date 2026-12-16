<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settlements\RecordSettlement;
use App\Actions\Settlements\VoidSettlement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordSettlementRequest;
use App\Http\Requests\Admin\VoidSettlementRequest;
use App\Models\Settlement;
use App\Models\Store;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Admins record money a store sent for what it owed, or void one recorded by mistake. */
class SettlementController extends Controller
{
    public function store(RecordSettlementRequest $request, Store $store, RecordSettlement $record): RedirectResponse
    {
        $settlement = $record($store, $request->user(), $request->settlement());
        Inertia::flash('toast', ['type' => 'success', 'message' => Money::format($settlement->amount_cents)." from {$store->name} recorded. They’ve been emailed."]);

        return back();
    }

    public function void(VoidSettlementRequest $request, Settlement $settlement, VoidSettlement $void): RedirectResponse
    {
        $void($settlement, $request->user(), $request->validated('reason'));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Settlement voided. '.$settlement->store->name.' has been emailed.']);

        return back();
    }
}
