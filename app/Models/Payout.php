<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money Gooditems sends a stall. Requested by the seller, then paid (with
 * the bank or GCash reference) or declined (with a reason) by an admin.
 * The account is copied when requested, so later changes don't move it.
 */
class Payout extends Model
{
    use HasFactory;

    public const MINIMUM_CENTS = 50000;

    protected $fillable = ['amount_cents', 'account_type', 'account_provider', 'account_name', 'account_number'];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'status' => PayoutStatus::class,
            'account_number' => 'encrypted',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** "GCash •••• 6543" */
    public function accountLabel(): string
    {
        return $this->account_provider.' •••• '.substr($this->account_number, -4);
    }

    /** The full number, spaced for reading out ("0918 987 6543"). */
    public function fullNumber(): string
    {
        return $this->account_type === PayoutAccount::GCASH
            ? Address::formatPhone($this->account_number)
            : trim(chunk_split($this->account_number, 4, ' '));
    }
}
