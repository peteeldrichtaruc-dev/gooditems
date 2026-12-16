<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CodLimitRequest;
use App\Http\Requests\Admin\CommissionRequest;
use App\Http\Requests\Admin\SettlementDetailsRequest;
use App\Http\Requests\Admin\ShippingDefaultsRequest;
use App\Models\ModerationLog;
use App\Models\Setting;
use App\Models\Store;
use App\Support\CodLimit;
use App\Support\Commission;
use App\Support\Money;
use App\Support\SettlementDetails;
use App\Support\ShippingDefaults;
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
            'shipping' => [
                'suggested' => ($c = ShippingDefaults::suggestedCents()) === null ? '' : Money::centavosToPesos($c),
                'max' => Money::centavosToPesos(ShippingDefaults::maxCents()),
                'above_max' => Store::query()->where('shipping_fee_cents', '>', ShippingDefaults::maxCents())->count(),
            ],
            'settlement' => SettlementDetails::all(),
            'codLimit' => [
                'limit' => Money::centavosToPesos(CodLimit::cents()),
                'ceiling' => Money::format(CodLimit::CEILING_CENTS),
            ],
        ]);
    }

    public function updateShipping(ShippingDefaultsRequest $request): RedirectResponse
    {
        $show = fn (?int $c) => $c === null ? 'none' : Money::format($c);
        $before = [ShippingDefaults::suggestedCents(), ShippingDefaults::maxCents()];
        $after = [$request->suggestedCents(), $request->maxCents()];

        if ($before !== $after) {
            Setting::put(ShippingDefaults::SUGGESTED, $after[0] === null ? null : (string) $after[0]);
            $setting = Setting::put(ShippingDefaults::MAX, (string) $after[1]);
            ModerationLog::record($request->user(), ModerationAction::ShippingDefaultsChanged, $setting,
                "Suggested fee {$show($before[0])} → {$show($after[0])}; maximum {$show($before[1])} → {$show($after[1])}.");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping defaults saved.']);

        return back();
    }

    public function updateSettlementDetails(SettlementDetailsRequest $request): RedirectResponse
    {
        $before = SettlementDetails::all();
        $after = $request->details();

        if ($before !== $after) {
            $setting = SettlementDetails::put($after);
            $say = fn (array $d) => ($d['gcash_number'] !== '' ? "GCash {$d['gcash_number']} ({$d['gcash_name']})" : 'no GCash')
                .'; '.($d['bank_account_number'] !== '' ? "{$d['bank_name']} {$d['bank_account_number']} ({$d['bank_account_name']})" : 'no bank');
            ModerationLog::record($request->user(), ModerationAction::SettlementDetailsChanged, $setting, "{$say($before)} → {$say($after)}.");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment details saved. Stores that owe see them on their earnings page.']);

        return back();
    }

    public function updateCodLimit(CodLimitRequest $request): RedirectResponse
    {
        $old = CodLimit::cents();
        $new = $request->cents();

        if ($new !== $old) {
            $setting = Setting::put(CodLimit::SETTING, (string) $new);
            ModerationLog::record($request->user(), ModerationAction::CodLimitChanged, $setting,
                'From '.Money::format($old).' to '.Money::format($new).'.');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved. Stores owing '.Money::format($new).' or more can’t take Cash on Delivery orders.']);

        return back();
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
