<?php

use App\Enums\SubOrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 5, step 3: the confirmation, order emails, order history and "Popular".
*/

/** Place a real order through checkout for $user. @param array<int, array{0: Product, 1: int}> $lines */
function placeOrderFor(User $user, array $lines): Order
{
    $address = $user->addresses()->first() ?? Address::factory()->for($user)->default()->create();
    $cart = Cart::firstOrCreate(['user_id' => $user->id]);
    foreach ($lines as [$product, $quantity]) {
        $cart->items()->updateOrCreate(['product_id' => $product->id], ['quantity' => $quantity]);
    }

    $fingerprint = null;
    test()->actingAs($user)->get('/checkout')->assertInertia(function (Assert $page) use (&$fingerprint) {
        $fingerprint = $page->toArray()['props']['fingerprint'];
    });
    test()->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
        ->assertSessionHasNoErrors();

    return $user->orders()->firstOrFail();
}

function stallProduct(array $attributes = [], ?Store $store = null): Product
{
    return Product::factory()
        ->for($store ?? Store::factory()->approved()->withShippingFee(15000))
        ->published()
        ->create(['stock' => 50, ...$attributes]);
}

describe('the confirmation and order page', function () {
    it('lands on the order page, marked as just placed, once', function () {
        $user = User::factory()->create();
        $order = placeOrderFor($user, [[stallProduct(), 1]]);

        $this->actingAs($user)->withSession(['order_placed' => true])->get("/account/orders/{$order->number}")
            ->assertInertia(fn (Assert $page) => $page->component('Account/Orders/Show')->where('justPlaced', true));
        $this->actingAs($user)->get("/account/orders/{$order->number}")
            ->assertInertia(fn (Assert $page) => $page->where('justPlaced', false));
    });

    it('shows each stall’s parcel, status and amount, and the delivery copy', function () {
        $user = User::factory()->create(['email' => 'lia@example.com']);
        $mug = stallProduct(['name' => 'Ash mug', 'price_cents' => 65000]);
        $soap = stallProduct(['name' => 'Soap', 'price_cents' => 18500]);
        $order = placeOrderFor($user, [[$mug, 1], [$soap, 2]]);
        $address = $user->addresses()->first();

        $this->actingAs($user)->get("/account/orders/{$order->number}")->assertInertia(fn (Assert $page) => $page
            ->where('order.number', $order->number)
            ->where('order.payment', 'Cash on Delivery')
            ->where('order.email', 'lia@example.com')
            ->where('order.total_cents', 65000 + 37000 + 30000)
            ->where('order.delivery.recipient_name', $address->recipient_name)
            ->has('order.sub_orders', 2)
            ->where('order.sub_orders.0.number', "{$order->number}-1")
            ->where('order.sub_orders.0.status', 'pending')
            ->where('order.sub_orders.0.status_label', 'Waiting for the stall')
            ->where('order.sub_orders.0.total_cents', 65000 + 15000)
            ->where('order.sub_orders.1.items.0.quantity', 2)
            ->where('order.sub_orders.1.items.0.slug', $soap->slug));
    });

    it('stops linking a product that is no longer for sale, but keeps its copy', function () {
        $user = User::factory()->create();
        $mug = stallProduct(['name' => 'Ash mug']);
        $order = placeOrderFor($user, [[$mug, 1]]);
        $mug->forceFill(['status' => 'draft'])->save();

        $this->actingAs($user)->get("/account/orders/{$order->number}")->assertInertia(fn (Assert $page) => $page
            ->where('order.sub_orders.0.items.0.name', 'Ash mug')
            ->where('order.sub_orders.0.items.0.slug', null));
    });

    it('is private to the shopper who placed it, staff included', function (Closure $who) {
        $order = placeOrderFor(User::factory()->create(), [[stallProduct(), 1]]);

        $this->actingAs($who())->get("/account/orders/{$order->number}")->assertForbidden();
    })->with([
        'another customer' => [fn () => User::factory()->create()],
        'the seller' => [fn () => Store::first()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('sends guests to sign in and 404s unknown orders', function () {
        $this->get('/account/orders')->assertRedirect('/login');
        $this->get('/account/orders/GI-000000-AAAA')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/account/orders/GI-000000-AAAA')->assertNotFound();
    });
});

describe('order history', function () {
    it('lists the shopper’s orders, newest first, with each stall’s status', function () {
        $user = User::factory()->create();
        $first = placeOrderFor($user, [[stallProduct(), 1]]);
        $second = placeOrderFor($user, [[stallProduct(['name' => 'A']), 2], [stallProduct(['name' => 'B']), 1]]);
        $second->subOrders()->first()->update(['status' => SubOrderStatus::Shipped]);
        placeOrderFor(User::factory()->create(), [[stallProduct(), 1]]); // someone else's

        $this->actingAs($user)->get('/account/orders')->assertInertia(fn (Assert $page) => $page
            ->component('Account/Orders/Index')
            ->has('orders.data', 2)
            ->where('orders.data.0.number', $second->number)
            ->where('orders.data.0.item_count', 3)
            ->has('orders.data.0.stalls', 2)
            ->where('orders.data.0.stalls.0.status_label', 'On the way')
            ->where('orders.data.1.number', $first->number));
    });

    it('is empty for someone who hasn’t ordered', function (Closure $who) {
        $this->actingAs($who())->get('/account/orders')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'vendor' => [fn () => Store::factory()->approved()->create()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);
});

describe('order emails', function () {
    it('emails the shopper and each stall once the order is placed', function () {
        Notification::fake();
        $user = User::factory()->create();
        $luwad = Store::factory()->approved()->withShippingFee(15000)->create();
        $habi = Store::factory()->approved()->withShippingFee(0)->create();

        $order = placeOrderFor($user, [[stallProduct([], $luwad), 1], [stallProduct([], $habi), 1]]);

        Notification::assertSentTo($user, OrderPlaced::class, fn (OrderPlaced $n) => $n->order->is($order));
        Notification::assertSentTo($luwad->user, NewOrderReceived::class, fn (NewOrderReceived $n) => $n->subOrder->store_id === $luwad->id);
        Notification::assertSentTo($habi->user, NewOrderReceived::class, fn (NewOrderReceived $n) => $n->subOrder->store_id === $habi->id);
        Notification::assertCount(3);
    });

    it('sends nothing when the order doesn’t go through', function () {
        Notification::fake();
        $user = User::factory()->create();
        $mug = stallProduct();
        Address::factory()->for($user)->default()->create();
        Cart::firstOrCreate(['user_id' => $user->id])->items()->create(['product_id' => $mug->id, 'quantity' => 1]);

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'cod', 'address_id' => $user->addresses()->first()->id, 'fingerprint' => str_repeat('0', 64)])
            ->assertSessionHasErrors('basket');

        Notification::assertNothingSent();
    });

    it('tells the shopper what each parcel costs and where it goes', function () {
        $user = User::factory()->create(['name' => 'Lia']);
        $mug = stallProduct(['name' => 'Ash mug', 'price_cents' => 65000]);
        $order = placeOrderFor($user, [[$mug, 2]]);

        $message = (new OrderPlaced($order))->toMail($user);
        $mail = (string) $message->render();

        expect($message->subject)->toBe("Your order {$order->number} is placed");
        expect($mail)
            ->toContain('2 × Ash mug, ₱1,300.00')
            ->toContain('pay ₱1,450.00 on delivery')
            ->toContain($order->street)
            ->toContain(route('account.orders.show', $order->number));
    });

    it('tells the stall what to pack, where to ship and what to collect', function () {
        $user = User::factory()->create();
        $mug = stallProduct(['name' => 'Ash mug', 'price_cents' => 65000, 'sku' => 'LS-MUG']);
        $order = placeOrderFor($user, [[$mug, 1]]);
        $sub = $order->subOrders()->first();

        $message = (new NewOrderReceived($sub))->toMail($mug->store->user);
        $mail = (string) $message->render();

        expect($message->subject)->toBe("New order {$sub->number} for {$mug->store->name}");
        expect($mail)
            ->toContain('1 × Ash mug (LS-MUG)')
            ->toContain($order->recipient_name)
            ->toContain($order->street)
            ->toContain('₱800.00');
    });
});

describe('the Popular sort', function () {
    it('ranks by quantity ordered in the last 90 days, ignoring cancelled parcels', function () {
        $buyer = User::factory()->create();
        $steady = stallProduct(['name' => 'Steady', 'published_at' => now()->subMonth()]);
        $hit = stallProduct(['name' => 'Hit', 'published_at' => now()->subMonth()]);
        $cancelled = stallProduct(['name' => 'Cancelled', 'published_at' => now()->subMonth()]);
        $old = stallProduct(['name' => 'Old', 'published_at' => now()->subMonth()]);
        $new = stallProduct(['name' => 'New, unsold', 'published_at' => now()]);

        placeOrderFor($buyer, [[$steady, 2], [$hit, 5]]);
        $c = placeOrderFor(User::factory()->create(), [[$cancelled, 9]]);
        $c->subOrders()->update(['status' => SubOrderStatus::Cancelled]);
        $o = placeOrderFor(User::factory()->create(), [[$old, 9]]);
        $o->subOrders->first()->items()->update(['created_at' => now()->subDays(91)]);

        $this->get('/products?sort=popular')->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'popular')
            ->where('products.data.0.name', 'Hit')
            ->where('products.data.1.name', 'Steady')
            ->where('products.data.2.name', 'New, unsold'));
    });
});
