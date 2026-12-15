<?php

use App\Enums\PaymentMethod;
use App\Enums\PhRegion;
use App\Enums\StoreStatus;
use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ParcelStatusChanged;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 6, step 1: a stall's orders and moving a parcel along.
*/

/**
 * A parcel for $store with one line of $product (made if missing), placed by a
 * shopper named $recipient. Built directly, without going through checkout.
 */
function parcelFor(Store $store, array $attributes = [], ?Product $product = null, int $quantity = 2, string $recipient = 'Ana Reyes'): SubOrder
{
    $product ??= Product::factory()->for($store)->published()->create(['stock' => 10, 'price_cents' => 50000]);

    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => User::factory()->create()->id,
        'payment_method' => PaymentMethod::CashOnDelivery,
        'items_cents' => 50000 * $quantity,
        'shipping_cents' => 10000,
        'total_cents' => 50000 * $quantity + 10000,
        'recipient_name' => $recipient,
        'phone' => '09171234567',
        'street' => '12 Mabini St.',
        'barangay' => 'San Antonio',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'region' => PhRegion::Ncr,
        'postal_code' => '1105',
    ])->save();

    $subOrder = new SubOrder;
    $subOrder->forceFill([
        'order_id' => $order->id,
        'store_id' => $store->id,
        'number' => $order->number.'-1',
        'status' => SubOrderStatus::Pending,
        'items_cents' => 50000 * $quantity,
        'shipping_cents' => 10000,
        'total_cents' => 50000 * $quantity + 10000,
        ...$attributes,
    ])->save();

    $subOrder->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'sku' => 'SKU-1',
        'unit_price_cents' => 50000,
        'quantity' => $quantity,
        'line_cents' => 50000 * $quantity,
    ]);

    return $subOrder;
}

function sellerStore(): Store
{
    return Store::factory()->approved()->withShippingFee(10000)->create();
}

describe('who can see seller orders', function () {
    it('sends guests to sign in', function () {
        $parcel = parcelFor(sellerStore());

        $this->get('/vendor/orders')->assertRedirect('/login');
        $this->get("/vendor/orders/{$parcel->number}")->assertRedirect('/login');
        $this->post("/vendor/orders/{$parcel->number}/pack")->assertRedirect('/login');
    });

    it('keeps out customers, staff without a store and sellers whose store is not approved', function (Closure $makeUser) {
        $parcel = parcelFor(sellerStore());
        $user = $makeUser();

        if ($user->store?->status !== StoreStatus::Suspended) {
            $this->actingAs($user)->get('/vendor/orders')->assertForbidden();
        }
        $this->actingAs($user)->get("/vendor/orders/{$parcel->number}")->assertForbidden();
        $this->actingAs($user)->post("/vendor/orders/{$parcel->number}/pack")->assertForbidden();
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Pending);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
        'pending store owner' => [fn () => Store::factory()->create()->user],
        'rejected store owner' => [fn () => Store::factory()->create(['status' => 'rejected'])->user],
        // A suspended owner keeps their own orders (StoreSuspensionTest), never another stall's.
        'suspended store owner' => [fn () => Store::factory()->suspended()->create()->user],
    ]);

    it('keeps another stall’s orders private', function () {
        $parcel = parcelFor(sellerStore());
        $other = sellerStore()->user;

        $this->actingAs($other)->get("/vendor/orders/{$parcel->number}")->assertForbidden();
        $this->actingAs($other)->post("/vendor/orders/{$parcel->number}/pack")->assertForbidden();
        $this->actingAs($other)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'Not my order at all.'])->assertForbidden();
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Pending);
    });

    it('lets a moderator who owns an approved store run their own stall', function () {
        $moderator = User::factory()->moderator()->create();
        $store = Store::factory()->approved()->withShippingFee(10000)->for($moderator)->create();
        $parcel = parcelFor($store);

        $this->actingAs($moderator)->get("/vendor/orders/{$parcel->number}")->assertOk();
    });
});

describe('the order list', function () {
    it('lists only the stall’s own parcels, newest first, with counts per step', function () {
        $store = sellerStore();
        $first = parcelFor($store);
        $second = parcelFor($store, ['status' => SubOrderStatus::Processing]);
        $third = parcelFor($store, ['status' => SubOrderStatus::Shipped]);
        parcelFor(sellerStore());

        $this->actingAs($store->user)->get('/vendor/orders')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Orders/Index')
                ->has('orders.data', 3)
                ->where('orders.data.0.number', $third->number)
                ->where('orders.data.2.number', $first->number)
                ->where('orders.data.2.recipient_name', 'Ana Reyes')
                ->where('orders.data.2.item_count', 2)
                ->where('orders.data.2.total_cents', 110000)
                ->where('orders.data.2.status_label', 'New')
                ->where('counts.all', 3)
                ->where('counts.pending', 1)
                ->where('counts.processing', 1)
                ->where('counts.shipped', 1)
                ->where('counts.delivered', 0));
    });

    it('filters by step and searches by order number or recipient', function () {
        $store = sellerStore();
        $packing = parcelFor($store, ['status' => SubOrderStatus::Processing]);
        $ana = parcelFor($store, recipient: 'Ana Reyes');
        parcelFor($store, recipient: 'Ben Cruz');

        $this->actingAs($store->user)->get('/vendor/orders?status=processing')
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $packing->number)
                ->where('filters.status', 'processing'));

        $this->actingAs($store->user)->get('/vendor/orders?q=reyes&status=pending')
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $ana->number));

        $this->actingAs($store->user)->get('/vendor/orders?q='.substr($ana->number, -6))
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $ana->number));
    });

    it('ignores an unknown tab', function () {
        $store = sellerStore();

        $this->actingAs($store->user)->get('/vendor/orders?status=lost')->assertSessionHasErrors('status');
    });

    it('shows new orders in the navigation and on the dashboard', function () {
        $store = sellerStore();
        parcelFor($store);
        parcelFor($store);
        parcelFor($store, ['status' => SubOrderStatus::Processing]);
        parcelFor($store, ['status' => SubOrderStatus::Shipped]);
        parcelFor(sellerStore());

        $this->actingAs($store->user)->get('/vendor')
            ->assertInertia(fn (Assert $page) => $page
                ->where('vendorCounts.newOrders', 2)
                ->where('orders.new', 2)
                ->where('orders.packing', 1)
                ->where('orders.shipped', 1));
    });

    it('shares no seller counts outside /vendor', function () {
        $store = sellerStore();
        parcelFor($store);

        $this->actingAs($store->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('vendorCounts', null));
    });
});

describe('one order', function () {
    it('shows what to pack, where it goes and what the courier collects', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);

        $this->actingAs($store->user)->get("/vendor/orders/{$parcel->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Orders/Show')
                ->where('order.number', $parcel->number)
                ->where('order.status', 'pending')
                ->where('order.total_cents', 110000)
                ->where('order.payment_label', 'Cash on Delivery')
                ->where('order.delivery.recipient_name', 'Ana Reyes')
                ->where('order.delivery.phone', '0917 123 4567')
                ->has('order.items', 1)
                ->where('order.items.0.sku', 'SKU-1')
                ->where('order.items.0.quantity', 2)
                ->where('order.items.0.product_id', $parcel->items->first()->product_id)
                ->has('order.timeline', 1)
                ->where('order.timeline.0.label', 'Order placed')
                ->where('can.update', true)
                ->where('can.cancel', true)
                ->has('couriers', 6));
    });

    it('does not offer cancelling once the parcel ships', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Shipped, 'shipped_at' => now(), 'courier' => 'LBC', 'tracking_number' => 'LBC123456']);

        $this->actingAs($store->user)->get("/vendor/orders/{$parcel->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.cancel', false)
                ->where('order.courier', 'LBC')
                ->has('order.timeline', 2)
                ->where('order.timeline.1.label', 'Shipped'));
    });
});

describe('moving a parcel along', function () {
    it('goes from new to packing to shipped to delivered', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);
        $this->actingAs($store->user);

        $this->post("/vendor/orders/{$parcel->number}/pack")
            ->assertRedirect("/vendor/orders/{$parcel->number}");
        expect($parcel->fresh())
            ->status->toBe(SubOrderStatus::Processing)
            ->processing_at->not->toBeNull();

        $this->post("/vendor/orders/{$parcel->number}/ship", ['courier' => ' J&T  Express ', 'tracking_number' => 'jt 6300 1234 5678'])
            ->assertSessionHasNoErrors();
        expect($parcel->fresh())
            ->status->toBe(SubOrderStatus::Shipped)
            ->courier->toBe('J&T Express')
            ->tracking_number->toBe('JT630012345678')
            ->shipped_at->not->toBeNull();

        $this->post("/vendor/orders/{$parcel->number}/deliver")->assertSessionHasNoErrors();
        expect($parcel->fresh())
            ->status->toBe(SubOrderStatus::Delivered)
            ->delivered_at->not->toBeNull();

        $this->get("/vendor/orders/{$parcel->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.timeline', fn ($timeline) => collect($timeline)->pluck('step')->all() === ['placed', 'processing', 'shipped', 'delivered']));
    });

    it('says each step worked', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/pack")
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Marked as packing. Ship it when it’s ready.']);
    });

    it('refuses to skip a step or go backwards', function (SubOrderStatus $from, string $action, array $data) {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => $from]);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/{$action}", $data)
            ->assertSessionHasErrors(['status' => "This order is already “{$from->sellerLabel()}”. Reload to see what changed."]);
        expect($parcel->fresh()->status)->toBe($from);
    })->with([
        'ship a new order' => [SubOrderStatus::Pending, 'ship', ['courier' => 'LBC', 'tracking_number' => 'LBC123456']],
        'deliver a new order' => [SubOrderStatus::Pending, 'deliver', []],
        'deliver while packing' => [SubOrderStatus::Processing, 'deliver', []],
        'pack again' => [SubOrderStatus::Processing, 'pack', []],
        'pack a shipped order' => [SubOrderStatus::Shipped, 'pack', []],
        'ship again' => [SubOrderStatus::Shipped, 'ship', ['courier' => 'LBC', 'tracking_number' => 'LBC123456']],
        'deliver twice' => [SubOrderStatus::Delivered, 'deliver', []],
        'pack a cancelled order' => [SubOrderStatus::Cancelled, 'pack', []],
    ]);

    it('needs a courier and a tracking number to ship', function (array $data, string $field, string $message) {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Processing]);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/ship", $data)
            ->assertSessionHasErrors([$field => $message]);
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Processing);
    })->with([
        'no courier' => [['courier' => '', 'tracking_number' => 'LBC123456'], 'courier', 'Enter the courier, so the shopper knows who’s bringing it.'],
        'no tracking' => [['courier' => 'LBC', 'tracking_number' => ''], 'tracking_number', 'Enter the tracking number from the courier’s receipt.'],
        'short tracking' => [['courier' => 'LBC', 'tracking_number' => 'A1'], 'tracking_number', 'That tracking number looks short. Check the courier’s receipt.'],
        'odd characters' => [['courier' => 'LBC', 'tracking_number' => 'LBC#12345'], 'tracking_number', 'Use only the letters, numbers and dashes on the receipt.'],
        'long courier' => [['courier' => str_repeat('a', 61), 'tracking_number' => 'LBC123456'], 'courier', 'Keep the courier’s name to 60 characters or fewer.'],
    ]);

    it('lets the stall fix the courier or tracking number while it’s on the way', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Shipped, 'courier' => 'LBC', 'tracking_number' => 'LBC123456']);

        $this->actingAs($store->user)->put("/vendor/orders/{$parcel->number}/tracking", ['courier' => 'Ninja Van', 'tracking_number' => 'NV-998877'])
            ->assertSessionHasNoErrors();
        expect($parcel->fresh())
            ->status->toBe(SubOrderStatus::Shipped)
            ->courier->toBe('Ninja Van')
            ->tracking_number->toBe('NV-998877');
    });

    it('only fixes tracking on parcels that are on the way', function (SubOrderStatus $status) {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => $status]);

        $this->actingAs($store->user)->put("/vendor/orders/{$parcel->number}/tracking", ['courier' => 'LBC', 'tracking_number' => 'LBC123456'])
            ->assertSessionHasErrors('status');
        expect($parcel->fresh()->courier)->toBeNull();
    })->with([SubOrderStatus::Processing, SubOrderStatus::Delivered]);
});

describe('cancelling', function () {
    it('cancels a new or packing parcel with a reason and puts the stock back', function (SubOrderStatus $from) {
        $store = sellerStore();
        $product = Product::factory()->for($store)->published()->create(['stock' => 4]);
        $parcel = parcelFor($store, ['status' => $from], $product, quantity: 3);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'The last jar cracked while packing.'])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Order cancelled. The items are back in stock.']);

        expect($parcel->fresh())
            ->status->toBe(SubOrderStatus::Cancelled)
            ->cancel_reason->toBe('The last jar cracked while packing.')
            ->cancelled_at->not->toBeNull();
        expect($product->fresh()->stock)->toBe(7);
    })->with([SubOrderStatus::Pending, SubOrderStatus::Processing]);

    it('still cancels when a product was deleted since', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);
        $parcel->items->first()->product->delete();

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'We stopped making this one.'])
            ->assertSessionHasNoErrors();
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Cancelled);
    });

    it('can’t cancel once shipped, delivered or already cancelled', function (SubOrderStatus $from) {
        $store = sellerStore();
        $product = Product::factory()->for($store)->published()->create(['stock' => 4]);
        $parcel = parcelFor($store, ['status' => $from], $product);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'Changed my mind about it.'])
            ->assertSessionHasErrors('status');
        expect($parcel->fresh()->status)->toBe($from);
        expect($product->fresh()->stock)->toBe(4);
    })->with([SubOrderStatus::Shipped, SubOrderStatus::Delivered, SubOrderStatus::Cancelled]);

    it('needs a reason the shopper can understand', function (string $reason, string $message) {
        $store = sellerStore();
        $parcel = parcelFor($store);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);
        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Pending);
    })->with([
        'missing' => ['', 'Tell the shopper why you can’t send this order.'],
        'too short' => ['Sorry', 'Say a little more, at least 10 characters, so the shopper understands.'],
        'too long' => [str_repeat('a', 501), 'Keep the reason to 500 characters or fewer.'],
    ]);
});

describe('the status rules', function () {
    it('allows only one step forward, and cancelling only before shipping', function () {
        expect(SubOrderStatus::Pending->canMoveTo(SubOrderStatus::Processing))->toBeTrue()
            ->and(SubOrderStatus::Pending->canMoveTo(SubOrderStatus::Shipped))->toBeFalse()
            ->and(SubOrderStatus::Processing->canMoveTo(SubOrderStatus::Shipped))->toBeTrue()
            ->and(SubOrderStatus::Shipped->canMoveTo(SubOrderStatus::Delivered))->toBeTrue()
            ->and(SubOrderStatus::Shipped->canMoveTo(SubOrderStatus::Processing))->toBeFalse()
            ->and(SubOrderStatus::Delivered->next())->toBeNull()
            ->and(SubOrderStatus::Pending->canMoveTo(SubOrderStatus::Cancelled))->toBeTrue()
            ->and(SubOrderStatus::Processing->canMoveTo(SubOrderStatus::Cancelled))->toBeTrue()
            ->and(SubOrderStatus::Shipped->canMoveTo(SubOrderStatus::Cancelled))->toBeFalse()
            ->and(SubOrderStatus::Cancelled->canMoveTo(SubOrderStatus::Cancelled))->toBeFalse();
    });
});

describe('keeping the shopper informed', function () {
    beforeEach(fn () => Notification::fake());

    it('emails the shopper when the parcel ships, is delivered or is cancelled, but not for packing', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);
        $shopper = $parcel->order->user;
        $this->actingAs($store->user);

        $this->post("/vendor/orders/{$parcel->number}/pack");
        Notification::assertNothingSent();

        $this->post("/vendor/orders/{$parcel->number}/ship", ['courier' => 'LBC', 'tracking_number' => 'LBC123456']);
        Notification::assertSentToTimes($shopper, ParcelStatusChanged::class, 1);

        $this->post("/vendor/orders/{$parcel->number}/deliver");
        Notification::assertSentToTimes($shopper, ParcelStatusChanged::class, 2);
        Notification::assertSentTo($shopper, ParcelStatusChanged::class, fn ($n) => $n->subOrder->status === SubOrderStatus::Delivered);
    });

    it('emails the shopper when the stall cancels', function () {
        $store = sellerStore();
        $parcel = parcelFor($store);

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'The glaze cracked in the kiln.']);

        Notification::assertSentTo($parcel->order->user, ParcelStatusChanged::class, fn ($n) => $n->subOrder->status === SubOrderStatus::Cancelled);
    });

    it('sends nothing when a move is refused or only the tracking is fixed', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Shipped, 'courier' => 'LBC', 'tracking_number' => 'LBC123456']);
        $this->actingAs($store->user);

        $this->post("/vendor/orders/{$parcel->number}/cancel", ['reason' => 'Too late to cancel now.'])->assertSessionHasErrors('status');
        $this->put("/vendor/orders/{$parcel->number}/tracking", ['courier' => 'LBC', 'tracking_number' => 'LBC654321']);

        Notification::assertNothingSent();
    });

    it('still moves the parcel when the shopper has deleted their account', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Processing]);
        $parcel->order->user->delete();

        $this->actingAs($store->user)->post("/vendor/orders/{$parcel->number}/ship", ['courier' => 'LBC', 'tracking_number' => 'LBC123456'])
            ->assertSessionHasNoErrors();

        expect($parcel->fresh()->status)->toBe(SubOrderStatus::Shipped);
        Notification::assertNothingSent();
    });
});

describe('the parcel emails', function () {
    function parcelMail(SubOrder $parcel): array
    {
        $message = (new ParcelStatusChanged($parcel->fresh()))->toMail($parcel->order->user);

        return [$message->subject, (string) $message->render()];
    }

    it('gives the courier, tracking number and the cash to have ready', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Shipped, 'courier' => 'J&T Express', 'tracking_number' => 'JT630012345678']);

        [$subject, $body] = parcelMail($parcel);

        expect($subject)->toBe("Your parcel from {$store->name} is on the way")
            ->and($body)->toContain('J&amp;T Express')
            ->toContain('JT630012345678')
            ->toContain('₱1,100.00')
            ->toContain('2 × '.e($parcel->items->first()->product_name))
            ->toContain(route('account.orders.show', $parcel->order));
    });

    it('says who to contact once delivered', function () {
        $store = sellerStore();
        $store->forceFill(['contact_email' => 'hello@luwad.test', 'contact_phone' => null])->save();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Delivered]);

        [$subject, $body] = parcelMail($parcel);

        expect($subject)->toBe("Your parcel from {$store->name} is delivered")
            ->and($body)->toContain('hello@luwad.test');
    });

    it('gives the stall’s reason and says nothing is charged', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Cancelled, 'cancel_reason' => 'The glaze cracked in the kiln.']);

        [$subject, $body] = parcelMail($parcel);

        expect($subject)->toBe("{$store->name} cancelled parcel {$parcel->number}")
            ->and($body)->toContain('The glaze cracked in the kiln.')
            ->toContain('You haven’t been charged')
            ->not->toContain('The rest of your order is still coming.');
    });

    it('says the rest is still coming when other stalls’ parcels are on their way', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Cancelled, 'cancel_reason' => 'The glaze cracked in the kiln.']);
        $other = sellerStore();
        SubOrder::forceCreate([
            'order_id' => $parcel->order_id, 'store_id' => $other->id, 'number' => $parcel->order->number.'-2',
            'status' => SubOrderStatus::Pending, 'items_cents' => 1000, 'shipping_cents' => 0, 'total_cents' => 1000,
        ]);

        [, $body] = parcelMail($parcel);

        expect($body)->toContain('The rest of your order is still coming.');
    });
});

describe('the shopper’s order page', function () {
    it('shows each parcel’s progress, courier and tracking', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, [
            'status' => SubOrderStatus::Shipped, 'courier' => 'LBC', 'tracking_number' => 'LBC123456',
            'processing_at' => now()->subDay(), 'shipped_at' => now(),
        ]);

        $this->actingAs($parcel->order->user)->get("/account/orders/{$parcel->order->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.status_label', 'On the way')
                ->where('order.sub_orders.0.courier', 'LBC')
                ->where('order.sub_orders.0.tracking_number', 'LBC123456')
                ->where('order.sub_orders.0.cancel_reason', null)
                ->where('order.sub_orders.0.timeline', fn ($timeline) => collect($timeline)->pluck('step')->all() === ['placed', 'processing', 'shipped']));
    });

    it('shows the stall’s reason on a cancelled parcel', function () {
        $store = sellerStore();
        $parcel = parcelFor($store, ['status' => SubOrderStatus::Cancelled, 'cancel_reason' => 'The glaze cracked in the kiln.', 'cancelled_at' => now()]);

        $this->actingAs($parcel->order->user)->get("/account/orders/{$parcel->order->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.sub_orders.0.status_label', 'Cancelled')
                ->where('order.sub_orders.0.cancel_reason', 'The glaze cracked in the kiln.')
                ->where('order.sub_orders.0.timeline.1.step', 'cancelled'));
    });
});
