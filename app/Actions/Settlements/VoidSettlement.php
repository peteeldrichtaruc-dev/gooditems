<?php

namespace App\Actions\Settlements;

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Settlement;
use App\Models\User;
use App\Notifications\SettlementVoided;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A settlement recorded by mistake stops counting. It stays on record, with the reason. */
class VoidSettlement
{
    public function __invoke(Settlement $settlement, User $admin, string $reason): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $reason) {
            $settlement = Settlement::query()->lockForUpdate()->findOrFail($settlement->id);

            if ($settlement->isVoided()) {
                throw ValidationException::withMessages(['reason' => 'This settlement was already voided.']);
            }

            $settlement->forceFill(['voided_at' => now(), 'void_reason' => $reason]);
            $settlement->voider()->associate($admin);
            $settlement->save();

            ModerationLog::record($admin, ModerationAction::SettlementVoided, $settlement, $reason);

            $settlement->load('store.user');
            $settlement->store->user?->notify(new SettlementVoided($settlement));

            return $settlement;
        });
    }
}
