<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\SubOrderStatus;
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
     * @return array{available_cents: int, pending_cents: int, cod_owed_cents: int, cod_pending_cents: int,
     *     sales_cents: int, commission_cents: int, requested_cents: int, paid_out_cents: int, balance_cents: int}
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

        $available = (int) $row->available;
        $codOwed = (int) $row->cod_owed;
        $payouts = $store->payouts()->toBase()
            ->selectRaw('coalesce(sum(case when status = ? then amount_cents else 0 end), 0) as requested, coalesce(sum(case when status = ? then amount_cents else 0 end), 0) as paid',
                [PayoutStatus::Requested->value, PayoutStatus::Paid->value])
            ->first();
        $requested = (int) $payouts->requested;
        $paidOut = (int) $payouts->paid;

        return [
            'available_cents' => $available,
            'pending_cents' => (int) $row->pending,
            'cod_owed_cents' => $codOwed,
            'cod_pending_cents' => (int) $row->cod_pending,
            'sales_cents' => (int) $row->sales,
            'commission_cents' => (int) $row->commission,
            'requested_cents' => $requested,
            'paid_out_cents' => $paidOut,
            'balance_cents' => $available - $codOwed - $requested - $paidOut,
        ];
    }
}
