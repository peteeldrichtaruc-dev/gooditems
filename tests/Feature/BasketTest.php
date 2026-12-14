<?php

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\Basket;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 4, step 1: adding to the basket, changing and removing lines, the
| header count, the product page's buy area and the publish-needs-a-fee rule.
*/

function onSale(array $attributes = []): Product
{
    return Product::factory()
        ->for(Store::factory()->approved()->withShippingFee())
        ->published()
        ->create(['stock' => 5, ...$attributes]);
}

function cartLines(User $user): array
{
    return Cart::query()->where('user_id', $user->id)->first()?->items()
        ->pluck('quantity', 'product_id')->map(fn ($q) => (int) $q)->all() ?? [];
}

describe('adding to the basket', function () {
    it('keeps a guest basket in the session', function () {
        $mug = onSale(['slug' => 'mug']);

        $this->from('/products/mug')->post('/basket/items/mug', ['quantity' => 2])
            ->assertRedirect('/products/mug')
            ->assertSessionHasNoErrors()
            ->assertSessionHas(Basket::SESSION_KEY, [$mug->id => 2]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('basket.count', 2));
    });

    it('keeps a signed-in basket in the database, never with a price', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug']);

        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2])->assertSessionHasNoErrors();

        expect(cartLines($user))->toBe([$mug->id => 2])
            ->and(Schema::getColumnListing('cart_items'))->not->toContain('price_cents');
    });

    it('adds to what is already there and counts total items', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug']);
        onSale(['slug' => 'bag']);

        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 1]);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2]);
        $this->actingAs($user)->post('/basket/items/bag', ['quantity' => 1]);

        expect(cartLines($user)[$mug->id])->toBe(3);
        $this->actingAs($user)->get('/')->assertInertia(fn (Assert $page) => $page->where('basket.count', 4));
    });

    it('caps at the stock left and says so', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug', 'stock' => 3]);

        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2]);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 5])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Only 3 left, so your basket has 3.');

        expect(cartLines($user)[$mug->id])->toBe(3);
    });

    it('refuses more once the basket holds all of them', function () {
        $user = User::factory()->create();
        onSale(['slug' => 'mug', 'stock' => 2]);

        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2]);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 1])
            ->assertSessionHasErrors(['quantity' => 'You already have all 2 in your basket.']);
    });

    it('refuses a sold-out product', function () {
        onSale(['slug' => 'mug', 'stock' => 0]);

        $this->post('/basket/items/mug', ['quantity' => 1])
            ->assertSessionHasErrors(['quantity' => 'Sold out. This stall has none left.']);
    });

    it('checks the quantity', function (mixed $quantity, string $message) {
        onSale(['slug' => 'mug']);

        $this->post('/basket/items/mug', ['quantity' => $quantity])
            ->assertSessionHasErrors(['quantity' => $message]);
    })->with([
        'missing' => ['', 'Choose how many you want.'],
        'not a number' => ['two', 'Enter a whole number, like 2.'],
        'zero' => [0, 'Choose at least 1. To take it out, use Remove.'],
        'too many' => [1000, 'That’s more than any stall has. Choose a smaller number.'],
    ]);

    it('refuses products that are not on sale', function (Closure $make) {
        $product = $make();

        $this->post("/basket/items/{$product->slug}", ['quantity' => 1])->assertForbidden();
        expect(session(Basket::SESSION_KEY))->toBeNull();
    })->with([
        'a draft' => [fn () => Product::factory()->for(Store::factory()->approved()->withShippingFee())->create(['stock' => 5])],
        'from a suspended store' => [fn () => Product::factory()->for(Store::factory()->suspended()->withShippingFee())->published()->create(['stock' => 5])],
        'from a store with no shipping fee' => [fn () => Product::factory()->for(Store::factory()->approved())->published()->create(['stock' => 5])],
    ]);

    it('returns 404 for an unknown product', function () {
        $this->post('/basket/items/nothing-here', ['quantity' => 1])->assertNotFound();
    });

    it('lets every role buy, but never from their own store', function (Closure $who) {
        $user = $who();
        $theirs = Product::factory()->for(Store::factory()->approved()->withShippingFee()->for($user))->published()->create(['slug' => 'theirs', 'stock' => 5]);
        $other = onSale(['slug' => 'other']);

        $this->actingAs($user)->post('/basket/items/other', ['quantity' => 1])->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/basket/items/theirs', ['quantity' => 1])->assertForbidden();

        expect(cartLines($user))->toBe([$other->id => 1])
            ->and($theirs->exists)->toBeTrue();
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);
});

describe('changing and removing lines', function () {
    it('sets a new quantity, capped at stock', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug', 'stock' => 4]);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 1]);

        $this->actingAs($user)->patch('/basket/items/mug', ['quantity' => 3])->assertSessionHasNoErrors();
        expect(cartLines($user)[$mug->id])->toBe(3);

        $this->actingAs($user)->patch('/basket/items/mug', ['quantity' => 9])
            ->assertInertiaFlash('toast.message', 'Only 4 left, so your basket has 4.');
        expect(cartLines($user)[$mug->id])->toBe(4);
    });

    it('works for guests too', function () {
        $mug = onSale(['slug' => 'mug']);
        $this->post('/basket/items/mug', ['quantity' => 1]);

        $this->patch('/basket/items/mug', ['quantity' => 2])->assertSessionHas(Basket::SESSION_KEY, [$mug->id => 2]);
        $this->delete('/basket/items/mug')->assertSessionHas(Basket::SESSION_KEY, []);
    });

    it('returns 404 for a product that is not in the basket', function () {
        onSale(['slug' => 'mug']);

        $this->patch('/basket/items/mug', ['quantity' => 2])->assertNotFound();
    });

    it('only lets an unavailable item be removed', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug']);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 1]);
        $mug->store->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($user)->patch('/basket/items/mug', ['quantity' => 2])
            ->assertSessionHasErrors(['quantity' => 'This item isn’t available any more. Remove it from your basket.']);

        $this->actingAs($user)->delete('/basket/items/mug')->assertRedirect();
        expect(cartLines($user))->toBe([]);
    });
});

describe('the product page buy area', function () {
    it('tells shoppers they can buy, and how many they already have', function () {
        $user = User::factory()->create();
        onSale(['slug' => 'mug']);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2]);

        $this->actingAs($user)->get('/products/mug')->assertInertia(fn (Assert $page) => $page
            ->where('can.addToBasket', true)
            ->where('inBasket', 2));
    });

    it('lets guests buy', function () {
        onSale(['slug' => 'mug']);

        $this->get('/products/mug')->assertInertia(fn (Assert $page) => $page
            ->where('can.addToBasket', true)
            ->where('inBasket', 0));
    });

    it('does not offer the seller their own product', function () {
        $mug = onSale(['slug' => 'mug']);

        $this->actingAs($mug->store->user)->get('/products/mug')->assertInertia(fn (Assert $page) => $page
            ->where('can.edit', true)
            ->where('can.addToBasket', false));
    });

    it('does not offer products from a store with no shipping fee', function () {
        Product::factory()->for(Store::factory()->approved())->published()->create(['slug' => 'mug', 'stock' => 5]);

        $this->get('/products/mug')->assertInertia(fn (Assert $page) => $page->where('can.addToBasket', false));
    });
});

describe('publishing needs a shipping fee', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->store = Store::factory()->approved()->create();
        $this->category = Category::factory()->create();
    });

    it('refuses to publish until the fee is set', function () {
        $this->actingAs($this->store->user)
            ->post('/vendor/products', productInput(['status' => 'published']))
            ->assertSessionHasErrors(['status' => 'Set your shipping fee in Store profile before publishing. Shoppers see it before they buy. You can save this as a draft for now.']);
    });

    it('still saves drafts', function () {
        $this->actingAs($this->store->user)
            ->post('/vendor/products', productInput(['status' => 'draft']))
            ->assertSessionHasNoErrors();

        expect($this->store->products()->count())->toBe(1);
    });
});

describe('the basket page', function () {
    it('shows an empty basket', function () {
        $this->get('/basket')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Basket')
            ->where('groups', [])
            ->where('totals', ['items_cents' => 0, 'shipping_cents' => 0, 'total_cents' => 0, 'count' => 0])
            ->where('meta.robots', 'noindex, follow'));
    });

    it('groups lines by stall in the order added, with shipping once per stall', function () {
        $user = User::factory()->create();
        $luwad = Store::factory()->approved()->withShippingFee(15000)->create(['name' => 'Luwad Studio']);
        $habi = Store::factory()->approved()->withShippingFee(0)->create(['name' => 'Habi Lane']);
        Product::factory()->for($luwad)->published()->create(['slug' => 'mug', 'price_cents' => 65000, 'stock' => 9]);
        Product::factory()->for($habi)->published()->create(['slug' => 'runner', 'price_cents' => 129900, 'stock' => 9]);
        Product::factory()->for($luwad)->published()->create(['slug' => 'bowl', 'price_cents' => 148000, 'stock' => 9]);

        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 2]);
        $this->actingAs($user)->post('/basket/items/runner', ['quantity' => 1]);
        $this->actingAs($user)->post('/basket/items/bowl', ['quantity' => 1]);

        $this->actingAs($user)->get('/basket')->assertInertia(fn (Assert $page) => $page
            ->has('groups', 2)
            ->where('groups.0.store.name', 'Luwad Studio')
            ->where('groups.0.items.0.slug', 'mug')
            ->where('groups.0.items.0.line_cents', 130000)
            ->where('groups.0.items.1.slug', 'bowl')
            ->where('groups.0.subtotal_cents', 278000)
            ->where('groups.0.shipping_cents', 15000)
            ->where('groups.1.store.name', 'Habi Lane')
            ->where('groups.1.shipping_cents', 0)
            ->where('totals', ['items_cents' => 407900, 'shipping_cents' => 15000, 'total_cents' => 422900, 'count' => 4])
            ->where('problems', 0));
    });

    it('always prices from the product as it is now', function () {
        $mug = onSale(['slug' => 'mug', 'price_cents' => 65000]);
        $this->post('/basket/items/mug', ['quantity' => 2]);
        $mug->update(['price_cents' => 70000]);

        $this->get('/basket')->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.items.0.price_cents', 70000)
            ->where('totals.items_cents', 140000));
    });

    it('marks lines that cannot be bought and leaves them out of the totals', function () {
        $mug = onSale(['slug' => 'mug', 'price_cents' => 65000]);
        $bag = onSale(['slug' => 'bag', 'price_cents' => 90000]);
        $this->post('/basket/items/mug', ['quantity' => 1]);
        $this->post('/basket/items/bag', ['quantity' => 1]);
        $mug->update(['stock' => 0]);
        $bag->store->forceFill(['status' => 'suspended'])->save();

        $this->get('/basket')->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.items.0.problem', 'Sold out')
            ->where('groups.0.items.0.line_cents', 0)
            ->where('groups.0.shipping_cents', 0)
            ->where('groups.1.items.0.problem', 'No longer available')
            ->where('totals.total_cents', 0)
            ->where('problems', 2));
    });

    it('marks a seller’s own product as not available to them', function () {
        $mug = onSale(['slug' => 'mug']);
        $seller = $mug->store->user;
        $seller->cart()->create()->items()->create(['product_id' => $mug->id, 'quantity' => 1]);

        $this->actingAs($seller)->get('/basket')->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.items.0.problem', 'No longer available'));
    });

    it('lowers a quantity above the stock left, and says so', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug', 'name' => 'Ash glaze mug', 'stock' => 5]);
        $this->actingAs($user)->post('/basket/items/mug', ['quantity' => 4]);
        $mug->update(['stock' => 2]);

        $this->actingAs($user)->get('/basket')->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.items.0.quantity', 2)
            ->where('notices', ['Only 2 Ash glaze mug left, so we lowered your basket to 2.']));

        expect(cartLines($user)[$mug->id])->toBe(2);
    });

    it('drops products that no longer exist', function () {
        $mug = onSale(['slug' => 'mug']);
        $this->post('/basket/items/mug', ['quantity' => 1]);
        $mug->images()->delete();
        $mug->delete();

        $this->get('/basket')
            ->assertInertia(fn (Assert $page) => $page->where('groups', []))
            ->assertSessionHas(Basket::SESSION_KEY, []);
    });
});

describe('bringing the guest basket along on sign-in', function () {
    it('merges into the account basket, adding up and capping at stock', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug', 'stock' => 4]);
        $bag = onSale(['slug' => 'bag']);
        $user->cart()->create()->items()->create(['product_id' => $mug->id, 'quantity' => 3]);

        $this->post('/basket/items/mug', ['quantity' => 2]);
        $this->post('/basket/items/bag', ['quantity' => 1]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        expect(cartLines($user))->toBe([$mug->id => 4, $bag->id => 1])
            ->and(session(Basket::SESSION_KEY))->toBeNull();
    });

    it('takes a seller’s own products out, and says so', function () {
        $mug = onSale(['slug' => 'mug']);
        $other = onSale(['slug' => 'other']);
        $seller = $mug->store->user;

        // Added as a guest, before signing in as the owner.
        $this->post('/basket/items/mug', ['quantity' => 2]);
        $this->post('/basket/items/other', ['quantity' => 1]);
        $this->post('/login', ['email' => $seller->email, 'password' => 'password'])
            ->assertInertiaFlash('toast.message', 'We took 2 items out of your basket: they’re from your own stall.');

        expect(cartLines($seller))->toBe([$other->id => 1]);
    });

    it('brings it along on sign-up too', function () {
        $mug = onSale(['slug' => 'mug']);
        $this->post('/basket/items/mug', ['quantity' => 2]);

        $this->post('/register', [
            'name' => 'Bea Cruz', 'email' => 'bea@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect();

        expect(cartLines(User::where('email', 'bea@example.com')->firstOrFail()))->toBe([$mug->id => 2]);
    });

    it('leaves the account basket alone when the guest basket is empty', function () {
        $user = User::factory()->create();
        $mug = onSale(['slug' => 'mug']);
        $user->cart()->create()->items()->create(['product_id' => $mug->id, 'quantity' => 1]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        expect(cartLines($user))->toBe([$mug->id => 1]);
    });
});
