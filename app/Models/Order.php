<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'number', 'payment_method', 'payment_status', 'payment_expires_at', 'items_cents', 'shipping_cents', 'total_cents',
        'recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'region', 'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_expires_at' => 'datetime',
            'region' => PhRegion::class,
        ];
    }

    /** @return BelongsTo<User, $this> null once the shopper deleted their account */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SubOrder, $this> */
    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class)->orderBy('id');
    }

    /** @return HasOne<Payment, $this> online orders only */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** An online order still waiting for its payment. */
    public function awaitingPayment(): bool
    {
        return $this->payment_method === PaymentMethod::Online && $this->payment_status === PaymentStatus::Unpaid;
    }

    /**
     * Orders the stalls get to see: Cash on Delivery, or online orders once
     * paid. An online order waiting for payment (or never paid) stays hidden.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeReleasedToStalls(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('payment_method', PaymentMethod::CashOnDelivery)
            ->orWhereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded]));
    }

    /** Paid online (nothing for a courier to collect). */
    public function paidOnline(): bool
    {
        return $this->payment_method === PaymentMethod::Online
            && in_array($this->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);
    }

    public function isReleasedToStalls(): bool
    {
        return $this->payment_method === PaymentMethod::CashOnDelivery
            || in_array($this->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);
    }

    /** "Cash on Delivery", "Paid with GCash", "GCash, Maya or card · Not paid yet". */
    public function paymentLabel(): string
    {
        if ($this->payment_method === PaymentMethod::CashOnDelivery) {
            return $this->payment_method->label();
        }

        $with = $this->payment?->paidWith();

        return match ($this->payment_status) {
            PaymentStatus::Paid => $with ? "Paid {$with}" : 'Paid online',
            PaymentStatus::Refunded => $with ? 'Refunded to '.$this->payment->refundTo() : 'Refunded',
            PaymentStatus::Failed => 'Online payment, not paid',
            PaymentStatus::Unpaid => 'Online payment, not paid yet',
        };
    }

    /** "GI-261214-7K3Q": the Manila date and four characters that are hard to misread. */
    public static function newNumber(): string
    {
        do {
            $code = collect(range(1, 4))
                ->map(fn () => Str::of('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')->charAt(random_int(0, 31)))
                ->implode('');
            $number = 'GI-'.now('Asia/Manila')->format('ymd').'-'.$code;
        } while (self::where('number', $number)->exists());

        return $number;
    }

    /** The delivery copy, for the order page and emails. @return array<string, mixed> */
    public function delivery(): array
    {
        return [
            'recipient_name' => $this->recipient_name,
            'phone' => Address::formatPhone($this->phone),
            'lines' => [
                $this->street,
                "{$this->barangay}, {$this->city}",
                "{$this->province} {$this->postal_code}",
            ],
            'region' => $this->region->label(),
        ];
    }

    /** "14 Dec 2026, 3:05 PM", Manila time. */
    public function placedAt(): string
    {
        return $this->created_at->timezone('Asia/Manila')->format('j M Y, g:i A');
    }
}
