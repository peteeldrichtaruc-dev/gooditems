<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payout> */
class PayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => Store::factory()->approved(),
            'amount_cents' => 100000,
            'account_type' => 'gcash',
            'account_provider' => 'GCash',
            'account_name' => fake()->name(),
            'account_number' => '0917'.fake()->numerify('#######'),
        ];
    }

    public function paid(string $reference = 'GC-123456'): static
    {
        return $this->afterCreating(fn (Payout $payout) => $payout->forceFill([
            'status' => PayoutStatus::Paid, 'reference' => $reference, 'decided_at' => now(),
        ])->save());
    }

    public function declined(string $reason = 'The account name doesn’t match the store owner.'): static
    {
        return $this->afterCreating(fn (Payout $payout) => $payout->forceFill([
            'status' => PayoutStatus::Declined, 'decline_reason' => $reason, 'decided_at' => now(),
        ])->save());
    }
}
