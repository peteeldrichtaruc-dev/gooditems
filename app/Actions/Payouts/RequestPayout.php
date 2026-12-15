<?php

namespace App\Actions\Payouts;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\Store;
use App\Support\Money;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A stall asks to be paid. The store row is locked so two requests can't
 * both pass the balance check; the account is copied onto the payout.
 */
class RequestPayout
{
    public function __invoke(Store $store, int $amountCents): Payout
    {
        return DB::transaction(function () use ($store, $amountCents) {
            Store::query()->whereKey($store->id)->lockForUpdate()->first();

            $account = $store->payoutAccount()->first();
            $fail = fn (string $message) => throw ValidationException::withMessages(['amount' => $message]);

            if (! $account) {
                $fail('Add a payout account first, so we know where to send it.');
            }
            if ($store->payouts()->where('status', PayoutStatus::Requested)->exists()) {
                $fail('You already have a payout on its way. You can ask for another once it’s paid.');
            }

            $balance = StoreEarnings::summary($store)['balance_cents'];
            if ($amountCents < Payout::MINIMUM_CENTS) {
                $fail('The smallest payout is '.Money::format(Payout::MINIMUM_CENTS).'.');
            }
            if ($amountCents > $balance) {
                $fail($balance < Payout::MINIMUM_CENTS
                    ? 'You need at least '.Money::format(Payout::MINIMUM_CENTS).' available to ask for a payout.'
                    : 'That’s more than you have available ('.Money::format($balance).').');
            }

            $details = $account->details();

            return $store->payouts()->create([
                'amount_cents' => $amountCents,
                'account_type' => $account->type,
                'account_provider' => $details['provider'],
                'account_name' => $account->account_name,
                'account_number' => $account->account_number,
            ]);
        });
    }
}
