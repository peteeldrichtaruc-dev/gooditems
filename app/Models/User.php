<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * New users are customers. `role` is deliberately not fillable: it only
     * changes through explicit code (seeders, admin tooling in chunk 10).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'user',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Two-factor sign-in is on once the user has confirmed a code. */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** Staff must sign in with a second factor: admins and moderators. */
    public function mustUseTwoFactor(): bool
    {
        return $this->role->isStaff();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'suspended_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }

    /** @return HasOne<Store, $this> */
    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    /** Their basket, once they've added something while signed in. @return HasOne<Cart, $this> */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /** @return HasMany<Order, $this> newest first */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    /** Saved delivery addresses, default first. @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->orderBy('id');
    }

    /** How shoppers see the author of a review: "Ana R." (first name, last initial). */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        // Titles and suffixes aren't names: "Dr. Ana Reyes Jr." is "Ana R.".
        $titles = ['mr', 'mrs', 'ms', 'miss', 'dr', 'prof', 'sir', 'madam'];
        $suffixes = ['jr', 'sr', 'ii', 'iii', 'iv', 'v', 'phd', 'md', 'dds', 'dvm'];
        $bare = fn (string $word) => strtolower(rtrim($word, '.,'));
        while (count($parts) > 1 && in_array($bare($parts[0]), $titles, true)) {
            array_shift($parts);
        }
        while (count($parts) > 1 && in_array($bare(end($parts)), $suffixes, true)) {
            array_pop($parts);
        }
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : '';

        return trim("{$first} {$last}");
    }

    /** Queued, like every other email (Laravel's default sends it during the request). */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }
}
