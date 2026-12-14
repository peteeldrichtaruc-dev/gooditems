<?php

namespace Database\Factories;

use App\Enums\PhRegion;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => '0917'.fake()->numerify('#######'),
            'street' => fake()->buildingNumber().' Mabini Street',
            'barangay' => 'San Roque',
            'city' => 'Marikina City',
            'province' => 'Metro Manila',
            'region' => PhRegion::Ncr,
            'postal_code' => '1800',
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
