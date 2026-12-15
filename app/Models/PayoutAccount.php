<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where a stall's payouts go: a bank account or a GCash number. The number
 * is stored encrypted and shown masked everywhere but the admin payout page.
 */
class PayoutAccount extends Model
{
    public const BANK = 'bank';

    public const GCASH = 'gcash';

    protected $fillable = ['type', 'bank_name', 'account_name', 'account_number'];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return ['account_number' => 'encrypted'];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** "•••• 4321" */
    public function maskedNumber(): string
    {
        return '•••• '.substr($this->account_number, -4);
    }

    /** "BDO •••• 4321" or "GCash •••• 4567" */
    public function label(): string
    {
        return ($this->type === self::GCASH ? 'GCash' : $this->bank_name).' '.$this->maskedNumber();
    }

    /** The full details, for the admin paying it out. @return array<string, string|null> */
    public function details(): array
    {
        return [
            'type' => $this->type,
            'provider' => $this->type === self::GCASH ? 'GCash' : $this->bank_name,
            'account_name' => $this->account_name,
            'account_number' => $this->type === self::GCASH ? Address::formatPhone($this->account_number) : $this->account_number,
        ];
    }
}
