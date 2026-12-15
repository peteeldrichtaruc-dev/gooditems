<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 *
 * Needs product_id, order_item_id and user_id from the caller: a review only
 * exists for something bought.
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rating' => fake()->numberBetween(3, 5),
            'body' => fake()->optional(0.8)->sentence(14),
        ];
    }
}
