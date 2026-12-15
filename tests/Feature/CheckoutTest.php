<?php

use App\Enums\PaymentMethod;
use App\Enums\SubOrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 5, step 2: checkout and placing a Cash on Delivery order.
*/

function forSale(array $attributes = [], ?Store $store = null): Product
{
    return Product::factory()
        ->for($store ?? Store::factory()->approved()->withShippingFee())
        ->published()
        ->create(['stock' => 5, ...$attributes]);
}

/** Put lines straight into the user's basket. @param array<int, array{0: Product, 1: int}> $lines */
function fillBasket(User $user, array $lines): void
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id]);
    foreach ($lines as [$product, $quantity]) {
        $cart->items()->updateOrCreate(['product_id' => $product->id], ['quantity' => $quantity]);
    }
}

/** What the checkout page shows the shopper (the fingerprint to send back). */
function reviewed(User $user): string
{
    $fingerprint = null;
    test()->actingAs($user)->get('/checkout')->assertOk()
        ->assertInertia(function (Assert $page) use (&$fingerprint) {
            $fingerprint = $page->toArray()['props']['fingerprint'];
        });

    return $fingerprint;
}

function shopperWithBasket(): array
{
    $user = User::factory()->create();
    $address = Address::factory()->for($user)->default()->create();
    $kape = Store::factory()->approved()->withShippingFee(15000)->create(['name' => 'Kape Bukid']);
    $luwad = Store::factory()->approved()->withShippingFee(0)->create(['name' => 'Luwad Studio']);
    $beans = forSale(['name' => 'Benguet beans', 'price_cents' => 42000, 'sku' => 'KB-BEAN'], $kape);
    $mug = forSale(['name' => 'Ash mug', 'price_cents' => 65000], $luwad);
    fillBasket($user, [[$beans, 2], [$mug, 1]]);

    return [$user, $address, $beans, $mug];
}

describe('who can check out', function () {
    it('sends guests to sign in', function () {
        $this->get('/checkout')->assertRedirect('/login');
        $this->post('/checkout')->assertRedirect('/login');
    });

    it('asks for a confirmed email first', function () {
        $this->actingAs(User::factory()->unverified()->create())->get('/checkout')
            ->assertRedirect(route('verification.notice'));
    });

    it('sends an empty basket back to the basket', function () {
        $this->actingAs(User::factory()->create())->get('/checkout')
            ->assertRedirect('/basket')
            ->assertInertiaFlash('toast.type', 'info');
    });

    it('lets every role buy from other stores', function (Closure $who) {
        $user = $who();
        $address = Address::factory()->for($user)->default()->create();
        fillBasket($user, [[forSale(), 1]]);

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($user)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.orders.show', Order::sole()->number));

        expect($user->orders()->count())->toBe(1);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'vendor (another store)' => [fn () => Store::factory()->approved()->withShippingFee()->create()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);
});

describe('the checkout page', function () {
    it('shows the order by stall, the shopper’s own addresses and a fingerprint', function () {
        [$user, $address] = shopperWithBasket();
        Address::factory()->create(); // someone else's

        $this->actingAs($user)->get('/checkout')->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Checkout')
            ->has('groups', 2)
            ->where('groups.0.store.name', 'Kape Bukid')
            ->where('groups.0.subtotal_cents', 84000)
            ->where('groups.0.shipping_cents', 15000)
            ->where('groups.1.shipping_cents', 0)
            ->where('totals.total_cents', 84000 + 15000 + 65000)
            ->has('addresses', 1)
            ->where('addresses.0.id', $address->id)
            ->where('fingerprint', fn (string $f) => strlen($f) === 64)
            ->where('meta.robots', 'noindex, follow'));
    });

    it('comes back to checkout after adding an address from it', function () {
        [$user] = shopperWithBasket();

        $this->actingAs($user)->get('/account/addresses/new?return=checkout')
            ->assertInertia(fn (Assert $page) => $page->where('fromCheckout', true));
        $this->actingAs($user)->post('/account/addresses', [
            'recipient_name' => 'Lia Mendoza', 'phone' => '09171234567', 'street' => '1 Mabini St',
            'barangay' => 'Poblacion', 'city' => 'Baguio', 'province' => 'Benguet', 'region' => 'CAR',
            'postal_code' => '2600', 'label' => '', 'is_default' => false,
        ])->assertRedirect('/checkout');
    });
});

describe('placing the order', function () {
    it('splits the order by store, copies what was bought, takes the stock and empties the basket', function () {
        [$user, $address, $beans, $mug] = shopperWithBasket();

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($user)])
            ->assertRedirect(route('account.orders.show', Order::sole()->number))
            ->assertSessionHas('order_placed', true);

        $order = $user->orders()->with('subOrders.items', 'subOrders.store')->sole();
        expect($order->number)->toMatch('/^GI-\d{6}-[A-Z2-9]{4}$/')
            ->and($order->payment_method)->toBe(PaymentMethod::CashOnDelivery)
            ->and($order->items_cents)->toBe(84000 + 65000)
            ->and($order->shipping_cents)->toBe(15000)
            ->and($order->total_cents)->toBe(164000)
            ->and($order->recipient_name)->toBe($address->recipient_name)
            ->and($order->street)->toBe($address->street)
            ->and($order->region)->toBe($address->region);

        expect($order->subOrders)->toHaveCount(2);
        [$first, $second] = $order->subOrders;
        expect($first->store->name)->toBe('Kape Bukid')
            ->and($first->number)->toBe($order->number.'-1')
            ->and($first->status)->toBe(SubOrderStatus::Pending)
            ->and($first->total_cents)->toBe(84000 + 15000)
            ->and($second->number)->toBe($order->number.'-2')
            ->and($second->shipping_cents)->toBe(0);

        $item = $first->items->sole();
        expect($item->product_name)->toBe('Benguet beans')
            ->and($item->sku)->toBe('KB-BEAN')
            ->and($item->unit_price_cents)->toBe(42000)
            ->and($item->quantity)->toBe(2)
            ->and($item->line_cents)->toBe(84000);

        expect($beans->fresh()->stock)->toBe(3)
            ->and($mug->fresh()->stock)->toBe(4)
            ->and($user->cart->items()->count())->toBe(0);
        $this->actingAs($user)->get('/')->assertInertia(fn (Assert $page) => $page->where('basket.count', 0));
    });

    it('keeps the copy when the address or product changes later', function () {
        [$user, $address, $beans] = shopperWithBasket();
        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($user)]);

        $address->update(['street' => 'Somewhere else']);
        $beans->update(['name' => 'Renamed', 'price_cents' => 1]);
        $beans->delete();

        $order = $user->orders()->with('subOrders.items')->sole();
        $item = $order->subOrders->first()->items->sole();
        expect($order->street)->not->toBe('Somewhere else')
            ->and($item->product_id)->toBeNull()
            ->and($item->product_name)->toBe('Benguet beans')
            ->and($item->unit_price_cents)->toBe(42000);
    });

    it('stops, saves nothing and says why when something changed', function (Closure $change, string $message, bool $emptied = false) {
        [$user, $address, $beans, $mug] = shopperWithBasket();
        $fingerprint = reviewed($user);
        $change($beans, $user);

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['basket' => $message]);

        expect(Order::count())->toBe(0)
            ->and($mug->fresh()->stock)->toBe(5)
            ->and($user->cart->items()->count())->toBe($emptied ? 0 : 2);
    })->with([
        'price went up' => [fn (Product $p) => $p->update(['price_cents' => 45000]), 'A price or shipping fee changed since you looked. Check the new totals, then place your order.'],
        'shipping changed' => [fn (Product $p) => $p->store->forceFill(['shipping_fee_cents' => 20000])->save(), 'A price or shipping fee changed since you looked. Check the new totals, then place your order.'],
        'sold out' => [fn (Product $p) => $p->update(['stock' => 0]), 'Benguet beans just sold out. Remove it from your basket to place your order.'],
        'fewer left' => [fn (Product $p) => $p->update(['stock' => 1]), 'Only 1 Benguet beans left now. Check your order again.'],
        'unpublished' => [fn (Product $p) => $p->forceFill(['status' => 'draft'])->save(), 'Benguet beans can’t be bought any more. Remove it from your basket to place your order.'],
        'store suspended' => [fn (Product $p) => $p->store->forceFill(['status' => 'suspended'])->save(), 'Benguet beans can’t be bought any more. Remove it from your basket to place your order.'],
        'basket emptied elsewhere' => [fn (Product $p, User $u) => $u->cart->items()->delete(), 'Your basket is empty, so there’s nothing to order.', true],
    ]);

    it('never sells a seller their own products', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();
        $seller = $store->user;
        $address = Address::factory()->for($seller)->default()->create();
        $own = forSale(['name' => 'Own mug'], $store);
        fillBasket($seller, [[$own, 1]]); // slipped in, e.g. before the store was approved

        $this->actingAs($seller)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($seller)])
            ->assertSessionHasErrors(['basket' => 'Own mug can’t be bought any more. Remove it from your basket to place your order.']);

        expect(Order::count())->toBe(0)->and($own->fresh()->stock)->toBe(5);
    });

    it('refuses someone else’s address', function () {
        [$user] = shopperWithBasket();
        $theirs = Address::factory()->create();

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $theirs->id, 'fingerprint' => reviewed($user)])
            ->assertForbidden();
        expect(Order::count())->toBe(0);
    });

    it('explains a missing address or review', function () {
        [$user] = shopperWithBasket();

        $this->actingAs($user)->post('/checkout', [])->assertSessionHasErrors([
            'address_id' => 'Choose where we should deliver.',
            'fingerprint' => 'Your order changed. Check it again, then place it.',
            'payment_method' => 'Choose how you’ll pay.',
        ]);
    });

    it('needs the human check when Turnstile is on', function (bool $passes) {
        config(['services.turnstile.enabled' => true, 'services.turnstile.secret_key' => 'secret']);
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => $passes])]);
        [$user, $address] = shopperWithBasket();

        $response = $this->actingAs($user)->post('/checkout', [
            'payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($user), 'turnstile_token' => 'token',
        ]);

        $passes
            ? $response->assertSessionHasNoErrors()
            : $response->assertSessionHasErrors('turnstile_token');
        expect(Order::count())->toBe($passes ? 1 : 0);
    })->with(['passes' => true, 'fails' => false]);
});

describe('deleting an account with orders', function () {
    it('keeps a shopper’s orders, without the shopper', function () {
        [$user, $address] = shopperWithBasket();
        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($user)]);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $order = Order::sole();
        expect($order->user_id)->toBeNull()
            ->and($order->recipient_name)->toBe($address->recipient_name);
    });

    it('keeps a seller’s account while their store has orders', function () {
        [$buyer, $address, $beans] = shopperWithBasket();
        $this->actingAs($buyer)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => reviewed($buyer)]);
        $seller = $beans->store->user;

        $this->actingAs($seller)->get('/profile')
            ->assertInertia(fn (Assert $page) => $page->where('canDeleteAccount', false));
        $this->actingAs($seller)->delete('/profile', ['password' => 'password'])->assertForbidden();

        expect($seller->fresh())->not->toBeNull();
    });

    it('still lets a seller without orders delete their account', function () {
        $seller = Store::factory()->approved()->create()->user;

        $this->actingAs($seller)->get('/profile')
            ->assertInertia(fn (Assert $page) => $page->where('canDeleteAccount', true));
        $this->actingAs($seller)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        expect($seller->fresh())->toBeNull();
    });
});
