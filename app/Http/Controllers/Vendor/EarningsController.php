<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\PaymentMethod;
use App\Enums\PayoutStatus;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\Refund;
use App\Models\Settlement;
use App\Models\SubOrder;
use App\Support\CodLimit;
use App\Support\Commission;
use App\Support\SettlementDetails;
use App\Support\StoreEarnings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** The stall's earnings: what's available, pending and owed, parcel by parcel. */
class EarningsController extends Controller
{
    public const TABS = ['all', 'available', 'pending', 'cod'];

    public function index(Request $request): Response
    {
        $store = $request->user()->store;
        $tab = in_array($request->query('show'), self::TABS, true) ? $request->query('show') : 'all';
        $delivered = SubOrderStatus::Delivered->value;

        $parcels = StoreEarnings::parcels($store)
            ->select('sub_orders.*', 'orders.payment_method as order_payment_method', 'orders.created_at as placed_at')
            ->when($tab === 'available', fn ($q) => $q->where('orders.payment_method', PaymentMethod::Online->value)->where('sub_orders.status', $delivered))
            ->when($tab === 'pending', fn ($q) => $q->where('orders.payment_method', PaymentMethod::Online->value)->where('sub_orders.status', '!=', $delivered))
            ->when($tab === 'cod', fn ($q) => $q->where('orders.payment_method', PaymentMethod::CashOnDelivery->value))
            ->orderByDesc('orders.created_at')->orderByDesc('sub_orders.id')
            ->paginate(20)->withQueryString();

        $account = $store->payoutAccount;
        $summary = StoreEarnings::summary($store);
        $open = $store->payouts()->where('status', PayoutStatus::Requested)->exists();

        return Inertia::render('Vendor/Earnings', [
            'summary' => $summary,
            'payout' => [
                'minimum_cents' => Payout::MINIMUM_CENTS,
                // Why a request can't be made right now, or null if it can.
                'blocked' => match (true) {
                    $account === null => 'no_account',
                    $open => 'open',
                    $summary['balance_cents'] < Payout::MINIMUM_CENTS => 'below_minimum',
                    default => null,
                },
                'history' => $store->payouts()->latest('id')->limit(10)->get()->map(fn (Payout $payout) => [
                    'id' => $payout->id,
                    'amount_cents' => $payout->amount_cents,
                    'status' => $payout->status->value,
                    'status_label' => $payout->status->label(),
                    'account' => $payout->accountLabel(),
                    'reference' => $payout->reference,
                    'decline_reason' => $payout->decline_reason,
                    'requested_at' => $payout->created_at->toIso8601String(),
                    'decided_at' => $payout->decided_at?->toIso8601String(),
                ]),
            ],
            // What the stall has paid us for what it owed (voided ones shown, marked).
            'settlements' => $store->settlements()->latest('received_on')->latest('id')->limit(10)->get()
                ->map(fn (Settlement $s) => $s->row()),
            // How close the store is to losing Cash on Delivery.
            'codLimit' => ['limit_cents' => CodLimit::cents(), 'blocked' => CodLimit::blocks($store)],
            // Where to send what's owed, and who to tell.
            'settle' => [
                ...SettlementDetails::forSellers(),
                'email' => config('gooditems.contact.sellers_email'),
            ],
            // Each refund after a problem report, as its own line.
            'refunds' => StoreEarnings::refunds($store)
                ->select('refunds.*', 'sub_orders.number as parcel_number', 'orders.payment_method as order_payment_method')
                ->orderByDesc('refunds.id')->limit(20)->get()
                ->map(fn (Refund $refund) => [
                    'id' => $refund->id,
                    'parcel' => $refund->parcel_number,
                    'problem_id' => $refund->problem_report_id,
                    'online' => $refund->order_payment_method === PaymentMethod::Online->value,
                    'amount_cents' => $refund->amount_cents,
                    'commission_returned_cents' => $refund->commission_returned_cents,
                    'created_at' => $refund->created_at->toIso8601String(),
                ]),
            'rate' => Commission::percent(Commission::bpsFor($store)),
            'tab' => $tab,
            'account' => $account ? ['label' => $account->label(), 'account_name' => $account->account_name] : null,
            'parcels' => [
                ...$parcels->toArray(),
                'data' => $parcels->getCollection()->map(function (SubOrder $parcel) {
                    $online = $parcel->order_payment_method === PaymentMethod::Online->value;
                    $done = $parcel->status === SubOrderStatus::Delivered;

                    return [
                        'number' => $parcel->number,
                        'placed_at' => Carbon::parse($parcel->placed_at)->toIso8601String(),
                        'online' => $online,
                        'total_cents' => $parcel->total_cents,
                        'commission_cents' => $parcel->commission_cents,
                        'net_cents' => $parcel->net_cents,
                        'state' => match (true) {
                            $online && $done => 'available',
                            $online => 'pending',
                            $done => 'cod_owed',
                            default => 'cod_pending',
                        },
                    ];
                })->all(),
            ],
        ]);
    }
}
