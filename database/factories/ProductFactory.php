<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::ucfirst(fake()->unique()->words(3, true));

        return [
            'store_id' => Store::factory()->approved(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->paragraph(),
            'price_cents' => fake()->numberBetween(50, 2000) * 100,
            'compare_at_cents' => null,
            'stock' => fake()->numberBetween(6, 40),
            'sku' => null,
            'status' => ProductStatus::Draft,
        ];
    }

    /** Published, with one photo (publishing needs one). */
    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ])->afterCreating(function (Product $product) {
            if (! $product->images()->exists()) {
                $product->images()->create(['path' => "products/{$product->id}/main.jpg", 'position' => 0]);
            }
        });
    }
}
