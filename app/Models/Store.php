<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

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

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'suspended_at' => 'datetime',
            'shipping_fee_cents' => 'integer',
            'commission_bps' => 'integer',
            'stall_number' => 'integer',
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

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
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
