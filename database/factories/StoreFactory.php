<?php

namespace Database\Factories;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    private static int $lastStall = 0;

    public function definition(): array
    {
        $name = Str::limit(fake()->unique()->company(), 50, '');

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'tagline' => 'Small-batch goods made by hand',
            'description' => 'We make everything ourselves in a small workshop and ship within the Philippines.',
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => '0917'.fake()->numerify('#######'),
            'address_street' => fake()->buildingNumber().' Rizal Street',
            'address_barangay' => 'Poblacion',
            'address_city' => 'Marikina City',
            'address_province' => 'Metro Manila',
            'address_region' => 'NCR',
            'address_postal_code' => '1800',
            'status' => StoreStatus::Pending,
            'submitted_at' => now(),
        ];
    }

    public function rejected(string $reason = 'We couldn’t tell what you sell. Add a description of your products and where you make them.'): static
    {
        return $this->state(fn () => [
            'status' => StoreStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => StoreStatus::Approved,
            'reviewed_at' => now(),
            // Counted here, not from the database, so ->count(n) gets distinct numbers.
            'stall_number' => self::$lastStall = max(self::$lastStall, (int) Store::max('stall_number')) + 1,
        ]);
    }

    /** A flat shipping fee per order, needed to publish products and take orders. */
    public function withShippingFee(int $cents = 15000): static
    {
        return $this->state(fn () => ['shipping_fee_cents' => $cents]);
    }

    public function suspended(): static
    {
        return $this->approved()->state(fn () => ['status' => StoreStatus::Suspended]);
    }
}
