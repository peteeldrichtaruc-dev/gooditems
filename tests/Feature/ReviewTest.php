<?php

use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 9, step 1: rating something you bought.
*/

function rate(OrderItem $item, array $data = []): array
{
    return ['rating' => 4, 'body' => 'Sturdy, and the glaze is even nicer in person.', ...$data];
}

describe('who can rate', function () {
    it('sends guests to sign in', function () {
        $item = boughtItem(User::factory()->create());

        $this->get("/account/reviews/new/{$item->id}")->assertRedirect('/login');
        $this->post("/account/reviews/new/{$item->id}", rate($item))->assertRedirect('/login');
        $this->get('/account/reviews')->assertRedirect('/login');
        expect(Review::count())->toBe(0);
    });

    it('lets every role rate what they bought from another store', function (Closure $makeUser) {
        $buyer = $makeUser();
        $item = boughtItem($buyer);

        $this->actingAs($buyer)->get("/account/reviews/new/{$item->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/Reviews/Create')
                ->where('item.name', $item->product_name)
                ->where('item.order_number', $item->subOrder->order->number)
                ->where('words.5', 'Excellent'));

        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item))
            ->assertRedirect("/account/orders/{$item->subOrder->order->number}")
            ->assertInertiaFlash('toast.message', "Thanks for rating {$item->product_name}.");

        $review = Review::sole();
        expect($review->rating)->toBe(4)
            ->and($review->user_id)->toBe($buyer->id)
            ->and($review->product_id)->toBe($item->product_id)
            ->and($review->order_item_id)->toBe($item->id);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'seller buying elsewhere' => [fn () => Store::factory()->approved()->create()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('refuses someone else’s item, for every role', function (Closure $makeUser) {
        $item = boughtItem(User::factory()->create());
        $other = $makeUser() ?? $item->product->store->user;

        $this->actingAs($other)->get("/account/reviews/new/{$item->id}")->assertForbidden();
        $this->actingAs($other)->post("/account/reviews/new/{$item->id}", rate($item))->assertForbidden();
        expect(Review::count())->toBe(0);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'the selling store’s owner' => [fn () => null],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('refuses the store’s owner even on their own order', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $product = Product::factory()->for($store)->published()->create();
        // Bought before checkout refused own products, or seeded: still never rateable.
        $item = boughtItem($store->user, $product);

        $this->actingAs($store->user)->get("/account/reviews/new/{$item->id}")->assertForbidden();
        $this->actingAs($store->user)->post("/account/reviews/new/{$item->id}", rate($item))->assertForbidden();
        expect(Review::count())->toBe(0);
    });

    it('waits until the parcel is delivered', function (SubOrderStatus $status) {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer, status: $status);

        $this->actingAs($buyer)->get("/account/reviews/new/{$item->id}")->assertForbidden();
        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item))->assertForbidden();
    })->with([SubOrderStatus::Pending, SubOrderStatus::Processing, SubOrderStatus::Shipped, SubOrderStatus::Cancelled]);

    it('allows one rating per item', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);

        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item))->assertRedirect();
        $this->actingAs($buyer)->get("/account/reviews/new/{$item->id}")->assertForbidden();
        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, ['rating' => 1]))->assertForbidden();

        expect(Review::count())->toBe(1)->and(Review::sole()->rating)->toBe(4);
    });

    it('lets the same product be rated again from a second order', function () {
        $buyer = User::factory()->create();
        $first = boughtItem($buyer);
        $second = boughtItem($buyer, $first->product);

        $this->actingAs($buyer)->post("/account/reviews/new/{$first->id}", rate($first))->assertRedirect();
        $this->actingAs($buyer)->post("/account/reviews/new/{$second->id}", rate($second, ['rating' => 5]))->assertRedirect();

        expect($first->product->fresh()->rating_count)->toBe(2);
    });

    it('can’t rate a product the seller deleted', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);
        $item->product->delete();

        $this->actingAs($buyer)->get("/account/reviews/new/{$item->id}")->assertForbidden();
    });

    it('returns 404 for an item that doesn’t exist', function () {
        $this->actingAs(User::factory()->create())->get('/account/reviews/new/999999')->assertNotFound();
    });
});

describe('the rating form', function () {
    it('needs a star rating; words are optional', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);

        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, ['body' => '']))->assertRedirect();
        expect(Review::sole()->body)->toBeNull();
    });

    it('explains what to fix', function (array $data, string $field, string $message) {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);

        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, $data))
            ->assertSessionHasErrors([$field => $message]);
        expect(Review::count())->toBe(0);
    })->with([
        'no stars' => [['rating' => null], 'rating', 'Choose from 1 to 5 stars.'],
        'zero' => [['rating' => 0], 'rating', 'Choose from 1 to 5 stars.'],
        'six' => [['rating' => 6], 'rating', 'Choose from 1 to 5 stars.'],
        'not a number' => [['rating' => 'great'], 'rating', 'Choose from 1 to 5 stars.'],
        'too long' => [['body' => str_repeat('a', 2001)], 'body', 'Keep it under 2,000 characters. Shorten it a little and try again.'],
    ]);

    it('needs the human check when Turnstile is on', function (bool $passes) {
        config(['services.turnstile.enabled' => true, 'services.turnstile.secret_key' => 'secret']);
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => $passes])]);
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);

        $response = $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, ['turnstile_token' => 'token']));

        $passes
            ? $response->assertSessionHasNoErrors()
            : $response->assertSessionHasErrors('turnstile_token');
        expect(Review::count())->toBe($passes ? 1 : 0);
    })->with(['passes' => true, 'fails' => false]);
});

describe('the product’s rating', function () {
    it('counts visible reviews only', function () {
        $buyer = User::factory()->create();
        $a = boughtItem($buyer);
        $b = boughtItem($buyer, $a->product);
        $c = boughtItem($buyer, $a->product);

        foreach ([[$a, 5], [$b, 4], [$c, 2]] as [$item, $stars]) {
            $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, ['rating' => $stars]));
        }

        $product = $a->product->fresh();
        expect($product->rating_count)->toBe(3)
            ->and($product->rating_sum)->toBe(11)
            ->and($product->ratingAverage())->toBe(3.7);

        Review::where('rating', 2)->update(['hidden_at' => now()]);
        $product->refreshRating();
        expect($product->fresh()->ratingAverage())->toBe(4.5)
            ->and($product->fresh()->rating_count)->toBe(2);
    });

    it('has no average before the first review', function () {
        expect(Product::factory()->create()->ratingAverage())->toBeNull();
    });
});

describe('the order page and your reviews', function () {
    it('offers "Rate it" on delivered items and shows the rating once given', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);
        $number = $item->subOrder->order->number;

        $this->actingAs($buyer)->get("/account/orders/{$number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.items.0.can_review', true)
                ->where('order.sub_orders.0.items.0.review', null));

        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item, ['rating' => 5]));

        $this->actingAs($buyer)->get("/account/orders/{$number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.items.0.can_review', false)
                ->where('order.sub_orders.0.items.0.review.rating', 5));
    });

    it('doesn’t offer it before delivery', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer, status: SubOrderStatus::Shipped);

        $this->actingAs($buyer)->get("/account/orders/{$item->subOrder->order->number}")
            ->assertInertia(fn (Assert $page) => $page->where('order.sub_orders.0.items.0.can_review', false));
    });

    it('lists what’s waiting and what you wrote, only your own', function () {
        $buyer = User::factory()->create();
        $waiting = boughtItem($buyer);
        $rated = boughtItem($buyer);
        boughtItem($buyer, status: SubOrderStatus::Shipped);
        $someoneElse = boughtItem(User::factory()->create());
        $this->actingAs($buyer)->post("/account/reviews/new/{$rated->id}", rate($rated));
        $this->actingAs($someoneElse->subOrder->order->user)->post("/account/reviews/new/{$someoneElse->id}", rate($someoneElse));

        $this->actingAs($buyer)->get('/account/reviews')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/Reviews/Index')
                ->has('toRate', 1)
                ->where('toRate.0.id', $waiting->id)
                ->has('reviews.data', 1)
                ->where('reviews.data.0.name', $rated->product_name)
                ->where('reviews.data.0.rating', 4)
                ->where('reviews.data.0.hidden_reason', null));
    });

    it('shows an empty page with nothing to rate', function () {
        $this->actingAs(User::factory()->create())->get('/account/reviews')
            ->assertInertia(fn (Assert $page) => $page->has('toRate', 0)->has('reviews.data', 0));
    });

    it('keeps a review when its author deletes their account', function () {
        $buyer = User::factory()->create();
        $item = boughtItem($buyer);
        $this->actingAs($buyer)->post("/account/reviews/new/{$item->id}", rate($item));

        $this->actingAs($buyer)->delete('/profile', ['password' => 'password']);

        expect(Review::sole()->user_id)->toBeNull()
            ->and($item->product->fresh()->rating_count)->toBe(1);
    });
});
