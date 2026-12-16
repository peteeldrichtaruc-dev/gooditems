<?php

namespace App\Support;

use App\Enums\ModerationAction;
use App\Enums\PayoutStatus;
use App\Enums\StoreStatus;
use App\Enums\SubOrderStatus;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The admin overview's figures for one period, each beside the period
 * before. A sale is the items on parcels released to stalls (Cash on
 * Delivery once placed, online once paid), cancelled parcels left out,
 * counted on the day the order was placed (Manila time).
 */
class AdminMetrics
{
    public const RANGES = ['7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', 'month' => 'This month'];

    public const TZ = 'Asia/Manila';

    public function __construct(
        public readonly string $range,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly CarbonImmutable $previousStart,
    ) {}

    public static function for(string $range, ?CarbonImmutable $now = null): self
    {
        $now = ($now ?? CarbonImmutable::now())->timezone(self::TZ);

        if ($range === 'month') {
            $start = $now->startOfMonth();
            $previousStart = $start->subMonthNoOverflow();
        } else {
            $days = (int) $range;
            $start = $now->startOfDay()->subDays($days - 1);
            $previousStart = $start->subDays($days);
        }

        return new self($range, $start, $now, $previousStart);
    }

    /** Released, not cancelled parcels whose order was placed in [from, to). */
    private function parcels(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return SubOrder::query()
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->where('sub_orders.status', '!=', SubOrderStatus::Cancelled)
            ->whereIn('orders.id', Order::query()->releasedToStalls()->select('id'))
            ->where('orders.created_at', '>=', $from->utc())
            ->where('orders.created_at', '<', $to->utc())
            ->toBase()
            // Refunds after problem reports come off the sale and the commission.
            ->select('orders.id as order_id', 'orders.created_at')
            ->selectRaw('sub_orders.items_cents - coalesce(r.items, 0) as items_cents, sub_orders.commission_cents - coalesce(r.commission, 0) as commission_cents')
            ->leftJoinSub(
                Refund::query()->where('reason', Refund::PROBLEM_REPORTED)->where('status', '!=', 'failed')
                    ->groupBy('sub_order_id')
                    ->selectRaw('sub_order_id, sum(items_cents) as items, sum(commission_returned_cents) as commission'),
                'r', 'r.sub_order_id', '=', 'sub_orders.id',
            )
            ->get();
    }

    /** Money figures: admins only. */
    public function sales(): array
    {
        $now = $this->parcels($this->start, $this->end->addSecond());
        $before = $this->parcels($this->previousStart, $this->start);

        $summary = fn (Collection $rows) => [
            'sales_cents' => (int) $rows->sum('items_cents'),
            'orders' => $rows->pluck('order_id')->unique()->count(),
            'commission_cents' => (int) $rows->sum('commission_cents'),
        ];
        $a = $summary($now);
        $b = $summary($before);
        $avg = fn (array $s) => $s['orders'] > 0 ? intdiv($s['sales_cents'], $s['orders']) : 0;

        return [
            'sales_cents' => [$a['sales_cents'], $b['sales_cents']],
            'orders' => [$a['orders'], $b['orders']],
            'average_cents' => [$avg($a), $avg($b)],
            'commission_cents' => [$a['commission_cents'], $b['commission_cents']],
            'chart' => $this->chart($now),
        ];
    }

    /** Sales per day (per week for 90 days), every bucket present. */
    private function chart(Collection $rows): array
    {
        $weekly = $this->range === '90d';
        $bucket = fn (CarbonImmutable $d) => $weekly ? $d->startOfWeek()->toDateString() : $d->toDateString();

        $sums = $rows->groupBy(fn ($r) => $bucket(CarbonImmutable::parse($r->created_at, 'UTC')->timezone(self::TZ)))
            ->map(fn (Collection $g) => ['sales_cents' => (int) $g->sum('items_cents'), 'orders' => $g->pluck('order_id')->unique()->count()]);

        $out = [];
        for ($d = $weekly ? $this->start->startOfWeek() : $this->start; $d <= $this->end; $d = $weekly ? $d->addWeek() : $d->addDay()) {
            $key = $d->toDateString();
            $out[] = [
                'date' => $key,
                'label' => $weekly ? 'Week of '.$d->format('j M') : $d->format('D j M'),
                'short' => $d->format('j M'),
                'sales_cents' => $sums[$key]['sales_cents'] ?? 0,
                'orders' => $sums[$key]['orders'] ?? 0,
            ];
        }

        return ['unit' => $weekly ? 'week' : 'day', 'bars' => $out];
    }

    public function newUsers(): array
    {
        return [
            User::query()->where('created_at', '>=', $this->start->utc())->count(),
            User::query()->where('created_at', '>=', $this->previousStart->utc())->where('created_at', '<', $this->start->utc())->count(),
        ];
    }

    public function pendingPayouts(): array
    {
        $open = Payout::query()->where('status', PayoutStatus::Requested);

        return ['count' => (clone $open)->count(), 'amount_cents' => (int) (clone $open)->sum('amount_cents')];
    }

    /** Moderation figures: every staff member. */
    public function moderation(): array
    {
        $period = fn ($query, string $column) => [
            (clone $query)->where($column, '>=', $this->start->utc())->count(),
            (clone $query)->where($column, '>=', $this->previousStart->utc())->where($column, '<', $this->start->utc())->count(),
        ];

        return [
            'pending_stores' => Store::query()->where('status', StoreStatus::Pending)->count(),
            'suspended_stores' => Store::query()->where('status', StoreStatus::Suspended)->count(),
            'low_reviews' => $period(Review::query()->visible()->where('rating', '<=', 2), 'created_at'),
            'hidden_reviews' => $period(ModerationLog::query()->where('action', ModerationAction::ReviewHidden), 'created_at'),
            'unpublished_products' => $period(ModerationLog::query()->where('action', ModerationAction::ProductUnpublished), 'created_at'),
        ];
    }
}
