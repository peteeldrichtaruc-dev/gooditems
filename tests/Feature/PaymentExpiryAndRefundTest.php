<?php

use App\Actions\Orders\FulfilSubOrder;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Exceptions\PayMongoUnavailable;
use App\Jobs\SendRefund;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use App\Notifications\ParcelStatusChanged;
use App\Services\PayMongo;
use App\Support\PayMongoSignature;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 7, step 3: online orders not paid in time let their stock go, and
| money paid online goes back when a stall cancels or a payment comes late.
*/

const API = 'https://api.paymongo.com/v1';

beforeEach(function () {
    config([
        'services.paymongo.secret_key' => 'sk_test_fake',
        'services.paymongo.webhook_secret' => 'whsk_test',
        'services.paymongo.webhook_tolerance' => 300,
    ]);
    Notification::fake();
});

/**
 * An online order with one or more parcels (stock already taken), its
 * PayMongo checkout, and the products to check stock on.
 *
 * @return array{Order, array<int, Product>}
 */
function heldOrder(array $attributes = [], int $parcels = 1, bool $withCheckout = true): array
{
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => User::factory()->create()->id,
        'payment_method' => PaymentMethod::Online,
        'payment_status' => PaymentStatus::Unpaid,
        'payment_expires_at' => now()->subMinute(),
        'items_cents' => 100000 * $parcels, 'shipping_cents' => 10000 * $parcels, 'total_cents' => 110000 * $parcels,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
        ...$attributes,
    ])->save();

    $products = [];
    foreach (range(1, $parcels) as $i) {
        $store = Store::factory()->approved()->withShippingFee(10000)->create();
        $product = Product::factory()->for($store)->published()->create(['price_cents' => 50000, 'stock' => 3]);
        $sub = $order->subOrders()->create([
            'number' => "{$order->number}-{$i}", 'store_id' => $store->id, 'status' => SubOrderStatus::Pending,
            'items_cents' => 100000, 'shipping_cents' => 10000, 'total_cents' => 110000,
        ]);
        $sub->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'sku' => null,
            'unit_price_cents' => 50000, 'quantity' => 2, 'line_cents' => 100000,
        ]);
        $products[] = $product;
    }

    if ($withCheckout) {
        $paid = in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);
        $order->payment()->create([
            'checkout_session_id' => Payment::where('checkout_session_id', 'cs_held')->exists() ? 'cs_'.Str::random(10) : 'cs_held',
            'checkout_url' => 'https://checkout.paymongo.com/cs_held',
            'amount_cents' => $order->total_cents,
            'status' => $paid ? PaymentStatus::Paid : PaymentStatus::Unpaid,
            'provider_payment_id' => $paid ? 'pay_123' : null,
            'method' => $paid ? 'gcash' : null,
        ]);
    }

    return [$order->load('payment', 'subOrders'), $products];
}

/** The checkout session as PayMongo returns it. */
function sessionResponse(string $status, bool $paid, int $amount = 110000): array
{
    return ['data' => ['id' => 'cs_held', 'type' => 'checkout_session', 'attributes' => [
        'status' => $status,
        'payment_method_used' => $paid ? 'card' : null,
        'payments' => $paid ? [['id' => 'pay_late', 'attributes' => ['status' => 'paid', 'amount' => $amount]]] : [],
    ]]];
}

describe('expiring unpaid online orders', function () {
    it('closes the checkout, puts the stock back and cancels the parcels', function () {
        Http::fake([API.'/checkout_sessions/cs_held/expire' => Http::response(sessionResponse('expired', false))]);
        [$order, [$product]] = heldOrder();

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Expired 1')->assertSuccessful();

        $order->refresh()->load('payment', 'subOrders');
        expect($order->payment_status)->toBe(PaymentStatus::Failed)
            ->and($order->payment->status)->toBe(PaymentStatus::Failed)
            ->and($order->subOrders->sole()->status)->toBe(SubOrderStatus::Cancelled)
            ->and($order->subOrders->sole()->cancel_reason)->toBe('Not paid in time.')
            ->and($order->subOrders->sole()->cancelled_at)->not->toBeNull()
            ->and($product->fresh()->stock)->toBe(5);
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'POST' && $r->url() === API.'/checkout_sessions/cs_held/expire');
        Notification::assertNothingSent();
    });

    it('shows the shopper the order wasn’t paid in time', function () {
        Http::fake([API.'/checkout_sessions/cs_held/expire' => Http::response(sessionResponse('expired', false))]);
        [$order] = heldOrder();
        $this->artisan('orders:expire-unpaid');

        $this->actingAs($order->user)->get(route('account.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.payment_status', 'failed')
                ->where('order.awaiting_payment', false)
                ->where('order.can_pay', false)
                ->where('order.late_refund', false)
                ->where('order.sub_orders.0.status', 'cancelled'));
    });

    it('leaves alone orders still in time, paid, or Cash on Delivery', function () {
        Http::fake();
        heldOrder(['payment_expires_at' => now()->addMinutes(5)]);
        heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);
        heldOrder(['payment_method' => PaymentMethod::CashOnDelivery, 'payment_expires_at' => null], withCheckout: false);

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Expired 0')->assertSuccessful();

        expect(Order::where('payment_status', PaymentStatus::Failed)->count())->toBe(0);
        Http::assertNothingSent();
    });

    it('marks it paid instead when PayMongo says the payment went through', function () {
        Http::fake([
            API.'/checkout_sessions/cs_held/expire' => Http::response(['errors' => [['code' => 'resource_failed_state']]], 400),
            API.'/checkout_sessions/cs_held' => Http::response(sessionResponse('active', true)),
        ]);
        [$order, [$product]] = heldOrder();

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('found paid 1');

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
            ->and($order->payment->fresh()->method)->toBe('card')
            ->and($product->fresh()->stock)->toBe(3);
        Notification::assertSentTo($order->user, OrderPlaced::class);
        Notification::assertSentTimes(NewOrderReceived::class, 1);
    });

    it('waits while a payment is still in progress', function () {
        Http::fake([
            API.'/checkout_sessions/cs_held/expire' => Http::response(['errors' => [['code' => 'payment_in_progress']]], 400),
            API.'/checkout_sessions/cs_held' => Http::response(sessionResponse('active', false)),
        ]);
        [$order] = heldOrder();

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('left for later 1');

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
    });

    it('expires a checkout PayMongo had already closed', function () {
        Http::fake([
            API.'/checkout_sessions/cs_held/expire' => Http::response(['errors' => [['code' => 'already_expired']]], 400),
            API.'/checkout_sessions/cs_held' => Http::response(sessionResponse('expired', false)),
        ]);
        [$order] = heldOrder();

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Expired 1');
    });

    it('tries again next minute when PayMongo can’t be reached', function () {
        Http::fake([API.'/*' => Http::response('down', 503)]);
        [$order, [$product]] = heldOrder();

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('left for later 1');

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid)
            ->and($product->fresh()->stock)->toBe(3);
    });

    it('expires an order that never got a PayMongo checkout', function () {
        Http::fake();
        [$order] = heldOrder(withCheckout: false);

        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('Expired 1');

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Failed);
        Http::assertNothingSent();
    });

    it('runs every minute', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('orders:expire-unpaid')->assertSuccessful();
    });
});

describe('refunds when a stall cancels a parcel paid online', function () {
    function fakeRefunds(): void
    {
        Http::fake([API.'/refunds' => Http::sequence()
            ->push(['data' => ['id' => 'ref_1', 'attributes' => ['status' => 'pending']]])
            ->push(['data' => ['id' => 'ref_2', 'attributes' => ['status' => 'succeeded']]])]);
    }

    it('refunds that parcel’s amount and tells the shopper', function () {
        fakeRefunds();
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null], parcels: 2);
        [$first] = $order->subOrders;

        app(FulfilSubOrder::class)->cancel($first, 'Kiln cracked the plates.');

        Http::assertSent(fn (HttpRequest $r) => $r->url() === API.'/refunds'
            && $r['data']['attributes']['amount'] === 110000
            && $r['data']['attributes']['payment_id'] === 'pay_123'
            && $r['data']['attributes']['reason'] === 'others');
        $payment = $order->payment->fresh();
        expect($payment->refunded_cents)->toBe(110000)
            ->and($payment->status)->toBe(PaymentStatus::Paid)
            ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Paid)
            ->and(Refund::sole()->only('sub_order_id', 'status', 'provider_refund_id'))
            ->toBe(['sub_order_id' => $first->id, 'status' => 'processing', 'provider_refund_id' => 'ref_1']);

        Notification::assertSentTo($order->user, ParcelStatusChanged::class, fn (ParcelStatusChanged $n) => str_contains(
            implode(' ', $n->toMail($order->user)->introLines),
            'We’re refunding ₱1,100.00 for it to GCash. Refunds usually show within a few days. The rest of your order is still coming.',
        ));
    });

    it('marks the order refunded once every parcel is', function () {
        fakeRefunds();
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null], parcels: 2);

        foreach ($order->subOrders as $parcel) {
            app(FulfilSubOrder::class)->cancel($parcel, 'Sold out at the market.');
        }

        $order->refresh()->load('payment');
        expect($order->payment_status)->toBe(PaymentStatus::Refunded)
            ->and($order->payment->status)->toBe(PaymentStatus::Refunded)
            ->and($order->payment->refunded_cents)->toBe(220000)
            ->and($order->paymentLabel())->toBe('Refunded to GCash');

        $this->actingAs($order->user)->get(route('account.orders.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.payment', 'Refunded to GCash')
                ->where('order.refunded_cents', 220000)
                ->where('order.sub_orders.0.refunded', true));
    });

    it('cancels through the seller’s page the same way', function () {
        fakeRefunds();
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);
        $parcel = $order->subOrders->sole();

        $this->actingAs($parcel->store->user)
            ->post(route('vendor.orders.cancel', $parcel), ['reason' => 'The last one broke in the studio.'])
            ->assertRedirect();

        expect(Refund::sole()->amount_cents)->toBe(110000);
    });

    it('sends nothing back for Cash on Delivery', function () {
        Http::fake();
        [$order] = heldOrder(['payment_method' => PaymentMethod::CashOnDelivery, 'payment_status' => PaymentStatus::Unpaid, 'payment_expires_at' => null], withCheckout: false);

        app(FulfilSubOrder::class)->cancel($order->subOrders->sole(), 'Out of stock, sorry.');

        expect(Refund::count())->toBe(0);
        Http::assertNothingSent();
    });

    it('keeps the refund to send when PayMongo can’t be reached, and sends it once', function () {
        Queue::fake();
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);
        app(FulfilSubOrder::class)->cancel($order->subOrders->sole(), 'Out of stock, sorry.');
        $refund = Refund::sole();
        Queue::assertPushed(SendRefund::class);

        Http::fake([API.'/refunds' => Http::sequence()
            ->push('down', 503)
            ->push(['data' => ['id' => 'ref_9', 'attributes' => ['status' => 'pending']]])]);
        expect(fn () => (new SendRefund($refund))->handle(app(PayMongo::class)))->toThrow(PayMongoUnavailable::class);
        expect($refund->fresh()->status)->toBe('pending');

        // The retry works; a later retry does nothing.
        (new SendRefund($refund))->handle(app(PayMongo::class));
        (new SendRefund($refund))->handle(app(PayMongo::class));
        Http::assertSentCount(2); // the failed try and the one that worked
        expect($refund->fresh()->provider_refund_id)->toBe('ref_9');
    });

    it('stops and logs when PayMongo refuses the refund', function () {
        Http::fake([API.'/refunds' => Http::response(['errors' => [['code' => 'payment_not_refundable']]], 400)]);
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);

        app(FulfilSubOrder::class)->cancel($order->subOrders->sole(), 'Out of stock, sorry.');

        expect(Refund::sole()->status)->toBe('failed')
            ->and($order->payment->fresh()->refunded_cents)->toBe(0);
    });

    it('updates the refund when PayMongo reports on it', function () {
        fakeRefunds();
        [$order] = heldOrder(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null]);
        app(FulfilSubOrder::class)->cancel($order->subOrders->sole(), 'Out of stock, sorry.');

        $body = json_encode(['data' => ['id' => 'evt_refund_1', 'attributes' => [
            'type' => 'payment.refund.updated', 'livemode' => false,
            'data' => ['id' => 'ref_1', 'type' => 'refund', 'attributes' => ['status' => 'succeeded']],
        ]]]);
        $this->call('POST', '/webhooks/paymongo', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => PayMongoSignature::sign($body, 'whsk_test', time()),
        ], $body)->assertOk();

        expect(Refund::sole()->status)->toBe('succeeded');
    });
});
