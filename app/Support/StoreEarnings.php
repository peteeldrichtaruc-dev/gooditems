<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\SubOrderStatus;
use App\Models\Refund;
use App\Models\Store;
use App\Models\SubOrder;
use Illuminate\Database\Eloquent\Builder;

/**
 * A stall's money with Gooditems.
 *
 * - Paid online: Gooditems holds the money and owes the stall its share
 *   (net_cents). It becomes available once the parcel is delivered;
 *   until then it's pending.
 * - Cash on Delivery: the stall keeps the cash and owes Gooditems the
 *   commission, taken from its online earnings once delivered.
 *
 * Cancelled parcels count for nothing. Payouts requested or paid come off
 * the balance; declined ones don't. The balance can go below zero: then the
 * stall owes Gooditems that much.
 */
class StoreEarnings
{
    /** The parcels that count: the stall's own, released to it, not cancelled. @return Builder<SubOrder> */
    public static function parcels(Store $store): Builder
    {
        return SubOrder::query()
            ->where('sub_orders.store_id', $store->id)
            ->where('sub_orders.status', '!=', SubOrderStatus::Cancelled->value)
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->where(fn (Builder $q) => $q
                ->where('orders.payment_method', PaymentMethod::CashOnDelivery->value)
                ->orWhereIn('orders.payment_status', [PaymentStatus::Paid->value, PaymentStatus::Refunded->value]));
    }

    /**
     * Refunds made on delivered parcels after a problem report, failed ones left out.
     * They come off what the stall earned; the commission on them comes back.
     *
     * @return Builder<Refund>
     */
    public static function refunds(Store $store): Builder
    {
        return Refund::query()
            ->where('refunds.reason', Refund::PROBLEM_REPORTED)
            ->where('refunds.status', '!=', 'failed')
            ->join('sub_orders', 'sub_orders.id', '=', 'refunds.sub_order_id')
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->where('sub_orders.store_id', $store->id);
    }

    /**
     * @return array{available_cents: int, pending_cents: int, cod_owed_cents: int, cod_pending_cents: int,
     *     sales_cents: int, commission_cents: int, refunded_cents: int, commission_returned_cents: int,
     *     requested_cents: int, paid_out_cents: int, settled_cents: int, balance_cents: int}
     */
    public static function summary(Store $store): array
    {
        $online = PaymentMethod::Online->value;
        $cod = PaymentMethod::CashOnDelivery->value;
        $delivered = SubOrderStatus::Delivered->value;

        $row = self::parcels($store)->toBase()->selectRaw(
            'coalesce(sum(case when orders.payment_method = ? and sub_orders.status = ? then sub_orders.net_cents else 0 end), 0) as available,
             coalesce(sum(case when orders.payment_method = ? and sub_orders.status != ? then sub_orders.net_cents else 0 end), 0) as pending,
             coalesce(sum(case when orders.payment_method = ? and sub_orders.status = ? then sub_orders.commission_cents else 0 end), 0) as cod_owed,
             coalesce(sum(case when orders.payment_method = ? and sub_orders.status != ? then sub_orders.commission_cents else 0 end), 0) as cod_pending,
             coalesce(sum(case when sub_orders.status = ? then sub_orders.total_cents else 0 end), 0) as sales,
             coalesce(sum(case when sub_orders.status = ? then sub_orders.commission_cents else 0 end), 0) as commission',
            [$online, $delivered, $online, $delivered, $cod, $delivered, $cod, $delivered, $delivered, $delivered],
        )->first();

        // Refunds Gooditems sent (online, or decided by staff) take the stall's share
        // off what's available. Cash on Delivery refunds the stall sent itself: only
        // the commission on them comes back, as less owed.
        $refunds = self::refunds($store)->toBase()->selectRaw(
            'coalesce(sum(refunds.amount_cents), 0) as refunded,
             coalesce(sum(refunds.commission_returned_cents), 0) as returned,
             coalesce(sum(case when refunds.from_platform then refunds.amount_cents - refunds.commission_returned_cents else 0 end), 0) as online_net,
             coalesce(sum(case when refunds.from_platform then 0 else refunds.commission_returned_cents end), 0) as cod_returned',
        )->first();

        $available = (int) $row->available - (int) $refunds->online_net;
        $codOwed = (int) $row->cod_owed - (int) $refunds->cod_returned;
        $payouts = $store->payouts()->toBase()
            ->selectRaw('coalesce(sum(case when status = ? then amount_cents else 0 end), 0) as requested, coalesce(sum(case when status = ? then amount_cents else 0 end), 0) as paid',
                [PayoutStatus::Requested->value, PayoutStatus::Paid->value])
            ->first();
        $requested = (int) $payouts->requested;
        // Money the stall paid us for what it owed: a payout in reverse.
        $settled = (int) $store->settlements()->counted()->sum('amount_cents');
        $paidOut = (int) $payouts->paid;

        return [
            'available_cents' => $available,
            'pending_cents' => (int) $row->pending,
            'cod_owed_cents' => $codOwed,
            'cod_pending_cents' => (int) $row->cod_pending,
            'sales_cents' => (int) $row->sales,
            'commission_cents' => (int) $row->commission - (int) $refunds->returned,
            'refunded_cents' => (int) $refunds->refunded,
            'commission_returned_cents' => (int) $refunds->returned,
            'requested_cents' => $requested,
            'paid_out_cents' => $paidOut,
            'settled_cents' => $settled,
            'balance_cents' => $available - $codOwed - $requested - $paidOut + $settled,
        ];
    }
}
