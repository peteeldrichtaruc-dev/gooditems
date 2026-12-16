<?php

namespace App\Actions\Settlements;

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\User;
use App\Notifications\SettlementRecorded;
use App\Support\Money;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An admin records money a store sent Gooditems for what it owed. Capped at
 * what it owes right now, so a typo can't turn into a large credit.
 */
class RecordSettlement
{
    /** @param array{amount_cents: int, method: string, reference: string, received_on: string, note: ?string} $data */
    public function __invoke(Store $store, User $admin, array $data): Settlement
    {
        return DB::transaction(function () use ($store, $admin, $data) {
            // One settlement at a time per store, so two admins can't both apply the same payment.
            $store = Store::query()->lockForUpdate()->findOrFail($store->id);
            $owed = max(0, -StoreEarnings::summary($store)['balance_cents']);

            if ($owed === 0) {
                throw ValidationException::withMessages(['amount' => "{$store->name} doesn’t owe anything right now."]);
            }
            if ($data['amount_cents'] > $owed) {
                throw ValidationException::withMessages(['amount' => 'That’s more than '.$store->name.' owes ('.Money::format($owed).'). Enter up to that amount.']);
            }

            $settlement = new Settlement($data);
            $settlement->store()->associate($store);
            $settlement->recorder()->associate($admin);
            $settlement->save();

            ModerationLog::record($admin, ModerationAction::SettlementRecorded, $settlement,
                Money::format($settlement->amount_cents)." by {$settlement->methodLabel()}, reference {$settlement->reference}.".($settlement->note ? " {$settlement->note}" : ''));

            $store->loadMissing('user');
            $store->user?->notify(new SettlementRecorded($settlement));

            return $settlement;
        });
    }
}
