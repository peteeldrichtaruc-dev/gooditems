<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One online payment per order: the PayMongo checkout session and what came of it. */
class Payment extends Model
{
    protected $fillable = [
        'provider', 'checkout_session_id', 'checkout_url', 'provider_payment_id', 'method',
        'amount_cents', 'refunded_cents', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** "with GCash", "with Maya", "by card". */
    public function paidWith(): ?string
    {
        return match ($this->method) {
            null => null,
            'card' => 'by card',
            default => 'with '.$this->methodLabel(),
        };
    }

    /** Where a refund goes: "GCash", "Maya", "your card". */
    public function refundTo(): string
    {
        return match ($this->method) {
            null => 'the account you paid with',
            'card' => 'your card',
            default => (string) $this->methodLabel(),
        };
    }

    /** "GCash", "Maya", "Card" once paid. */
    public function methodLabel(): ?string
    {
        return match ($this->method) {
            null => null,
            'gcash' => 'GCash',
            'paymaya' => 'Maya',
            'card' => 'Card',
            default => ucfirst(str_replace('_', ' ', $this->method)),
        };
    }
}
