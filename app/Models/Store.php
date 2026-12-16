<?php

namespace App\Models;

use App\Enums\StoreStatus;
use App\Models\Concerns\HasImageVariants;
use App\Support\CodLimit;
use App\Support\Media;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A seller's store. Status, stall number, review fields and the owner are never
 * mass-assigned: they change only through explicit code.
 */
#[Fillable([
    'name', 'slug', 'tagline', 'description', 'logo_path', 'banner_path',
    'contact_email', 'contact_phone',
    'address_street', 'address_barangay', 'address_city', 'address_province',
    'address_region', 'address_postal_code',
])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    use HasImageVariants;

    protected $attributes = [
        'accepts_cod' => true,
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'suspended_at' => 'datetime',
            'accepts_cod' => 'boolean',
            'shipping_fee_cents' => 'integer',
            'commission_bps' => 'integer',
            'stall_number' => 'integer',
            'logo_variants' => 'array',
            'banner_variants' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<Store> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', StoreStatus::Approved);
    }

    /** "La Trinidad, Benguet": the only part of the address shown publicly. */
    public function town(): string
    {
        return $this->address_city.', '.$this->address_province;
    }

    public static function imageColumns(): array
    {
        return ['logo_path' => 'logo_variants', 'banner_path' => 'banner_variants'];
    }

    /** The logo, or its smallest copy at least $width wide. */
    public function logoUrl(?int $width = null): ?string
    {
        return Media::url($this->logo_path, $this->logo_variants, $width);
    }

    public function bannerUrl(?int $width = null): ?string
    {
        return Media::url($this->banner_path, $this->banner_variants, $width);
    }

    public function bannerSrcset(): ?string
    {
        return Media::srcset($this->banner_path, $this->banner_variants);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Whether shoppers can pay for this stall's items by Cash on Delivery: the
     * stall takes it, and it owes Gooditems less than the limit. The one rule
     * the basket, checkout, order placing and the public pages all use.
     */
    public function takesCashOnDelivery(): bool
    {
        return $this->accepts_cod && ! CodLimit::blocks($this);
    }

    /** Money the store paid Gooditems for what it owed. @return HasMany<Settlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /** @return HasMany<Payout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /** @return HasOne<PayoutAccount, $this> where payouts go */
    public function payoutAccount(): HasOne
    {
        return $this->hasOne(PayoutAccount::class);
    }

    /**
     * The stall's orders. Online orders waiting for payment aren't the
     * stall's to pack yet, so they're left out until paid.
     *
     * @return HasMany<SubOrder, $this>
     */
    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class)->whereHas('order', fn ($q) => $q->releasedToStalls());
    }

    /**
     * The store's rating: every visible review across its products, so a
     * product with 40 reviews counts more than one with 1. Null with none.
     */
    public function ratingSummary(): ?array
    {
        $totals = $this->products()->selectRaw('COALESCE(SUM(rating_count), 0) as c, COALESCE(SUM(rating_sum), 0) as s')->toBase()->first();
        $count = (int) $totals->c;

        return $count > 0 ? ['average' => round(((int) $totals->s) / $count, 1), 'count' => $count] : null;
    }
}
