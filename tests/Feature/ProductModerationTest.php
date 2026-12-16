<?php

use App\Enums\ModerationAction;
use App\Models\Category;
use App\Models\ModerationLog;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ProductUnpublished;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 2, step 3: staff unpublish products with a reason (logged, seller
| emailed), and only published products from approved stores are public.
*/

const REASON = 'The photos show a different item from the one described. Please use photos of this product.';

beforeEach(fn () => Notification::fake());

describe('who can see the storefront review', function () {
    it('is open to moderators and admins', function (Closure $who) {
        $this->actingAs($who())->get('/admin/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Products/Index'));
    })->with([
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('is closed to customers and sellers', function (Closure $who) {
        $product = Product::factory()->published()->create();
        $user = $who();

        $this->actingAs($user)->get('/admin/products')->assertForbidden();
        $this->actingAs($user)->post("/admin/products/{$product->id}/unpublish", ['reason' => REASON])->assertForbidden();
        expect($product->fresh()->status->value)->toBe('published');
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'seller' => [fn () => Store::factory()->approved()->create()->user],
    ]);

    it('sends guests to log in', function () {
        $this->get('/admin/products')->assertRedirect('/login');
    });
});

describe('the list', function () {
    it('lists published products from every store, newest first', function () {
        $older = Product::factory()->published()->create(['name' => 'Older', 'published_at' => now()->subDay()]);
        $newer = Product::factory()->published()->create(['name' => 'Newer']);
        Product::factory()->create(['name' => 'A draft']);

        $this->actingAs(User::factory()->moderator()->create())->get('/admin/products')
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 2)
                ->where('products.data.0.name', 'Newer')
                ->where('products.data.0.store.name', $newer->store->name)
                ->where('products.data.1.name', 'Older')
                ->has('storeOptions', 2));
    });

    it('searches and filters by store', function () {
        $store = Store::factory()->approved()->create();
        Product::factory()->for($store)->published()->create(['name' => 'Ash glaze mug']);
        Product::factory()->published()->create(['name' => 'Another mug']);
        Product::factory()->for($store)->published()->create(['name' => 'Bowl']);

        $staff = User::factory()->admin()->create();
        $this->actingAs($staff)->get('/admin/products?q=mug')
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 2));
        $this->actingAs($staff)->get("/admin/products?q=mug&store={$store->id}")
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'Ash glaze mug'));
    });
});

describe('unpublishing', function () {
    it('moves the product to drafts with the reason, logs it and emails the seller', function (Closure $who) {
        $staff = $who();
        $product = Product::factory()->published()->create(['name' => 'Mug']);

        $this->actingAs($staff)->from('/admin/products')
            ->post("/admin/products/{$product->id}/unpublish", ['reason' => REASON])
            ->assertRedirect('/admin/products')
            ->assertInertiaFlash('toast.message', 'Unpublished Mug. We emailed the seller.');

        expect($product->fresh())
            ->status->value->toBe('draft')
            ->unpublished_reason->toBe(REASON)
            ->unpublished_at->not->toBeNull();

        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::ProductUnpublished)
            ->and($log->actor_id)->toBe($staff->id)
            ->and($log->subject_id)->toBe($product->id)
            ->and($log->reason)->toBe(REASON);

        Notification::assertSentTo($product->store->user, ProductUnpublished::class);
    })->with([
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('needs a real reason', function (?string $reason, string $message) {
        $product = Product::factory()->published()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/products/{$product->id}/unpublish", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);

        expect($product->fresh()->status->value)->toBe('published');
        Notification::assertNothingSent();
    })->with([
        'none' => [null, 'Tell the seller why, so they can fix it and publish again.'],
        'too short' => ['Bad photos.', 'Say a little more, at least 20 characters, so the seller knows what to change.'],
    ]);

    it('can’t unpublish a draft', function () {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/products/{$product->id}/unpublish", ['reason' => REASON])
            ->assertForbidden();

        expect(ModerationLog::count())->toBe(0);
    });

    it('writes an email that says why and where to fix it', function () {
        $product = Product::factory()->create(['name' => 'Mug', 'unpublished_reason' => REASON]);
        $mail = (new ProductUnpublished($product))->toMail($product->store->user);

        expect($mail->subject)->toBe('We took Mug off the storefront')
            ->and($mail->introLines)->toContain(REASON)
            ->and($mail->actionUrl)->toBe(route('vendor.products.edit', $product));
    });
});

describe('the seller afterwards', function () {
    it('sees the reason, and publishing again clears it but keeps the log', function () {
        $product = Product::factory()->for(Store::factory()->approved()->withShippingFee())->published()->create(['name' => 'Mug']);
        $seller = $product->store->user;
        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/products/{$product->id}/unpublish", ['reason' => REASON]);

        $this->actingAs($seller)->get('/vendor/products')
            ->assertInertia(fn (Assert $page) => $page->where('products.data.0.unpublished_by_staff', true));
        $this->actingAs($seller)->get("/vendor/products/{$product->id}/edit")
            ->assertInertia(fn (Assert $page) => $page->where('product.unpublished_reason', REASON)->whereType('product.unpublished_at', 'string'));

        $this->actingAs($seller)->put("/vendor/products/{$product->id}", [
            'name' => 'Mug', 'category_id' => $product->category_id, 'price' => '650', 'stock' => '5', 'status' => 'published',
            'images' => [['id' => $product->images()->first()->id]],
        ])->assertSessionHasNoErrors();

        expect($product->fresh())->status->value->toBe('published')->unpublished_reason->toBeNull()
            ->and(ModerationLog::count())->toBe(1);
    });
});

describe('what shoppers see', function () {
    it('shows a store’s published products on its page', function () {
        $store = Store::factory()->approved()->create(['slug' => 'luwad-studio']);
        $aisle = Category::factory()->create(['icon' => 'kitchen']);
        $mugs = Category::factory()->childOf($aisle)->create();
        $mug = Product::factory()->for($store)->published()->create(['name' => 'Mug', 'category_id' => $mugs->id, 'price_cents' => 65000, 'stock' => 2]);
        Product::factory()->for($store)->create(['name' => 'A draft']);
        Product::factory()->published()->create(['name' => 'Another store’s']);

        $this->get('/stores/luwad-studio')
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0', [
                    'slug' => $mug->slug,
                    'name' => 'Mug',
                    'price_cents' => 65000,
                    'stock' => 2,
                    'image_url' => $mug->images()->first()->url(800),
                    'image_srcset' => null,
                    'rating' => null,
                    'category_icon' => 'kitchen',
                    'store' => ['slug' => 'luwad-studio', 'name' => $store->name, 'stall' => $store->stall_number],
                ]));
    });

    it('keeps the public rule in one scope: published, from an approved store', function () {
        $visible = Product::factory()->published()->create();
        Product::factory()->create(); // draft
        Product::factory()->published()->for(Store::factory()->suspended())->create();
        Product::factory()->published()->for(Store::factory())->create(); // pending store

        expect(Product::visible()->pluck('id')->all())->toBe([$visible->id]);
    });
});
