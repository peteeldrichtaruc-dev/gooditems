<?php

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use App\Support\OnlinePaymentMethods;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 7, step 1: choosing to pay online at checkout, the PayMongo checkout
| session, the order waiting for payment, and stalls not seeing it yet.
*/

const PAYMONGO_SESSIONS = 'https://api.paymongo.com/v1/checkout_sessions';
const PAYMONGO_PAGE = 'https://checkout.paymongo.com/cs_test_123#abc';

beforeEach(function () {
    config(['services.paymongo.secret_key' => 'sk_test_fake', 'services.paymongo.payment_window' => 30]);
});

function fakePayMongo(int $status = 200): void
{
    Http::fake([PAYMONGO_SESSIONS => Http::response($status === 200
        ? ['data' => ['id' => 'cs_test_123', 'type' => 'checkout_session', 'attributes' => ['checkout_url' => PAYMONGO_PAGE, 'status' => 'active']]]
        : ['errors' => [['code' => 'server_error']]], $status)]);
}

/** A shopper with a basket from two stalls (one charges shipping). @return array{User, Address, Product, Product} */
function onlineShopper(): array
{
    $user = User::factory()->create();
    $address = Address::factory()->for($user)->default()->create();
    $kape = Store::factory()->approved()->withShippingFee(15000)->create(['name' => 'Kape Bukid']);
    $luwad = Store::factory()->approved()->withShippingFee(0)->create(['name' => 'Luwad Studio']);
    $beans = Product::factory()->for($kape)->published()->create(['name' => 'Benguet beans', 'price_cents' => 42000, 'stock' => 5]);
    $mug = Product::factory()->for($luwad)->published()->create(['name' => 'Ash mug', 'price_cents' => 65000, 'stock' => 5]);
    $cart = Cart::firstOrCreate(['user_id' => $user->id]);
    $cart->items()->create(['product_id' => $beans->id, 'quantity' => 2]);
    $cart->items()->create(['product_id' => $mug->id, 'quantity' => 1]);

    return [$user, $address, $beans, $mug];
}

function payOnline(User $user, Address $address): TestResponse
{
    $fingerprint = null;
    test()->actingAs($user)->get('/checkout')->assertInertia(function (Assert $page) use (&$fingerprint) {
        $fingerprint = $page->toArray()['props']['fingerprint'];
    });

    return test()->actingAs($user)
        ->withHeaders(['X-Inertia' => 'true'])
        ->post('/checkout', ['payment_method' => 'online', 'address_id' => $address->id, 'fingerprint' => $fingerprint]);
}

/** An online order waiting for payment, straight into the database. */
function unpaidOnlineOrder(?User $user = null, array $attributes = []): Order
{
    $store = Store::factory()->approved()->withShippingFee(10000)->create();
    $product = Product::factory()->for($store)->published()->create(['stock' => 4, 'price_cents' => 50000]);

    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => ($user ?? User::factory()->create())->id,
        'payment_method' => PaymentMethod::Online,
        'payment_status' => PaymentStatus::Unpaid,
        'payment_expires_at' => now()->addMinutes(20),
        'items_cents' => 50000, 'shipping_cents' => 10000, 'total_cents' => 60000,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
        ...$attributes,
    ])->save();
    $sub = $order->subOrders()->create([
        'number' => $order->number.'-1', 'store_id' => $store->id, 'status' => SubOrderStatus::Pending,
        'items_cents' => 50000, 'shipping_cents' => 10000, 'total_cents' => 60000,
    ]);
    $sub->items()->create([
        'product_id' => $product->id, 'product_name' => $product->name, 'sku' => null,
        'unit_price_cents' => 50000, 'quantity' => 1, 'line_cents' => 50000,
    ]);

    return $order;
}

describe('choosing to pay online', function () {
    it('offers online payment only when PayMongo is set up', function (?string $key, bool $offered) {
        config(['services.paymongo.secret_key' => $key]);
        [$user] = onlineShopper();

        $this->actingAs($user)->get('/checkout')->assertInertia(fn (Assert $page) => $page
            ->where('onlinePayments', $offered)
            ->where('paymentWindow', 30));
    })->with(['set up' => ['sk_test_fake', true], 'not set up' => [null, false]]);

    it('refuses online payment when PayMongo isn’t set up, and saves nothing', function () {
        config(['services.paymongo.secret_key' => null]);
        Http::fake();
        [$user, $address] = onlineShopper();

        // Checked on the POST's own response: a follow-up GET would use the flashed
        // error up (it only seemed to survive locally, where an asset-version
        // mismatch made Inertia keep the flash for one more request).
        payOnline($user, $address)
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['payment_method' => 'Online payment isn’t available right now. Choose Cash on Delivery.']);
        expect(Order::count())->toBe(0);
        Http::assertNothingSent();
    });

    it('needs a payment method it knows', function () {
        [$user, $address] = onlineShopper();

        $this->actingAs($user)->post('/checkout', ['payment_method' => 'bitcoin', 'address_id' => $address->id, 'fingerprint' => str_repeat('a', 64)])
            ->assertSessionHasErrors(['payment_method' => 'Choose how you’ll pay.']);
    });
});

describe('placing an online order', function () {
    it('holds the order and sends the shopper to PayMongo', function () {
        Notification::fake();
        fakePayMongo();
        [$user, $address, $beans, $mug] = onlineShopper();

        payOnline($user, $address)
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', PAYMONGO_PAGE);

        $order = Order::with('payment', 'subOrders')->sole();
        expect($order->payment_method)->toBe(PaymentMethod::Online)
            ->and($order->payment_status)->toBe(PaymentStatus::Unpaid)
            ->and($order->payment_expires_at->diffInMinutes(now(), true))->toBeGreaterThan(29)->toBeLessThanOrEqual(30)
            ->and($order->total_cents)->toBe(42000 * 2 + 15000 + 65000)
            ->and($order->subOrders)->toHaveCount(2)
            ->and($order->payment->checkout_session_id)->toBe('cs_test_123')
            ->and($order->payment->checkout_url)->toBe(PAYMONGO_PAGE)
            ->and($order->payment->amount_cents)->toBe($order->total_cents)
            ->and($order->payment->status)->toBe(PaymentStatus::Unpaid);

        // The items are held and the basket is emptied.
        expect($beans->fresh()->stock)->toBe(3)->and($mug->fresh()->stock)->toBe(4)
            ->and($user->cart->items()->count())->toBe(0);

        // Nobody is told until the payment is confirmed.
        Notification::assertNotSentTo($user, OrderPlaced::class);
        Notification::assertNothingSentTo($beans->store->user);
        Notification::assertNothingSentTo($mug->store->user);
    });

    it('asks PayMongo for the order’s items and shipping, adding up to the total', function () {
        fakePayMongo();
        [$user, $address] = onlineShopper();

        payOnline($user, $address);
        $order = Order::sole();

        Http::assertSent(function (HttpRequest $request) use ($order) {
            $attributes = $request['data']['attributes'];
            $sum = collect($attributes['line_items'])->sum(fn (array $line) => $line['amount'] * $line['quantity']);

            return $request->url() === PAYMONGO_SESSIONS
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_fake:'))
                && $sum === $order->total_cents
                && collect($attributes['line_items'])->pluck('name')->all() === ['Benguet beans', 'Shipping from Kape Bukid', 'Ash mug']
                && $attributes['payment_method_types'] === ['gcash', 'paymaya', 'card']
                && $attributes['reference_number'] === $order->number
                && $attributes['success_url'] === route('account.orders.show', $order).'?payment=done'
                && $attributes['cancel_url'] === route('account.orders.show', $order).'?payment=cancelled';
        });
    });

    it('keeps the order when PayMongo can’t be reached, so the shopper can try again', function () {
        fakePayMongo(500);
        [$user, $address] = onlineShopper();

        $order = null;
        $response = payOnline($user, $address);
        $order = Order::sole();

        $response->assertRedirect(route('account.orders.show', $order))
            ->assertInertiaFlash('toast.type', 'error');
        expect($order->payment)->toBeNull()
            ->and($order->payment_status)->toBe(PaymentStatus::Unpaid);
    });

    it('still places Cash on Delivery orders as before', function () {
        Notification::fake();
        Http::fake();
        [$user, $address] = onlineShopper();
        $fingerprint = null;
        $this->actingAs($user)->get('/checkout')->assertInertia(function (Assert $page) use (&$fingerprint) {
            $fingerprint = $page->toArray()['props']['fingerprint'];
        });

        $this->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
            ->assertRedirect();

        $order = Order::sole();
        expect($order->payment_method)->toBe(PaymentMethod::CashOnDelivery)
            ->and($order->payment_expires_at)->toBeNull();
        Notification::assertSentTo($user, OrderPlaced::class);
        Notification::assertSentTimes(NewOrderReceived::class, 2);
        Http::assertNothingSent();
    });
});

describe('the order while it waits for payment', function () {
    it('shows the shopper it isn’t paid yet, with Pay now', function () {
        $order = unpaidOnlineOrder();

        $this->actingAs($order->user)->get(route('account.orders.show', $order).'?payment=cancelled')
            ->assertInertia(fn (Assert $page) => $page
                ->where('returnedFrom', 'cancelled')
                ->where('order.payment_method', 'online')
                ->where('order.payment_status', 'unpaid')
                ->where('order.awaiting_payment', true)
                ->where('order.can_pay', true)
                ->where('order.payment', 'Online payment, not paid yet')
                ->where('order.payment_expires_at', $order->payment_expires_at->toIso8601String())
                ->where('order.sub_orders.0.status_label', 'Waiting for payment'));

        $this->get(route('account.orders.index'))
            ->assertInertia(fn (Assert $page) => $page->where('orders.data.0.stalls.0.status_label', 'Waiting for payment'));
    });

    it('ignores anything else in the return address', function () {
        $order = unpaidOnlineOrder();

        $this->actingAs($order->user)->get(route('account.orders.show', $order).'?payment=paid')
            ->assertInertia(fn (Assert $page) => $page->where('returnedFrom', null)->where('order.awaiting_payment', true));
    });

    it('shows a paid online order as paid, with the method used', function () {
        $order = unpaidOnlineOrder(attributes: ['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);
        $order->payment()->create(['amount_cents' => 60000, 'status' => PaymentStatus::Paid, 'method' => 'gcash', 'paid_at' => now()]);

        $this->actingAs($order->user)->get(route('account.orders.show', $order).'?payment=done')
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.awaiting_payment', false)
                ->where('order.can_pay', false)
                ->where('order.payment', 'Paid with GCash')
                ->where('order.sub_orders.0.status_label', 'Waiting for the stall'));
    });

    it('keeps it from the stalls until it’s paid', function () {
        $order = unpaidOnlineOrder();
        $parcel = $order->subOrders()->sole();
        $seller = $parcel->store->user;

        $this->actingAs($seller)->get('/vendor/orders')
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0)->where('counts.all', 0));
        $this->get(route('vendor.orders.show', $parcel))->assertForbidden();
        $this->post(route('vendor.orders.pack', $parcel))->assertForbidden();
        $this->get('/vendor')->assertInertia(fn (Assert $page) => $page->where('vendorCounts.newOrders', 0));

        $order->forceFill(['payment_status' => PaymentStatus::Paid])->save();

        $this->get('/vendor/orders')->assertInertia(fn (Assert $page) => $page->has('orders.data', 1));
        $this->get(route('vendor.orders.show', $parcel))->assertOk();
        $this->get('/vendor')->assertInertia(fn (Assert $page) => $page->where('vendorCounts.newOrders', 1));
    });

    it('leaves unpaid online orders out of “Popular”', function () {
        $order = unpaidOnlineOrder();
        $waiting = $order->subOrders()->sole()->items()->sole()->product;
        $waiting->forceFill(['published_at' => now()->subYears(2)])->save();
        $newer = Product::factory()->for(Store::factory()->approved()->withShippingFee())->published()->create(['published_at' => now()->subYear()]);

        // Counted, the waiting order would put the older product first.
        $this->get('/products?sort=popular')->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.slug', $newer->slug)
            ->where('products.data.1.slug', $waiting->slug));
    });

    it('lets staff see it, marked as not paid yet', function () {
        $order = unpaidOnlineOrder();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.payment_label', 'Online payment, not paid yet'));
    });
});

describe('Pay now', function () {
    it('goes back to the open PayMongo checkout without opening another', function () {
        Http::fake();
        $order = unpaidOnlineOrder();
        $order->payment()->create(['checkout_session_id' => 'cs_open', 'checkout_url' => PAYMONGO_PAGE, 'amount_cents' => 60000]);

        $this->actingAs($order->user)->withHeaders(['X-Inertia' => 'true'])
            ->post(route('account.orders.pay', $order))
            ->assertStatus(409)->assertHeader('X-Inertia-Location', PAYMONGO_PAGE);
        Http::assertNothingSent();
    });

    it('opens a checkout when the order has none yet', function () {
        fakePayMongo();
        $order = unpaidOnlineOrder();

        $this->actingAs($order->user)->withHeaders(['X-Inertia' => 'true'])
            ->post(route('account.orders.pay', $order))
            ->assertHeader('X-Inertia-Location', PAYMONGO_PAGE);
        expect($order->payment()->sole()->checkout_session_id)->toBe('cs_test_123');
    });

    it('says so when PayMongo can’t be reached', function () {
        fakePayMongo(503);
        $order = unpaidOnlineOrder();

        $this->actingAs($order->user)->from(route('account.orders.show', $order))
            ->post(route('account.orders.pay', $order))
            ->assertRedirect(route('account.orders.show', $order))
            ->assertInertiaFlash('toast.type', 'error');
    });

    it('is only for the shopper’s own open online order', function (Closure $make, Closure $who) {
        Http::fake();
        $order = $make();

        $this->actingAs($who($order))->post(route('account.orders.pay', $order))->assertForbidden();
        Http::assertNothingSent();
    })->with([
        'someone else’s order' => [fn () => unpaidOnlineOrder(), fn () => User::factory()->create()],
        'staff' => [fn () => unpaidOnlineOrder(), fn () => User::factory()->admin()->create()],
        'already paid' => [fn () => unpaidOnlineOrder(attributes: ['payment_status' => PaymentStatus::Paid]), fn (Order $o) => $o->user],
        'time ran out' => [fn () => unpaidOnlineOrder(attributes: ['payment_expires_at' => now()->subMinute()]), fn (Order $o) => $o->user],
        'not paid in time' => [fn () => unpaidOnlineOrder(attributes: ['payment_status' => PaymentStatus::Failed]), fn (Order $o) => $o->user],
        'Cash on Delivery' => [fn () => unpaidOnlineOrder(attributes: ['payment_method' => PaymentMethod::CashOnDelivery, 'payment_expires_at' => null]), fn (Order $o) => $o->user],
    ]);

    it('sends guests to sign in', function () {
        $order = unpaidOnlineOrder();

        $this->post(route('account.orders.pay', $order))->assertRedirect('/login');
    });
});

describe('the online methods offered (PAYMONGO_METHODS)', function () {
    it('offers GCash, Maya and card when the setting is missing or empty', function (mixed $setting) {
        config(['services.paymongo.methods' => $setting]);

        expect(OnlinePaymentMethods::codes())->toBe(['gcash', 'paymaya', 'card'])
            ->and(OnlinePaymentMethods::summary())->toBe('GCash, Maya or card');
    })->with([
        'missing' => [null],
        'empty' => [''],
        'only commas and spaces' => [' , ,'],
    ]);

    it('tidies the list, keeps card last and names online banking once', function () {
        config(['services.paymongo.methods' => ' Card, GCASH ,qrph,dob, dob_ubp,gcash,grab_pay']);

        expect(OnlinePaymentMethods::codes())->toBe(['gcash', 'qrph', 'dob', 'dob_ubp', 'grab_pay', 'card'])
            ->and(OnlinePaymentMethods::labels())->toBe(['GCash', 'QR Ph', 'Online banking', 'GrabPay', 'Card'])
            ->and(OnlinePaymentMethods::summary())->toBe('GCash, QR Ph, Online banking, GrabPay or card');
    });

    it('reads naturally with one or two methods', function () {
        config(['services.paymongo.methods' => 'gcash']);
        expect(OnlinePaymentMethods::summary())->toBe('GCash');

        config(['services.paymongo.methods' => 'card,billease']);
        expect(OnlinePaymentMethods::summary())->toBe('BillEase or card');
    });

    it('drops unknown methods and logs them once', function () {
        Log::spy();
        config(['services.paymongo.methods' => 'gcash,bitcoin,card']);

        expect(OnlinePaymentMethods::codes())->toBe(['gcash', 'card']);
        OnlinePaymentMethods::codes();

        Log::shouldHaveReceived('warning')->once()
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'PAYMONGO_METHODS') && $context['ignored'] === ['bitcoin']);
    });

    it('falls back to the default when nothing in the list is valid', function () {
        Log::spy();
        config(['services.paymongo.methods' => 'bitcoin, venmo']);

        expect(OnlinePaymentMethods::codes())->toBe(['gcash', 'paymaya', 'card']);
        Log::shouldHaveReceived('warning')->once();
    });

    it('sends the configured methods to PayMongo', function () {
        config(['services.paymongo.methods' => 'gcash,grab_pay,qrph,card']);
        fakePayMongo();
        [$user, $address] = onlineShopper();

        payOnline($user, $address);

        Http::assertSent(fn (HttpRequest $request) => $request->url() === PAYMONGO_SESSIONS
            && $request['data']['attributes']['payment_method_types'] === ['gcash', 'grab_pay', 'qrph', 'card']);
    });

    it('names only the enabled methods at checkout and on the product page', function () {
        config(['services.paymongo.methods' => 'gcash,grab_pay,card']);
        [$user] = onlineShopper();
        $product = Product::query()->firstOrFail();

        $this->actingAs($user)->get('/checkout')
            ->assertInertia(fn (Assert $page) => $page
                ->where('onlinePayment.labels', ['GCash', 'GrabPay', 'Card'])
                ->where('onlinePayment.summary', 'GCash, GrabPay or card'));

        $this->get(route('products.show', $product))
            ->assertInertia(fn (Assert $page) => $page->where('onlinePayment.summary', 'GCash, GrabPay or card'));
    });

    it('names a payment by the method actually used', function () {
        expect(OnlinePaymentMethods::label('grab_pay'))->toBe('GrabPay')
            ->and(OnlinePaymentMethods::label('qrph'))->toBe('QR Ph')
            ->and(OnlinePaymentMethods::label('dob_ubp'))->toBe('Online banking')
            ->and(OnlinePaymentMethods::label('shopeepay'))->toBe('Shopeepay');
    });
});
