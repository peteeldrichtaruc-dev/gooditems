<?php

use App\Models\Store;
use App\Models\User;
use App\Notifications\ReviewReplied;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 9, step 2: ratings for shoppers, and the stall's replies.
| boughtItem(), reviewOf() and ratedProduct() are in tests/Pest.php.
*/

describe('what shoppers see', function () {
    it('shows "Ana R." and keeps names short', function (string $name, string $shown) {
        expect(User::factory()->make(['name' => $name])->publicName())->toBe($shown);
    })->with([
        ['Ana Reyes', 'Ana R.'],
        ['Maria Clara de la Cruz', 'Maria C.'],
        ['Lia', 'Lia'],
        ['  jose   rizal ', 'jose R.'],
        ['Miss Zita Lowe', 'Zita L.'],
        ['Dr. Juan dela Cruz Jr.', 'Juan C.'],
    ]);

    it('puts stars on product boards only once rated', function () {
        $rated = ratedProduct();
        reviewOf($rated, 5);
        reviewOf($rated, 4);
        $unrated = ratedProduct();

        $this->get('/products')->assertInertia(fn (Assert $page) => $page
            ->where('products.data', fn ($boards) => collect($boards)->firstWhere('slug', $rated->slug)['rating'] === ['average' => 4.5, 'count' => 2]
                && collect($boards)->firstWhere('slug', $unrated->slug)['rating'] === null));
    });

    it('shows the average, the breakdown and the reviews on the product page', function () {
        $product = ratedProduct();
        reviewOf($product, 5, name: 'Ana Reyes');
        reviewOf($product, 5);
        $old = reviewOf($product, 2, ['created_at' => now()->subDay(), 'reply' => 'Sorry, we’ve sent a new one.', 'replied_at' => now()]);
        reviewOf($product, 1, ['hidden_at' => now(), 'hide_reason' => 'Off topic.']);

        $this->get("/products/{$product->slug}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('rating.average', 4)
                ->where('rating.count', 3)
                ->where('rating.breakdown', [
                    ['stars' => 5, 'count' => 2], ['stars' => 4, 'count' => 0], ['stars' => 3, 'count' => 0],
                    ['stars' => 2, 'count' => 1], ['stars' => 1, 'count' => 0],
                ])
                ->missing('reviews')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('reviews', 3)
                    ->where('reviews.0.author', 'Ana R.')
                    ->where('reviews.2.id', $old->id)
                    ->where('reviews.2.reply', 'Sorry, we’ve sent a new one.')
                    ->missing('reviews.0.user_id')));
    });

    it('has no rating and no reviews before the first one', function () {
        $product = ratedProduct();

        $this->get("/products/{$product->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('rating', null)
                ->loadDeferredProps(fn (Assert $reload) => $reload->where('reviews', [])));
    });

    it('shows 10 reviews, then more on request', function () {
        $product = ratedProduct();
        foreach (range(1, 12) as $i) {
            reviewOf($product, 4);
        }

        $this->get("/products/{$product->slug}")
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->has('reviews', 10)));

        $this->get("/products/{$product->slug}?reviews=20")
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->has('reviews', 12)));
    });

    it('names a deleted account "A former shopper"', function () {
        $product = ratedProduct();
        reviewOf($product, 4)->user->delete();

        $this->get("/products/{$product->slug}")
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('reviews.0.author', 'A former shopper')));
    });

    it('rates the store across all its reviews', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $many = ratedProduct($store);
        foreach ([5, 5, 5] as $stars) {
            reviewOf($many, $stars);
        }
        reviewOf(ratedProduct($store), 1);

        // (5+5+5+1)/4, not the average of averages (5+1)/2.
        $this->get("/stores/{$store->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('store.rating', ['average' => 4, 'count' => 4]));
    });

    it('has no store rating before the first review', function () {
        $store = Store::factory()->approved()->create();

        $this->get("/stores/{$store->slug}")->assertInertia(fn (Assert $page) => $page->where('store.rating', null));
    });
});

describe('the stall’s reviews page', function () {
    it('sends guests to sign in', function () {
        $this->get('/vendor/reviews')->assertRedirect('/login');
        $this->put('/vendor/reviews/1/reply', ['reply' => 'Thanks!'])->assertRedirect('/login');
    });

    it('keeps out customers, staff without a store and sellers whose store isn’t approved', function (Closure $makeUser) {
        $review = reviewOf(ratedProduct(), 4);
        $user = $makeUser();

        $this->actingAs($user)->get('/vendor/reviews')->assertForbidden();
        $this->actingAs($user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Thanks!'])->assertForbidden();
        expect($review->fresh()->reply)->toBeNull();
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
        'pending store' => [fn () => Store::factory()->create()->user],
        'suspended store' => [fn () => Store::factory()->suspended()->create()->user],
    ]);

    it('lists only this stall’s visible reviews, with tabs', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $product = ratedProduct($store);
        $waiting = reviewOf($product, 5, ['created_at' => now()->addMinute()]);
        reviewOf($product, 3, ['reply' => 'Thank you.', 'replied_at' => now()]);
        reviewOf($product, 1, ['hidden_at' => now(), 'hide_reason' => 'Spam.']);
        reviewOf(ratedProduct(), 2);

        $this->actingAs($store->user)->get('/vendor/reviews')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Vendor/Reviews/Index')
                ->where('counts', ['all' => 2, 'unreplied' => 1])
                ->has('reviews.data', 2)
                ->where('reviews.data.0.id', $waiting->id)
                ->where('reviews.data.0.can_reply', true)
                ->where('reviews.data.1.can_reply', false)
                ->where('vendorCounts.unrepliedReviews', 1));

        $this->actingAs($store->user)->get('/vendor/reviews?tab=unreplied')
            ->assertInertia(fn (Assert $page) => $page->has('reviews.data', 1)->where('reviews.data.0.id', $waiting->id));
    });

    it('lets the stall reply once, and emails the shopper', function () {
        Notification::fake();
        $store = Store::factory()->approved()->withShippingFee()->create();
        $review = reviewOf(ratedProduct($store), 2);

        $this->actingAs($store->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Sorry it chipped. We’ve sent a new one.'])
            ->assertRedirect()
            ->assertInertiaFlash('toast.message', 'Reply posted. The shopper will get an email.');

        expect($review->fresh()->reply)->toBe('Sorry it chipped. We’ve sent a new one.')
            ->and($review->fresh()->replied_at)->not->toBeNull();
        Notification::assertSentTo($review->user, ReviewReplied::class);

        $this->actingAs($store->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Changed my mind.'])->assertForbidden();
        expect($review->fresh()->reply)->toBe('Sorry it chipped. We’ve sent a new one.');
    });

    it('doesn’t let another stall reply', function () {
        $review = reviewOf(ratedProduct(), 4);
        $other = Store::factory()->approved()->create();

        $this->actingAs($other->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Thanks!'])->assertForbidden();
    });

    it('doesn’t take replies on hidden reviews', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $review = reviewOf(ratedProduct($store), 1, ['hidden_at' => now(), 'hide_reason' => 'Spam.']);

        $this->actingAs($store->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Thanks!'])->assertForbidden();
    });

    it('explains what to fix in a reply', function (string $reply, string $message) {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $review = reviewOf(ratedProduct($store), 4);

        $this->actingAs($store->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => $reply])
            ->assertSessionHasErrors(['reply' => $message]);
    })->with([
        'empty' => ['', 'Write your reply first.'],
        'too long' => [str_repeat('a', 1001), 'Keep it under 1,000 characters.'],
    ]);

    it('replies without an email when the shopper deleted their account', function () {
        Notification::fake();
        $store = Store::factory()->approved()->withShippingFee()->create();
        $review = reviewOf(ratedProduct($store), 4);
        $review->user->delete();

        $this->actingAs($store->user)->put("/vendor/reviews/{$review->id}/reply", ['reply' => 'Thank you!'])->assertRedirect();

        expect($review->fresh()->reply)->toBe('Thank you!');
        Notification::assertNothingSent();
    });

    it('writes the reply email', function () {
        $store = Store::factory()->approved()->withShippingFee()->create(['name' => 'Luwad Studio']);
        $review = reviewOf(ratedProduct($store), 2);
        $review->forceFill(['reply' => 'We’ve sent a new one.'])->save();
        $review->load('product.store', 'orderItem');

        $mail = (new ReviewReplied($review))->toMail($review->user);

        expect($mail->subject)->toBe('Luwad Studio replied to your rating')
            ->and(implode("\n", $mail->introLines))->toContain('We’ve sent a new one.')
            ->and($mail->actionUrl)->toContain('#reviews');
    });
});
