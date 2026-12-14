<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PhRegion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'number', 'payment_method', 'items_cents', 'shipping_cents', 'total_cents',
        'recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'region', 'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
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
