<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money a store paid Gooditems for commission it owed on Cash on Delivery
 * parcels. It raises the store's balance, like a payout in reverse.
 */
class Settlement extends Model
{
    public const GCASH = 'gcash';

    public const BANK = 'bank';

    public const METHODS = [self::GCASH => 'GCash', self::BANK => 'Bank transfer'];

    protected $fillable = ['amount_cents', 'method', 'reference', 'received_on', 'note'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Settlements that count toward the balance (not voided). @param Builder<self> $query */
    public function scopeCounted(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * The same shape everywhere it's listed (admin store page, payouts area, seller earnings).
     *
     * @return array<string, mixed>
     */
    public function row(bool $staff = false): array
    {
        return [
            'id' => $this->id,
            'amount_cents' => $this->amount_cents,
            'method' => $this->methodLabel(),
            'reference' => $this->reference,
            'received_on' => $this->received_on->toDateString(),
            'note' => $staff ? $this->note : null,
            'recorded_by' => $staff ? ($this->recorder?->name ?? 'A former staff member') : null,
            'voided' => $this->isVoided(),
            'void_reason' => $this->void_reason,
            'voided_at' => $this->voided_at?->toIso8601String(),
            'voided_by' => $staff && $this->isVoided() ? ($this->voider?->name ?? 'A former staff member') : null,
        ];
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }
}
