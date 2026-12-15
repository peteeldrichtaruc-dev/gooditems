<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommissionRequest;
use App\Models\ModerationLog;
use App\Models\Setting;
use App\Models\Store;
use App\Support\Commission;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Platform settings (admins only): the commission rate for now. */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        $bps = Commission::platformBps();
        $setting = Setting::query()->where('key', Setting::COMMISSION_BPS)->first();

        $history = $setting
            ? ModerationLog::query()->whereMorphedTo('subject', $setting)->with('actor:id,name')
                ->latest('created_at')->latest('id')->limit(10)->get()
                ->map(fn (ModerationLog $log) => [
                    'id' => $log->id,
                    'actor' => $log->actor?->name ?? 'A former staff member',
                    'reason' => $log->reason,
                    'at' => $log->created_at->toIso8601String(),
                ])
            : collect();

        return Inertia::render('Admin/Settings', [
            'commission' => [
                'percent' => rtrim(Commission::percent($bps), '%'),
                'label' => Commission::percent($bps),
                'overrides' => Store::query()->whereNotNull('commission_bps')->orderBy('name')->get(['id', 'name', 'commission_bps'])
                    ->map(fn (Store $store) => ['id' => $store->id, 'name' => $store->name, 'label' => Commission::percent($store->commission_bps)]),
            ],
            'history' => $history,
        ]);
    }

    public function updateCommission(CommissionRequest $request): RedirectResponse
    {
        $old = Commission::platformBps();
        $new = $request->bps();

        if ($new !== $old) {
            $setting = Setting::put(Setting::COMMISSION_BPS, (string) $new);
            ModerationLog::record($request->user(), ModerationAction::CommissionChanged, $setting,
                'From '.Commission::percent($old).' to '.Commission::percent($new).'. Applies to new orders.');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commission saved. New orders use '.Commission::percent($new).'.']);

        return back();
    }

    public function updateStoreCommission(CommissionRequest $request, Store $store): RedirectResponse
    {
        $old = $store->commission_bps;
        $new = $request->bps();
        $platform = Commission::percent(Commission::platformBps());

        if ($new !== $old) {
            $store->forceFill(['commission_bps' => $new])->save();
            ModerationLog::record($request->user(), ModerationAction::StoreCommissionChanged, $store,
                'From '.($old === null ? "the platform rate ({$platform})" : Commission::percent($old))
                .' to '.($new === null ? "the platform rate ({$platform})" : Commission::percent($new)).'. Applies to new orders.');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $new === null
            ? "{$store->name} uses the platform rate ({$platform}) for new orders."
            : "{$store->name} pays ".Commission::percent($new).' on new orders.']);

        return back();
    }
}
