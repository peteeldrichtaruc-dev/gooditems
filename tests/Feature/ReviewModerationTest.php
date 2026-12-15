<?php

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 9, step 3: staff hide reviews that break the rules.
*/

const HIDE_REASON = 'It shares a phone number, so it isn’t a review of the product.';

describe('who can moderate reviews', function () {
    it('sends guests to sign in', function () {
        $review = reviewOf(ratedProduct(), 1);

        $this->get('/admin/reviews')->assertRedirect('/login');
        $this->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON])->assertRedirect('/login');
    });

    it('keeps out customers and sellers, even the reviewed stall', function (Closure $makeUser) {
        $review = reviewOf(ratedProduct(), 1);
        $user = $makeUser() ?? $review->product->store->user;

        $this->actingAs($user)->get('/admin/reviews')->assertForbidden();
        $this->actingAs($user)->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON])->assertForbidden();
        expect($review->fresh()->isHidden())->toBeFalse();
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'another seller' => [fn () => Store::factory()->approved()->create()->user],
        'the reviewed stall' => [fn () => null],
    ]);

    it('lets moderators and admins hide a review with a reason', function (Closure $makeStaff) {
        Notification::fake();
        $staff = $makeStaff();
        $product = ratedProduct();
        reviewOf($product, 5);
        $review = reviewOf($product, 1);

        $this->actingAs($staff)->get('/admin/reviews')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Reviews/Index')
                ->where('counts', ['all' => 2, 'low' => 1, 'hidden' => 0]));

        $this->actingAs($staff)->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON])
            ->assertRedirect()
            ->assertInertiaFlash('toast.message', 'Review hidden. It no longer counts toward the rating.');

        $review->refresh();
        expect($review->isHidden())->toBeTrue()
            ->and($review->hidden_by)->toBe($staff->id)
            ->and($review->hide_reason)->toBe(HIDE_REASON)
            ->and($product->fresh()->rating_count)->toBe(1)
            ->and($product->fresh()->ratingAverage())->toBe(5.0);

        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::ReviewHidden)
            ->and($log->reason)->toBe(HIDE_REASON)
            ->and($log->actor_id)->toBe($staff->id);
        Notification::assertNothingSent();
    })->with([
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('hides a review only once', function () {
        $staff = User::factory()->moderator()->create();
        $review = reviewOf(ratedProduct(), 1);

        $this->actingAs($staff)->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON]);
        $this->actingAs($staff)->post("/admin/reviews/{$review->id}/hide", ['reason' => 'A second reason, later.'])->assertForbidden();

        expect($review->fresh()->hide_reason)->toBe(HIDE_REASON)->and(ModerationLog::count())->toBe(1);
    });

    it('explains what to fix in the reason', function (string $reason, string $message) {
        $review = reviewOf(ratedProduct(), 1);

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/reviews/{$review->id}/hide", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);
        expect($review->fresh()->isHidden())->toBeFalse();
    })->with([
        'empty' => ['', 'Say why. The shopper who wrote it sees your reason.'],
        'too short' => ['Spam.', 'Say a little more, at least 10 characters, so the shopper understands.'],
        'too long' => [str_repeat('a', 501), 'Keep the reason to 500 characters or fewer.'],
    ]);
});

describe('the staff list', function () {
    it('filters by tab and searches words, products and stores', function () {
        $store = Store::factory()->approved()->withShippingFee()->create(['name' => 'Luwad Studio']);
        $mug = ratedProduct($store);
        $mug->forceFill(['name' => 'Stoneware mug'])->save();
        $good = reviewOf($mug, 5, ['body' => 'Lovely glaze.']);
        $low = reviewOf(ratedProduct(), 2, ['body' => 'Arrived chipped.']);
        $hidden = reviewOf(ratedProduct(), 1, ['hidden_at' => now(), 'hide_reason' => HIDE_REASON]);
        $staff = User::factory()->moderator()->create();

        $ids = fn (string $url) => collect($this->actingAs($staff)->get($url)->viewData('page')['props']['reviews']['data'])->pluck('id')->all();

        expect($ids('/admin/reviews'))->toEqualCanonicalizing([$good->id, $low->id])
            ->and($ids('/admin/reviews?tab=low'))->toBe([$low->id])
            ->and($ids('/admin/reviews?tab=hidden'))->toBe([$hidden->id])
            ->and($ids('/admin/reviews?q=chipped'))->toBe([$low->id])
            ->and($ids('/admin/reviews?q=Stoneware'))->toBe([$good->id])
            ->and($ids('/admin/reviews?q=Luwad'))->toBe([$good->id]);

        $this->actingAs($staff)->get('/admin/reviews?tab=hidden')
            ->assertInertia(fn (Assert $page) => $page
                ->where('reviews.data.0.hidden.reason', HIDE_REASON)
                ->where('reviews.data.0.can_hide', false));
    });
});

describe('after hiding', function () {
    it('leaves the product page, the boards, the store rating and the stall’s list', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $product = ratedProduct($store);
        reviewOf($product, 4);
        $review = reviewOf($product, 1);

        $this->actingAs(User::factory()->admin()->create())->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON]);
        auth()->logout();

        $this->get("/products/{$product->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('rating.count', 1)
                ->loadDeferredProps(fn (Assert $reload) => $reload->has('reviews', 1)));
        $this->get("/stores/{$store->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('store.rating', ['average' => 4, 'count' => 1]));
        $this->actingAs($store->user)->get('/vendor/reviews')
            ->assertInertia(fn (Assert $page) => $page->where('counts.all', 1));
    });

    it('stays visible to its author, with the reason', function () {
        $review = reviewOf(ratedProduct(), 1);
        $this->actingAs(User::factory()->moderator()->create())->post("/admin/reviews/{$review->id}/hide", ['reason' => HIDE_REASON]);

        $this->actingAs($review->user)->get('/account/reviews')
            ->assertInertia(fn (Assert $page) => $page->where('reviews.data.0.hidden_reason', HIDE_REASON));
    });
});
