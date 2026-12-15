<?php

namespace App\Http\Controllers\Vendor;

use App\Actions\Payouts\RequestPayout;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\PayoutRequest;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PayoutController extends Controller
{
    public function store(PayoutRequest $request, RequestPayout $requestPayout): RedirectResponse
    {
        $payout = $requestPayout($request->user()->store, $request->cents());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payout of '.Money::format($payout->amount_cents).' requested. We’ll email you when it’s sent.']);

        return redirect()->route('vendor.earnings.index');
    }
}
