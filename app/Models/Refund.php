<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A PayMongo refund: one per cancelled parcel, or the whole payment if it came too late. */
class Refund extends Model
{
    public const PARCEL_CANCELLED = 'parcel_cancelled';

    public const LATE_PAYMENT = 'late_payment';

    protected $fillable = ['sub_order_id', 'amount_cents', 'reason', 'provider_refund_id', 'status'];

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<SubOrder, $this> */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }
}
