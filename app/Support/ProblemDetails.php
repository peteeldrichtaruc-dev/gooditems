<?php

namespace App\Support;

use App\Enums\ProblemStatus;
use App\Models\PayoutAccount;
use App\Models\ProblemReport;
use App\Models\ProblemReportItem;
use App\Models\ProblemReportPhoto;
use App\Models\Refund;

/**
 * One problem report as a page sees it. The shopper sees their refund account
 * masked; the stall (who sends Cash on Delivery refunds) and staff see it whole.
 */
class ProblemDetails
{
    public const SHOPPER = 'shopper';

    public const STALL = 'stall';

    public const STAFF = 'staff';

    private const RESPONSES = [
        'refund' => 'Full refund',
        'partial_refund' => 'Partial refund',
        'replacement' => 'Replacement',
        'return' => 'Asked for the item back',
        'decline' => 'Declined',
    ];

    private const ESCALATIONS = [
        'stall_no_reply' => 'The stall didn’t reply in time',
        'return_overdue' => 'The return wasn’t confirmed in time',
        'shopper' => 'The shopper asked us to look at it',
        'refund_not_received' => 'The shopper says the refund never arrived',
    ];

    /** @return array<string, mixed> */
    public static function for(ProblemReport $report, string $audience): array
    {
        $report->loadMissing('subOrder.store', 'subOrder.order.payment', 'items.orderItem.product.primaryImage',
            'items.orderItem.product.category.parent', 'photos', 'refunds');
        $parcel = $report->subOrder;
        $tz = 'Asia/Manila';
        $when = fn ($at, string $format = 'F j, g:i A') => $at?->timezone($tz)->format($format);

        return [
            'id' => $report->id,
            'reference' => $report->reference(),
            'status' => $report->status->value,
            'status_label' => $report->status->label(),
            'resolution' => $report->resolution?->value,
            'resolution_label' => $report->resolution?->label(),
            'reason' => $report->reason->label(),
            'reason_value' => $report->reason->value,
            'wanted' => $report->wanted->label(),
            'note' => $report->note,
            'created_at' => $when($report->created_at),
            'reply_due_at' => $when($report->reply_due_at),
            'reply_due_iso' => $report->reply_due_at->toIso8601String(),
            'overdue' => $report->status === ProblemStatus::Open && $report->reply_due_at->isPast(),
            'parcel' => [
                'number' => $parcel->number,
                'order_number' => $parcel->order->number,
                'store_name' => $parcel->store->name,
                'store_slug' => $parcel->store->slug,
                'paid_online' => $parcel->order->paidOnline(),
                'items_cents' => $parcel->items_cents,
                'shipping_cents' => $parcel->shipping_cents,
                'total_cents' => $parcel->total_cents,
                'delivered_at' => $when($parcel->delivered_at, 'F j'),
                'recipient_name' => $audience === self::SHOPPER ? null : $parcel->order->recipient_name,
                'phone' => $audience === self::SHOPPER ? null : $parcel->order->phone,
            ],
            'items' => $report->items->map(fn (ProblemReportItem $i) => [
                'id' => $i->id,
                'name' => $i->orderItem->product_name,
                'sku' => $i->orderItem->sku,
                'quantity' => $i->quantity,
                'bought' => $i->orderItem->quantity,
                'unit_price_cents' => $i->orderItem->unit_price_cents,
                'image_url' => $i->orderItem->product?->primaryImage?->url(400),
                'category_icon' => ($i->orderItem->product?->category?->icon ?? $i->orderItem->product?->category?->parent?->icon)?->value,
            ])->values(),
            'photos' => $report->photos->map(fn (ProblemReportPhoto $p) => [
                'id' => $p->id,
                'thumb_url' => $p->url(400),
                'url' => $p->url(1600),
            ])->values(),
            'refund_to' => $audience === self::SHOPPER ? $report->refundAccountLabel() : null,
            'refund_account' => $audience !== self::SHOPPER && $report->refund_account_type ? [
                'type' => $report->refund_account_type,
                'label' => $report->refund_account_type === PayoutAccount::GCASH ? 'GCash' : $report->refund_bank_name,
                'name' => $report->refund_account_name,
                'number' => $report->refund_account_number,
            ] : null,
            'stall' => $report->stall_response ? [
                'response' => $report->stall_response,
                'response_label' => self::RESPONSES[$report->stall_response] ?? $report->stall_response,
                'note' => $report->stall_note,
                'responded_at' => $when($report->responded_at),
                'return_requested_at' => $when($report->return_requested_at),
                'return_received_at' => $when($report->return_received_at),
                'return_restocked' => $report->return_restocked,
                'replacement' => $report->replacement_courier ? [
                    'courier' => $report->replacement_courier,
                    'tracking' => $report->replacement_tracking,
                    'shipped_at' => $when($report->replacement_shipped_at),
                ] : null,
            ] : null,
            'escalation' => $report->escalated_at ? [
                'at' => $when($report->escalated_at),
                'reason' => self::ESCALATIONS[$report->escalation_reason] ?? 'Escalated',
                'note' => $report->escalation_note,
            ] : null,
            'decision' => $report->decided_at ? ['note' => $report->decision_note, 'at' => $when($report->decided_at)] : null,
            'refunds' => $report->refunds->sortBy('id')->map(fn (Refund $r) => [
                'id' => $r->id,
                'amount_cents' => $r->amount_cents,
                'shipping_cents' => $r->shipping_cents,
                'method' => $r->method,
                'method_label' => match ($r->method) {
                    Refund::METHOD_PAYMONGO => 'Back to '.($parcel->order->payment?->refundTo() ?? 'the account paid with'),
                    Refund::METHOD_GCASH => 'Sent by GCash',
                    default => 'Sent by bank transfer',
                },
                'reference' => $r->reference,
                'status' => $r->status,
                'status_label' => match (true) {
                    $r->status === 'failed' => 'Didn’t go through',
                    $r->method === Refund::METHOD_PAYMONGO && $r->status === 'succeeded' => 'Refunded',
                    $r->method === Refund::METHOD_PAYMONGO => 'On its way',
                    $r->disputed_at !== null => 'Shopper says it didn’t arrive',
                    $r->confirmed_at !== null => 'Received',
                    default => 'Sent, waiting for the shopper to confirm',
                },
                'created_at' => $when($r->created_at),
            ])->values(),
            'refundable' => Refundable::for($parcel),
        ];
    }
}
