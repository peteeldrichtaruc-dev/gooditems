<?php

namespace App\Models;

use App\Enums\PhRegion;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A saved delivery address. Orders copy it at checkout, so editing never changes a past order. */
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    protected $fillable = [
        'label', 'recipient_name', 'phone', 'street', 'barangay',
        'city', 'province', 'region', 'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'region' => PhRegion::class,
            'is_default' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "0917 123 4567" */
    public function formattedPhone(): string
    {
        return self::formatPhone($this->phone);
    }

    public static function formatPhone(string $phone): string
    {
        return preg_replace('/^(\d{4})(\d{3})(\d{4})$/', '$1 $2 $3', $phone) ?? $phone;
    }

    /** The address as lines, for cards, emails and order copies. @return list<string> */
    public function lines(): array
    {
        return [
            $this->street,
            "{$this->barangay}, {$this->city}",
            "{$this->province} {$this->postal_code}",
        ];
    }

    /** @return array<string, mixed> what the account and checkout pages show */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->formattedPhone(),
            'lines' => $this->lines(),
            'region' => $this->region->label(),
            'is_default' => $this->is_default,
        ];
    }

    /** @return array<string, mixed> the form's fields */
    public function toForm(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label ?? '',
            'recipient_name' => $this->recipient_name,
            'phone' => $this->formattedPhone(),
            'street' => $this->street,
            'barangay' => $this->barangay,
            'city' => $this->city,
            'province' => $this->province,
            'region' => $this->region->value,
            'postal_code' => $this->postal_code,
            'is_default' => $this->is_default,
        ];
    }

    /** Make this the user's only default address. */
    public function makeDefault(): void
    {
        $this->user->addresses()->whereKeyNot($this->id)->update(['is_default' => false]);
        $this->forceFill(['is_default' => true])->save();
    }
}
