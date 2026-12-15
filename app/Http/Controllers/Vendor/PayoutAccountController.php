<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\PayoutAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Where the stall's payouts go. The full number is never sent back to the page. */
class PayoutAccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $account = $request->user()->store->payoutAccount;

        return Inertia::render('Vendor/PayoutAccount', [
            'account' => $account ? [
                'type' => $account->type,
                'bank_name' => $account->bank_name,
                'account_name' => $account->account_name,
                'masked_number' => $account->maskedNumber(),
                'label' => $account->label(),
            ] : null,
            'banks' => PayoutAccountRequest::BANKS,
        ]);
    }

    public function update(PayoutAccountRequest $request): RedirectResponse
    {
        $request->user()->store->payoutAccount()->updateOrCreate([], $request->account());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payout account saved.']);

        return redirect()->route('vendor.earnings.index');
    }
}
