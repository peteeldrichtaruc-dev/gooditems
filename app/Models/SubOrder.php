<?php

namespace App\Models;

use App\Enums\SubOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubOrder extends Model
{
    protected $fillable = ['number', 'store_id', 'status', 'items_cents', 'shipping_cents', 'total_cents', 'commission_bps', 'commission_cents', 'net_cents'];

    protected function casts(): array
    {
        return [
            'status' => SubOrderStatus::class,
            'processing_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * What has happened to the parcel so far, oldest first, as ISO times:
     * placed, then each step it reached. Needs the order loaded.
     *
     * @return list<array{step: string, label: string, at: string}>
     */
    public function timeline(): array
    {
        $steps = [['step' => 'placed', 'label' => 'Order placed', 'at' => $this->order->created_at]];

        foreach ([
            'processing' => ['Packing started', $this->processing_at],
            'shipped' => ['Shipped', $this->shipped_at],
            'delivered' => ['Delivered', $this->delivered_at],
            'cancelled' => ['Cancelled', $this->cancelled_at],
        ] as $step => [$label, $at]) {
            if ($at !== null) {
                $steps[] = ['step' => $step, 'label' => $label, 'at' => $at];
            }
        }

        return array_map(fn (array $entry) => [...$entry, 'at' => $entry['at']->toIso8601String()], $steps);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return HasMany<ProblemReport, $this> */
    public function problemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class)->latest('id');
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }
}
