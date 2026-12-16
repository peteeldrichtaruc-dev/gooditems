<?php

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\Legal;
use Inertia\Testing\AssertableInertia as Assert;

/*
| A stall can turn Cash on Delivery off. Its items are then online-only,
| alongside the owing limit, through one rule: Store::takesCashOnDelivery().
*/

/** The store profile form as the seller sends it. */
function codProfile(Store $store, array $overrides = []): array
{
    return [
        ...$store->only(['name', 'tagline', 'description', 'contact_email', 'contact_phone',
            'address_street', 'address_barangay', 'address_city', 'address_province',
            'address_region', 'address_postal_code']),
        'shipping_fee' => '120',
        ...$overrides,
    ];
}

/** A shopper with an item from an online-only stall and one from a stall taking cash. */
function codChoiceBasket(): array
{
    $online = Store::factory()->approved()->withShippingFee(10000)->create(['name' => 'Kape Bukid', 'accepts_cod' => false]);
    $cash = Store::factory()->approved()->withShippingFee(10000)->create(['name' => 'Luwad Studio']);
    $beans = Product::factory()->for($online)->published()->create(['stock' => 5, 'price_cents' => 42000]);
    $mug = Product::factory()->for($cash)->published()->create(['stock' => 5, 'price_cents' => 65000]);
    $user = User::factory()->create();
    $address = Address::factory()->for($user)->default()->create();

    return [$user, $address, $online, $cash, $beans, $mug];
}

/** @param list<Product> $products */
function codChoiceCart(User $user, array $products): string
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id]);
    $cart->items()->delete();
    foreach ($products as $product) {
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    }

    $fingerprint = '';
    test()->actingAs($user)->get('/checkout')->assertInertia(function (Assert $page) use (&$fingerprint) {
        $fingerprint = $page->toArray()['props']['fingerprint'];
    });

    return $fingerprint;
}

describe('the setting', function () {
    it('starts on for every stall', function () {
        $store = Store::factory()->approved()->create();

        expect($store->accepts_cod)->toBeTrue()->and($store->takesCashOnDelivery())->toBeTrue();
        expect($store->fresh()->accepts_cod)->toBeTrue();
    });

    it('is shown on the store profile and saved with it', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();

        $this->actingAs($store->user)->get(route('vendor.store.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.accepts_cod', true)
                ->where('payment.limit_blocked', false));

        $this->actingAs($store->user)->put(route('vendor.store.update'), codProfile($store, ['accepts_cod' => '0']))
            ->assertRedirect(route('vendor.store.edit'))->assertSessionHasNoErrors();
        expect($store->fresh()->accepts_cod)->toBeFalse();

        $this->actingAs($store->user)->put(route('vendor.store.update'), codProfile($store, ['accepts_cod' => '1']));
        expect($store->fresh()->accepts_cod)->toBeTrue();
    });

    it('keeps the current setting when the form leaves it out', function () {
        $store = Store::factory()->approved()->withShippingFee()->create(['accepts_cod' => false]);

        $this->actingAs($store->user)->put(route('vendor.store.update'), codProfile($store))->assertSessionHasNoErrors();

        expect($store->fresh()->accepts_cod)->toBeFalse();
    });

    it('takes only yes or no', function () {
        $store = Store::factory()->approved()->withShippingFee()->create();

        $this->actingAs($store->user)->put(route('vendor.store.update'), codProfile($store, ['accepts_cod' => 'maybe']))
            ->assertSessionHasErrors('accepts_cod');
    });

    it('changes only the seller’s own store', function () {
        $mine = Store::factory()->approved()->withShippingFee()->create();
        $theirs = Store::factory()->approved()->withShippingFee()->create();

        $this->actingAs($mine->user)->put(route('vendor.store.update'), codProfile($mine, ['accepts_cod' => '0']));

        expect($mine->fresh()->accepts_cod)->toBeFalse()->and($theirs->fresh()->accepts_cod)->toBeTrue();
    });

    it('can’t be changed by anyone without an approved store', function (string $who) {
        $user = match ($who) {
            'customer' => User::factory()->create(),
            'pending store' => Store::factory()->create()->user,
            'admin' => User::factory()->admin()->create(),
        };

        $this->actingAs($user)->put(route('vendor.store.update'), ['accepts_cod' => '0'])->assertForbidden();
    })->with(['customer', 'pending store', 'admin']);

    it('tells a stall that’s over the limit why shoppers still can’t pay cash', function () {
        $store = owingStore(250000);

        $this->actingAs($store->user)->get(route('vendor.store.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.accepts_cod', true)
                ->where('payment.limit_blocked', true));
    });
});

describe('checkout', function () {
    it('takes Cash on Delivery from the other stalls only', function () {
        [$user, , , , $beans, $mug] = codChoiceBasket();
        codChoiceCart($user, [$beans, $mug]);

        $this->actingAs($user)->get('/checkout')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cod_blocked', ['Kape Bukid'])
                ->where('groups.0.cod', false)
                ->where('groups.1.cod', true));
    });

    it('refuses a Cash on Delivery order with the stall’s items when it’s placed', function () {
        [$user, $address, , , $beans, $mug] = codChoiceBasket();
        $fingerprint = codChoiceCart($user, [$beans, $mug]);

        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors(['basket' => 'Cash on Delivery isn’t available for Kape Bukid’s items right now. Pay online, or remove them from your basket to pay the rest by Cash on Delivery.']);

        expect(Order::count())->toBe(0)->and($beans->fresh()->stock)->toBe(5);
    });

    it('checks again at placing, if the stall turns it off after the shopper looked', function () {
        [$user, $address, $online, , , $mug] = codChoiceBasket();
        $online->forceFill(['accepts_cod' => true])->save();
        $beans = Product::factory()->for($online)->published()->create(['stock' => 5]);
        $fingerprint = codChoiceCart($user, [$beans]);

        $online->forceFill(['accepts_cod' => false])->save();

        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('basket');
        expect(Order::count())->toBe(0);
    });

    it('still places Cash on Delivery orders from the other stall', function () {
        [$user, $address, , , , $mug] = codChoiceBasket();
        $fingerprint = codChoiceCart($user, [$mug]);

        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
            ->assertSessionHasNoErrors();

        expect(Order::sole()->payment_method)->toBe(PaymentMethod::CashOnDelivery);
    });

    it('leaves orders already placed as they were', function () {
        [$user, $address, $online, , $beans] = codChoiceBasket();
        $online->forceFill(['accepts_cod' => true])->save();
        $fingerprint = codChoiceCart($user, [$beans]);
        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint]);
        $order = Order::sole();

        $this->actingAs($online->user)->put(route('vendor.store.update'), codProfile($online->fresh(), ['accepts_cod' => '0']));

        expect($order->fresh()->payment_method)->toBe(PaymentMethod::CashOnDelivery)
            ->and($order->subOrders()->sole()->status->value)->toBe('pending');
    });
});

describe('what shoppers see before checkout', function () {
    it('labels the product and store pages', function (Closure $store, bool $cod) {
        $store = $store();
        $product = Product::factory()->for($store)->published()->create();

        $this->get(route('products.show', $product->slug))
            ->assertInertia(fn (Assert $page) => $page->where('product.store.cod', $cod));
        $this->get(route('stores.show', $store->slug))
            ->assertInertia(fn (Assert $page) => $page->where('store.cod', $cod));
    })->with([
        'takes cash' => [fn () => Store::factory()->approved()->withShippingFee()->create(), true],
        'turned off' => [fn () => Store::factory()->approved()->withShippingFee()->create(['accepts_cod' => false]), false],
        'over the limit' => [fn () => owingStore(250000), false],
    ]);
});

it('is in the Seller Agreement', function () {
    expect(Legal::version('seller-terms'))->toBe('2026-12-16.4')
        ->and(Legal::document('seller-terms')['html'])->toContain('you can turn it off in your store profile');
});
