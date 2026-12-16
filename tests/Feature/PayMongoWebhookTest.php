<?php

use App\Console\Commands\SimulatePayMongoPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Notifications\LatePaymentRefunded;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use App\Notifications\ParcelStatusChanged;
use App\Support\PayMongoSignature;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 7, step 2: PayMongo's webhook marks online orders paid, releases them
| to the stalls and sends the order emails. Only signed events count.
*/

const WEBHOOK_SECRET = 'whsk_test_secret';

beforeEach(function () {
    config([
        'services.paymongo.secret_key' => 'sk_test_fake',
        'services.paymongo.webhook_secret' => WEBHOOK_SECRET,
        'services.paymongo.webhook_tolerance' => 300,
    ]);
    Notification::fake();
});

/** An online order with an open PayMongo checkout, waiting for payment. */
function waitingOrder(int $stalls = 1): Order
{
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => User::factory()->create()->id,
        'payment_method' => PaymentMethod::Online,
        'payment_status' => PaymentStatus::Unpaid,
        'payment_expires_at' => now()->addMinutes(20),
        'items_cents' => 50000 * $stalls, 'shipping_cents' => 10000 * $stalls, 'total_cents' => 60000 * $stalls,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
    ])->save();

    foreach (range(1, $stalls) as $i) {
        $store = Store::factory()->approved()->withShippingFee(10000)->create();
        $product = Product::factory()->for($store)->published()->create(['price_cents' => 50000]);
        $sub = $order->subOrders()->create([
            'number' => "{$order->number}-{$i}", 'store_id' => $store->id, 'status' => SubOrderStatus::Pending,
            'items_cents' => 50000, 'shipping_cents' => 10000, 'total_cents' => 60000,
        ]);
        $sub->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'sku' => null,
            'unit_price_cents' => 50000, 'quantity' => 1, 'line_cents' => 50000,
        ]);
    }

    $order->payment()->create([
        'checkout_session_id' => 'cs_'.Str::random(12),
        'checkout_url' => 'https://checkout.paymongo.com/x',
        'amount_cents' => $order->total_cents,
    ]);

    return $order->load('payment');
}

/** POST an event the way PayMongo does. */
function deliverEvent(array $event, ?string $signature = null): TestResponse
{
    $body = json_encode($event);

    return test()->call('POST', '/webhooks/paymongo', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_PAYMONGO_SIGNATURE' => $signature ?? PayMongoSignature::sign($body, WEBHOOK_SECRET, time()),
    ], $body);
}

describe('signatures', function () {
    it('refuses events that aren’t signed with our secret', function (Closure $signature) {
        $order = waitingOrder();
        $event = SimulatePayMongoPayment::paidEvent($order);

        deliverEvent($event, $signature(json_encode($event)))->assertUnauthorized();

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid)
            ->and(WebhookEvent::count())->toBe(0);
        Notification::assertNothingSent();
    })->with([
        'no signature' => [fn () => ''],
        'wrong secret' => [fn (string $body) => PayMongoSignature::sign($body, 'whsk_someone_else', time())],
        'old timestamp' => [fn (string $body) => PayMongoSignature::sign($body, WEBHOOK_SECRET, time() - 400)],
        'future timestamp' => [fn (string $body) => PayMongoSignature::sign($body, WEBHOOK_SECRET, time() + 400)],
        'signed for live, event is test' => [fn (string $body) => PayMongoSignature::sign($body, WEBHOOK_SECRET, time(), live: true)],
        'body changed after signing' => [fn (string $body) => PayMongoSignature::sign(str_replace('"paid"', '"pending"', $body), WEBHOOK_SECRET, time())],
        'garbage' => [fn () => 't=abc,te=def'],
    ]);

    it('refuses everything while no webhook secret is set', function () {
        config(['services.paymongo.webhook_secret' => null]);
        $order = waitingOrder();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertUnauthorized();
    });

    it('checks live events against the live signature', function () {
        $order = waitingOrder();
        $event = SimulatePayMongoPayment::paidEvent($order);
        $event['data']['attributes']['livemode'] = true;
        $body = json_encode($event);

        deliverEvent($event, PayMongoSignature::sign($body, WEBHOOK_SECRET, time(), live: true))->assertOk();
        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
    });

    it('needs no session or CSRF token', function () {
        $order = waitingOrder();

        // A plain request, as from PayMongo's servers.
        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk()->assertJson(['received' => true]);
    });
});

describe('a paid checkout', function () {
    it('marks the order paid and records how it was paid', function () {
        $order = waitingOrder();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order, 'paymaya'))->assertOk();

        $order->refresh()->load('payment');
        expect($order->payment_status)->toBe(PaymentStatus::Paid)
            ->and($order->payment_expires_at)->toBeNull()
            ->and($order->payment->status)->toBe(PaymentStatus::Paid)
            ->and($order->payment->method)->toBe('paymaya')
            ->and($order->payment->provider_payment_id)->toStartWith('pay_')
            ->and($order->payment->paid_at)->not->toBeNull()
            ->and($order->paymentLabel())->toBe('Paid with Maya');
    });

    it('sends the order emails to the shopper and each stall', function () {
        $order = waitingOrder(stalls: 2);

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();

        Notification::assertSentTo($order->user, OrderPlaced::class, function (OrderPlaced $n) use ($order) {
            $mail = $n->toMail($order->user);

            return $n->order->is($order)
                && str_contains(implode(' ', $mail->introLines), 'Paid with GCash, so there’s nothing to pay when the parcels arrive');
        });
        foreach ($order->subOrders()->with('store.user')->get() as $sub) {
            Notification::assertSentTo($sub->store->user, NewOrderReceived::class, function (NewOrderReceived $n) use ($sub) {
                return $n->subOrder->is($sub)
                    && str_contains(implode(' ', $n->toMail($sub->store->user)->introLines), 'Paid online: the courier collects nothing.');
            });
        }
    });

    it('lets the stalls see and pack it', function () {
        $order = waitingOrder();
        $parcel = $order->subOrders()->sole();
        $seller = $parcel->store->user;

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();

        $this->actingAs($seller)->get('/vendor/orders')
            ->assertInertia(fn (Assert $page) => $page->where('orders.data.0.number', $parcel->number)->where('orders.data.0.paid_online', true));
        $this->get(route('vendor.orders.show', $parcel))
            ->assertInertia(fn (Assert $page) => $page->where('order.paid_online', true)->where('order.payment_label', 'Paid online'));
        $this->post(route('vendor.orders.pack', $parcel))->assertRedirect();
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Processing);
    });

    it('turns the shopper’s waiting page into the confirmation', function () {
        $order = waitingOrder();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();

        $this->actingAs($order->user)->get(route('account.orders.show', $order).'?payment=done')
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.awaiting_payment', false)
                ->where('order.payment_status', 'paid')
                ->where('order.payment', 'Paid with GCash')
                ->where('order.sub_orders.0.status_label', 'Waiting for the stall'));
    });

    it('handles each event once, even when PayMongo sends it again', function () {
        $order = waitingOrder();
        $event = SimulatePayMongoPayment::paidEvent($order);

        deliverEvent($event)->assertOk();
        deliverEvent($event)->assertOk();

        expect(WebhookEvent::count())->toBe(1);
        Notification::assertSentTimes(OrderPlaced::class, 1);
    });

    it('does nothing more for a second paid event about the same checkout', function () {
        $order = waitingOrder();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();
        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();

        expect(WebhookEvent::count())->toBe(2);
        Notification::assertSentTimes(OrderPlaced::class, 1);
    });

    it('won’t mark it paid when the amount doesn’t match the order', function () {
        $order = waitingOrder();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order, amount: $order->total_cents - 100))->assertOk();

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
        Notification::assertNothingSent();
    });

    it('ignores a checkout that isn’t ours', function () {
        $order = waitingOrder();
        $event = SimulatePayMongoPayment::paidEvent($order);
        $event['data']['attributes']['data']['id'] = 'cs_not_ours';

        deliverEvent($event)->assertOk();

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
    });

    it('refunds a payment that came after the order expired', function () {
        Http::fake(['api.paymongo.com/v1/refunds' => Http::response(['data' => ['id' => 'ref_late', 'attributes' => ['status' => 'pending']]])]);
        $order = waitingOrder();
        $order->forceFill(['payment_status' => PaymentStatus::Failed])->save();

        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();

        $payment = $order->payment->fresh();
        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Failed)
            ->and($payment->status)->toBe(PaymentStatus::Refunded)
            ->and($payment->refunded_cents)->toBe($order->total_cents)
            ->and($payment->refunds()->sole()->only('reason', 'amount_cents', 'provider_refund_id'))
            ->toBe(['reason' => 'late_payment', 'amount_cents' => $order->total_cents, 'provider_refund_id' => 'ref_late']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/refunds')
            && $r['data']['attributes']['amount'] === $order->total_cents
            && str_starts_with($r['data']['attributes']['payment_id'], 'pay_'));
        Notification::assertSentTo($order->user, LatePaymentRefunded::class);
        Notification::assertNotSentTo($order->user, OrderPlaced::class);
    });

    it('acknowledges events it doesn’t act on', function () {
        $order = waitingOrder();
        $event = SimulatePayMongoPayment::paidEvent($order);
        $event['data']['attributes']['type'] = 'payment.failed';

        deliverEvent($event)->assertOk();

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid)
            ->and(WebhookEvent::sole()->type)->toBe('payment.failed');
    });

    it('rejects a signed body that isn’t an event', function () {
        deliverEvent(['hello' => 'world'])->assertUnprocessable();
    });
});

describe('emails for parcels paid online', function () {
    it('doesn’t ask for cash when the parcel ships or arrives', function () {
        $order = waitingOrder();
        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();
        $parcel = $order->subOrders()->sole();
        $shopper = $order->user;

        $parcel->forceFill(['status' => SubOrderStatus::Shipped, 'courier' => 'LBC', 'tracking_number' => 'L1'])->save();
        $shipped = implode(' ', (new ParcelStatusChanged($parcel->fresh()))->toMail($shopper)->introLines);
        $parcel->forceFill(['status' => SubOrderStatus::Delivered])->save();
        $delivered = implode(' ', (new ParcelStatusChanged($parcel->fresh()))->toMail($shopper)->introLines);

        expect($shipped)->toContain('It’s paid, so there’s nothing to pay the courier.')->not->toContain('in cash')
            ->and($delivered)->toContain('You paid ₱600.00 for it online.');
    });
});

describe('paymongo:simulate', function () {
    it('sends a signed paid event through the real route', function () {
        $order = waitingOrder();

        $this->artisan('paymongo:simulate', ['order' => $order->number, '--method' => 'card'])
            ->expectsOutputToContain('is now: Paid')
            ->assertSuccessful();

        expect($order->fresh()->payment->method)->toBe('card');
    });

    it('explains what’s missing', function () {
        config(['services.paymongo.webhook_secret' => null]);
        $order = waitingOrder();

        $this->artisan('paymongo:simulate', ['order' => $order->number])
            ->expectsOutputToContain('Set PAYMONGO_WEBHOOK_SECRET')
            ->assertFailed();
        $this->artisan('paymongo:simulate', ['order' => 'GI-000000-NONE'])->assertFailed();
    });
});

describe('coming back from PayMongo', function () {
    /** The checkout session PayMongo returns for the order, paid or not. */
    $session = function (Order $order, bool $paid): array {
        $session = SimulatePayMongoPayment::paidEvent($order)['data']['attributes']['data'];
        if (! $paid) {
            $session['attributes']['payments'] = [];
        }

        return $session;
    };

    it('records a payment PayMongo already has, and sends the emails once', function () use ($session) {
        $order = waitingOrder();
        Http::fake(['*/checkout_sessions/*' => Http::response(['data' => $session($order, true)])]);

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.payment_status', 'paid'));

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
        Notification::assertSentToTimes($order->user, OrderPlaced::class, 1);

        // The webhook arrives afterwards: nothing changes, nothing is sent again.
        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();
        Notification::assertSentToTimes($order->user, OrderPlaced::class, 1);
        Notification::assertSentTimes(NewOrderReceived::class, 1);
    });

    it('does nothing more when the webhook got there first', function () {
        $order = waitingOrder();
        deliverEvent(SimulatePayMongoPayment::paidEvent($order))->assertOk();
        Http::fake();

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']))->assertOk();

        Http::assertNothingSent(); // already paid: PayMongo isn't asked
        Notification::assertSentToTimes($order->user, OrderPlaced::class, 1);
    });

    it('keeps waiting while PayMongo has no payment yet', function () use ($session) {
        $order = waitingOrder();
        Http::fake(['*/checkout_sessions/*' => Http::response(['data' => $session($order, false)])]);

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('returnedFrom', 'done')
                ->where('order.payment_status', 'unpaid')
                ->where('order.awaiting_payment', true));

        Http::assertSentCount(1);
        Notification::assertNothingSent();
    });

    it('keeps waiting quietly when PayMongo can’t be reached', function () {
        $order = waitingOrder();
        Http::fake(['*/checkout_sessions/*' => Http::response(['errors' => [['detail' => 'Down']]], 503)]);

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.payment_status', 'unpaid'));
    });

    it('asks only on the full visit, not on the page’s follow-up checks', function () {
        $order = waitingOrder();
        Http::fake();

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']), [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'Account/Orders/Show',
            'X-Inertia-Partial-Data' => 'order',
        ]);
        $this->actingAs($order->user)->get(route('account.orders.show', $order));

        Http::assertNothingSent();
    });

    it('never asks about someone else’s order', function () {
        $order = waitingOrder();
        Http::fake();

        $this->actingAs(User::factory()->create())->get(route('account.orders.show', [$order, 'payment' => 'done']))->assertForbidden();

        Http::assertNothingSent();
    });

    it('refuses a payment for a different amount', function () use ($session) {
        $order = waitingOrder();
        $paid = $session($order, true);
        $paid['attributes']['payments'][0]['attributes']['amount'] = 100;
        Http::fake(['*/checkout_sessions/*' => Http::response(['data' => $paid])]);

        $this->actingAs($order->user)->get(route('account.orders.show', [$order, 'payment' => 'done']))->assertOk();

        expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
        Notification::assertNothingSent();
    });
});
