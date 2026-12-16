<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A PayMongo refund: one per cancelled parcel, or the whole payment if it came too late. */
class Refund extends Model
{
    public const PARCEL_CANCELLED = 'parcel_cancelled';

    public const LATE_PAYMENT = 'late_payment';

    public const PROBLEM_REPORTED = 'problem_reported';

    /** Paid back through PayMongo (online orders). */
    public const METHOD_PAYMONGO = 'paymongo';

    /** Sent by the stall itself (Cash on Delivery orders). */
    public const METHOD_GCASH = 'gcash';

    public const METHOD_BANK = 'bank';

    protected $fillable = [
        'sub_order_id', 'problem_report_id', 'amount_cents', 'items_cents', 'shipping_cents',
        'commission_returned_cents', 'reason', 'method',
        'from_platform', 'reference', 'provider_refund_id', 'status',
    ];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime', 'disputed_at' => 'datetime', 'from_platform' => 'boolean'];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<ProblemReport, $this> */
    /** Sent by GCash or bank, and the shopper hasn't confirmed or disputed it yet. */
    public function awaitsConfirmation(): bool
    {
        return $this->method !== self::METHOD_PAYMONGO && $this->status !== 'failed'
            && $this->confirmed_at === null && $this->disputed_at === null;
    }

    public function problemReport(): BelongsTo
    {
        return $this->belongsTo(ProblemReport::class);
    }

    /** @return BelongsTo<SubOrder, $this> */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }
}
