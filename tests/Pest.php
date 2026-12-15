<?php

use App\Enums\PaymentMethod;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    // Pages render without the built Vite manifest, so tests never depend on a front-end build.
    ->beforeEach(function () {
        $this->withoutVite();
        // No test reaches a real service (PayMongo, Turnstile): fake each call.
        Http::preventStrayRequests();
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
| Shared helpers
*/

/** One line bought by $buyer from $product's store, its parcel in $status. */
function boughtItem(User $buyer, ?Product $product = null, SubOrderStatus $status = SubOrderStatus::Delivered): OrderItem
{
    $product ??= Product::factory()
        ->for(Store::factory()->approved()->withShippingFee(10000))
        ->published()->create(['price_cents' => 50000]);

    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(), 'user_id' => $buyer->id,
        'payment_method' => PaymentMethod::CashOnDelivery,
        'items_cents' => 50000, 'shipping_cents' => 10000, 'total_cents' => 60000,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
    ])->save();

    $parcel = new SubOrder;
    $parcel->forceFill([
        'order_id' => $order->id, 'store_id' => $product->store_id, 'number' => $order->number.'-1',
        'status' => $status, 'items_cents' => 50000, 'shipping_cents' => 10000, 'total_cents' => 60000,
        'delivered_at' => $status === SubOrderStatus::Delivered ? now() : null,
    ])->save();

    return $parcel->items()->create([
        'product_id' => $product->id, 'product_name' => $product->name, 'sku' => 'SKU-1',
        'unit_price_cents' => 50000, 'quantity' => 1, 'line_cents' => 50000,
    ]);
}

/** A review of $product with $stars, by a new shopper named $name. */
function reviewOf(Product $product, int $stars, array $attributes = [], string $name = 'Ana Reyes'): Review
{
    $item = boughtItem(User::factory()->create(['name' => $name]), $product);
    $review = new Review(['rating' => $stars, 'body' => $attributes['body'] ?? 'Good.']);
    $review->forceFill(['product_id' => $product->id, 'order_item_id' => $item->id, 'user_id' => $item->subOrder->order->user_id, ...$attributes])->save();
    $product->refreshRating();

    return $review;
}

function ratedProduct(?Store $store = null): Product
{
    $store ??= Store::factory()->approved()->withShippingFee(10000)->create();

    return Product::factory()->for($store)->published()->create();
}
