<?php

use App\Actions\Checkout\PlaceOrder;
use App\Enums\ModerationAction;
use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Cart;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\User;
use App\Support\Basket;
use App\Support\CodLimit;
use App\Support\Legal;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The most a store may owe Gooditems. At or over it, that store's items can't
| be paid by Cash on Delivery (other stalls in the basket are unaffected), until
| it pays what it owes back under the limit.
*/

/** A shopper whose basket holds one item from an owing stall and one from a stall that owes nothing. */
function limitBasket(int $owedCents): array
{
    $owing = owingStore($owedCents, Store::factory()->approved()->withShippingFee(10000)->create(['name' => 'Habi Lane']));
    $clear = Store::factory()->approved()->withShippingFee(10000)->create(['name' => 'Luwad Studio']);
    $runner = Product::factory()->for($owing)->published()->create(['stock' => 5, 'price_cents' => 129900]);
    $mug = Product::factory()->for($clear)->published()->create(['stock' => 5, 'price_cents' => 65000]);
    $user = User::factory()->create();
    $address = Address::factory()->for($user)->default()->create();

    return [$user, $address, $owing, $clear, $runner, $mug];
}

/** @param list<Product> $products */
function basketOf(User $user, array $products): void
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id]);
    $cart->items()->delete();
    foreach ($products as $product) {
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    }
}

function checkoutFingerprint(User $user): string
{
    $fingerprint = '';
    test()->actingAs($user)->get('/checkout')->assertOk()
        ->assertInertia(function (Assert $page) use (&$fingerprint) {
            $fingerprint = $page->toArray()['props']['fingerprint'];
        });

    return $fingerprint;
}

describe('the limit', function () {
    it('is ₱2,000 by default and counts only what is owed now', function () {
        expect(CodLimit::cents())->toBe(200000);
        expect(CodLimit::blocks(owingStore(199999)))->toBeFalse();
        expect(CodLimit::blocks(owingStore(200000)))->toBeTrue();
        expect(CodLimit::blocks(Store::factory()->approved()->create()))->toBeFalse();
    });

    it('follows the setting', function () {
        $store = owingStore(50000);
        Setting::put(CodLimit::SETTING, '50000');

        expect(CodLimit::blocks($store))->toBeTrue();
    });
});

describe('shoppers', function () {
    it('marks only the owing stall in the basket and at checkout', function () {
        [$user, , , , $runner, $mug] = limitBasket(250000);
        basketOf($user, [$runner, $mug]);

        $this->actingAs($user)->get('/basket')
            ->assertInertia(fn (Assert $page) => $page
                ->where('cod_blocked', ['Habi Lane'])
                ->where('groups.0.cod', false)
                ->where('groups.1.cod', true));

        $this->actingAs($user)->get('/checkout')
            ->assertInertia(fn (Assert $page) => $page->where('cod_blocked', ['Habi Lane']));
    });

    it('refuses Cash on Delivery for an order with the owing stall’s items', function () {
        [$user, $address, , , $runner, $mug] = limitBasket(250000);
        basketOf($user, [$runner, $mug]);

        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => checkoutFingerprint($user)])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['basket' => 'Cash on Delivery isn’t available for Habi Lane’s items right now. Pay online, or remove them from your basket to pay the rest by Cash on Delivery.']);

        expect(Order::where('user_id', $user->id)->count())->toBe(0)->and($runner->fresh()->stock)->toBe(5);
    });

    it('still takes the same basket paid online', function () {
        [$user, $address, , , $runner, $mug] = limitBasket(250000);
        basketOf($user, [$runner, $mug]);
        $fingerprint = checkoutFingerprint($user);

        $request = Request::create('/checkout');
        $request->setUserResolver(fn () => $user);
        $request->setLaravelSession(app('session.store'));
        $order = app(PlaceOrder::class)($user, Basket::for($request), $address, $fingerprint, PaymentMethod::Online);

        expect($order->payment_method)->toBe(PaymentMethod::Online)->and($order->subOrders)->toHaveCount(2);
    });

    it('leaves the other stalls on Cash on Delivery', function () {
        [$user, $address, , , , $mug] = limitBasket(250000);
        basketOf($user, [$mug]);

        $this->actingAs($user)->get('/checkout')
            ->assertInertia(fn (Assert $page) => $page->where('cod_blocked', [])->where('groups.0.cod', true));
        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => checkoutFingerprint($user)])
            ->assertSessionHasNoErrors();

        expect(Order::where('user_id', $user->id)->sole()->payment_method)->toBe(PaymentMethod::CashOnDelivery);
    });

    it('turns Cash on Delivery back on once the stall pays down under the limit', function () {
        [$user, $address, $owing, , $runner] = limitBasket(250000);
        basketOf($user, [$runner]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settlements.store', $owing), [
                'amount' => '500.01', 'method' => Settlement::GCASH, 'reference' => 'GC-1',
                'received_on' => now('Asia/Manila')->toDateString(),
            ])->assertSessionHasNoErrors();

        expect(CodLimit::blocks($owing))->toBeFalse();
        $this->actingAs($user)
            ->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => checkoutFingerprint($user)])
            ->assertSessionHasNoErrors();
        expect(Order::where('user_id', $user->id)->sole()->payment_method)->toBe(PaymentMethod::CashOnDelivery);
    });
});

describe('sellers', function () {
    it('see how close they are, and when Cash on Delivery is off', function (int $owed, bool $blocked) {
        $store = owingStore($owed);

        foreach (['vendor.dashboard', 'vendor.earnings.index'] as $route) {
            $this->actingAs($store->user)->get(route($route))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('codLimit.limit_cents', 200000)
                    ->where('codLimit.blocked', $blocked));
        }
    })->with(['under the limit' => [150000, false], 'at the limit' => [200000, true]]);

    it('read the limit in the Seller Agreement', function () {
        Setting::put(CodLimit::SETTING, '300000');

        expect(Legal::document('seller-terms')['html'])
            ->toContain('may owe Gooditems up to ₱3,000.00')
            ->toContain('settlement');
    });
});

describe('admins', function () {
    it('see the limit state on a store’s page', function () {
        $store = owingStore(250000);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.stores.show', $store))
            ->assertInertia(fn (Assert $page) => $page->where('money.cod_blocked', true)->where('money.limit_cents', 200000));
    });

    it('change the limit, logged', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.cod_limit'), ['limit' => '₱3,500'])
            ->assertSessionHasNoErrors();

        expect(CodLimit::cents())->toBe(350000);
        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::CodLimitChanged)
            ->and($log->reason)->toBe('From ₱2,000.00 to ₱3,500.00.');
    });

    it('check the amount', function (string $limit, string $message) {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.cod_limit'), ['limit' => $limit])
            ->assertSessionHasErrors(['limit' => $message]);
    })->with([
        'empty' => ['', 'Enter the most a store may owe, like 2,000.'],
        'not pesos' => ['lots', 'Enter an amount in pesos, like 2,000.'],
        'too low' => ['99', 'Set it to at least ₱100.'],
        'too high' => ['50001', 'Keep it at ₱50,000.00 or less.'],
    ]);

    it('is a setting moderators can’t change', function () {
        $this->actingAs(User::factory()->moderator()->create())
            ->put(route('admin.settings.cod_limit'), ['limit' => '500'])
            ->assertForbidden();
        expect(CodLimit::cents())->toBe(200000);
    });
});
