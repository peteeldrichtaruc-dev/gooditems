<?php

namespace App\Models;

use App\Enums\ProblemOutcome;
use App\Enums\ProblemReason;
use App\Enums\ProblemResolution;
use App\Enums\ProblemStatus;
use Database\Factories\ProblemReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A shopper's problem with a delivered parcel. The stall replies within
 * REPLY_DAYS; Gooditems decides when it's escalated. One active report per
 * parcel at a time (ProblemReportPolicy::create).
 */
class ProblemReport extends Model
{
    /** @use HasFactory<ProblemReportFactory> */
    use HasFactory;

    /** Days after delivery to report a problem. */
    public const REPORT_DAYS = 7;

    /** Days the stall has to reply. */
    public const REPLY_DAYS = 3;

    /** Days the stall has to mark a returned item received, once it asked for it. */
    public const RETURN_DAYS = 14;

    /** Days before a Cash on Delivery refund counts as received. */
    public const CONFIRM_DAYS = 7;

    /** Days after the stall's reply to ask Gooditems to step in. */
    public const ESCALATE_DAYS = 7;

    public const MAX_PHOTOS = 3;

    protected $fillable = ['reason', 'note', 'wanted'];

    protected function casts(): array
    {
        return [
            'reason' => ProblemReason::class,
            'wanted' => ProblemOutcome::class,
            'status' => ProblemStatus::class,
            'resolution' => ProblemResolution::class,
            'reply_due_at' => 'datetime',
            'refund_account_number' => 'encrypted',
            'responded_at' => 'datetime',
            'return_requested_at' => 'datetime',
            'return_received_at' => 'datetime',
            'return_restocked' => 'boolean',
            'replacement_shipped_at' => 'datetime',
            'escalated_at' => 'datetime',
            'decided_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** The last moment a delivered parcel can be reported. */
    public static function reportDeadline(SubOrder $subOrder): ?Carbon
    {
        return $subOrder->delivered_at?->copy()->addDays(self::REPORT_DAYS);
    }

    /** "GCash •••• 4567" or "BDO •••• 4321", for the shopper; null for online orders. */
    public function refundAccountLabel(): ?string
    {
        if ($this->refund_account_type === null) {
            return null;
        }

        $where = $this->refund_account_type === PayoutAccount::GCASH ? 'GCash' : $this->refund_bank_name;

        return $where.' •••• '.substr((string) $this->refund_account_number, -4);
    }

    /** "P-000123", for emails and support. */
    /**
     * The shopper can ask staff to look again: the stall declined, refunded
     * only part, or replaced it, within the days allowed, and staff haven't
     * decided yet.
     */
    public function canBeEscalated(): bool
    {
        return $this->status === ProblemStatus::Resolved
            && $this->decided_at === null
            && in_array($this->resolution, [ProblemResolution::Declined, ProblemResolution::PartiallyRefunded, ProblemResolution::Replaced], true)
            && $this->resolved_at?->gt(now()->subDays(self::ESCALATE_DAYS));
    }

    /** Until when the shopper can ask staff to look again. */
    public function escalateUntil(): ?Carbon
    {
        return $this->resolved_at?->addDays(self::ESCALATE_DAYS);
    }

    /** Staff decided on a replacement the stall hasn't sent yet. */
    public function replacementOwed(): bool
    {
        return $this->status === ProblemStatus::Resolved
            && $this->resolution === ProblemResolution::Replaced
            && $this->decided_at !== null
            && $this->replacement_courier === null;
    }

    public function reference(): string
    {
        return 'P-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', ProblemStatus::activeValues());
    }

    /** @return BelongsTo<SubOrder, $this> */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return HasMany<ProblemReportItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ProblemReportItem::class);
    }

    /** @return HasMany<ProblemReportPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ProblemReportPhoto::class)->orderBy('position');
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
