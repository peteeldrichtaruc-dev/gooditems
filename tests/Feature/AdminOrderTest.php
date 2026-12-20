<?php

use App\Enums\PaymentMethod;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 6, step 3: every order for moderators and admins, read-only.
*/

/**
 * An order by $shopper with one parcel per store in $parcels ([store, status, extra attributes]).
 */
function staffViewOrder(User $shopper, array $parcels, string $recipient = 'Ana Reyes'): Order
{
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => $shopper->id,
        'payment_method' => PaymentMethod::CashOnDelivery,
        'items_cents' => 100000 * count($parcels),
        'shipping_cents' => 10000 * count($parcels),
        'total_cents' => 110000 * count($parcels),
        'recipient_name' => $recipient,
        'phone' => '09171234567',
        'street' => '12 Mabini St.',
        'barangay' => 'San Antonio',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'region' => PhRegion::Ncr,
        'postal_code' => '1105',
    ])->save();

    foreach (array_values($parcels) as $i => [$store, $status, $extra]) {
        $product = Product::factory()->for($store)->published()->create(['price_cents' => 50000]);
        $subOrder = new SubOrder;
        $subOrder->forceFill([
            'order_id' => $order->id,
            'store_id' => $store->id,
            'number' => $order->number.'-'.($i + 1),
            'status' => $status,
            'items_cents' => 100000,
            'shipping_cents' => 10000,
            'total_cents' => 110000,
            ...$extra,
        ])->save();
        $subOrder->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => 'SKU-'.($i + 1),
            'unit_price_cents' => 50000,
            'quantity' => 2,
            'line_cents' => 100000,
        ]);
    }

    return $order;
}

function staffMember(UserRole $role = UserRole::Moderator): User
{
    return $role === UserRole::Admin
        ? User::factory()->admin()->create()
        : User::factory()->moderator()->create();
}

describe('who can see every order', function () {
    it('sends guests to sign in', function () {
        $order = staffViewOrder(User::factory()->create(), [[Store::factory()->approved()->create(), SubOrderStatus::Pending, []]]);

        $this->get('/admin/orders')->assertRedirect('/login');
        $this->get("/admin/orders/{$order->number}")->assertRedirect('/login');
    });

    it('refuses customers, including the shopper who placed it', function () {
        $shopper = User::factory()->create();
        $order = staffViewOrder($shopper, [[Store::factory()->approved()->create(), SubOrderStatus::Pending, []]]);

        $this->actingAs($shopper)->get('/admin/orders')->assertForbidden();
        $this->actingAs($shopper)->get("/admin/orders/{$order->number}")->assertForbidden();
    });

    it('refuses sellers, even for an order from their own stall', function () {
        $store = Store::factory()->approved()->create();
        $order = staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Pending, []]]);

        $this->actingAs($store->user)->get('/admin/orders')->assertForbidden();
        $this->actingAs($store->user)->get("/admin/orders/{$order->number}")->assertForbidden();
    });

    it('opens to moderators and admins', function (UserRole $role) {
        $order = staffViewOrder(User::factory()->create(), [[Store::factory()->approved()->create(), SubOrderStatus::Pending, []]]);

        $this->actingAs(staffMember($role))->get('/admin/orders')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->where('auth.can.viewOrders', true)
                ->has('orders.data', 1));
        $this->actingAs(staffMember($role))->get("/admin/orders/{$order->number}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Orders/Show'));
    })->with([UserRole::Moderator, UserRole::Admin]);

    it('keeps the shopper’s own order page for the shopper only', function () {
        $order = staffViewOrder(User::factory()->create(), [[Store::factory()->approved()->create(), SubOrderStatus::Pending, []]]);

        $this->actingAs(staffMember(UserRole::Admin))->get("/account/orders/{$order->number}")->assertForbidden();
    });

    it('has no way to change an order', function () {
        $order = staffViewOrder(User::factory()->create(), [[Store::factory()->approved()->create(), SubOrderStatus::Pending, []]]);

        $this->actingAs(staffMember(UserRole::Admin))->post("/admin/orders/{$order->number}")->assertMethodNotAllowed();
        $this->actingAs(staffMember(UserRole::Admin))->put("/admin/orders/{$order->number}")->assertMethodNotAllowed();
        $this->actingAs(staffMember(UserRole::Admin))->post("/vendor/orders/{$order->subOrders->first()->number}/pack")->assertForbidden();
    });

    it('returns 404 for an unknown order', function () {
        $this->actingAs(staffMember())->get('/admin/orders/GI-000000-ZZZZ')->assertNotFound();
    });
});

describe('the order list', function () {
    it('lists orders newest first with each stall’s parcel', function () {
        $luwad = Store::factory()->approved()->create(['name' => 'Luwad Studio']);
        $habi = Store::factory()->approved()->create(['name' => 'Habi Lane']);
        $older = staffViewOrder(User::factory()->create(['name' => 'Maria Santos']), [[$luwad, SubOrderStatus::Delivered, []]]);
        $newer = staffViewOrder(User::factory()->create(['name' => 'Jose Cruz']), [
            [$luwad, SubOrderStatus::Shipped, []],
            [$habi, SubOrderStatus::Cancelled, []],
        ]);

        $this->actingAs(staffMember())->get('/admin/orders')
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.data.0.number', $newer->number)
                ->where('orders.data.0.shopper', 'Jose Cruz')
                ->where('orders.data.0.total_cents', 220000)
                ->where('orders.data.0.parcels', [
                    ['number' => $newer->number.'-1', 'store' => 'Luwad Studio', 'status' => 'shipped', 'status_label' => 'On the way'],
                    ['number' => $newer->number.'-2', 'store' => 'Habi Lane', 'status' => 'cancelled', 'status_label' => 'Cancelled'],
                ])
                ->where('orders.data.1.number', $older->number));
    });

    it('sorts by when the order was placed, not when it was saved', function () {
        $store = Store::factory()->approved()->create();
        $later = staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Pending, []]]);
        $earlier = staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Pending, []]]);
        $later->forceFill(['created_at' => now()->subDay()])->save();
        $earlier->forceFill(['created_at' => now()->subDays(5)])->save();
        $newest = staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Pending, []]]);

        $this->actingAs(staffMember())->get('/admin/orders')
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.data.0.number', $newest->number)
                ->where('orders.data.1.number', $later->number)
                ->where('orders.data.2.number', $earlier->number));
    });

    it('counts orders by the steps their parcels are at', function () {
        $a = Store::factory()->approved()->create();
        $b = Store::factory()->approved()->create();
        staffViewOrder(User::factory()->create(), [[$a, SubOrderStatus::Pending, []], [$b, SubOrderStatus::Pending, []]]);
        staffViewOrder(User::factory()->create(), [[$a, SubOrderStatus::Shipped, []], [$b, SubOrderStatus::Pending, []]]);
        staffViewOrder(User::factory()->create(), [[$a, SubOrderStatus::Delivered, []]]);

        $this->actingAs(staffMember())->get('/admin/orders')
            ->assertInertia(fn (Assert $page) => $page->where('counts', [
                'all' => 3, 'pending' => 2, 'processing' => 0, 'shipped' => 1, 'delivered' => 1, 'cancelled' => 0,
            ]));
    });

    it('filters to orders with a parcel at a step', function () {
        $store = Store::factory()->approved()->create();
        $shipped = staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Shipped, []]]);
        staffViewOrder(User::factory()->create(), [[$store, SubOrderStatus::Pending, []]]);

        $this->actingAs(staffMember())->get('/admin/orders?status=shipped')
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'shipped')
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $shipped->number));
    });

    it('refuses an unknown step', function () {
        $this->actingAs(staffMember())->from('/admin/orders')->get('/admin/orders?status=lost')
            ->assertRedirect('/admin/orders')
            ->assertSessionHasErrors('status');
    });

    it('finds orders by order or parcel number, shopper, email, recipient or store', function (string $field) {
        $store = Store::factory()->approved()->create(['name' => 'Sabon ni Lola']);
        $shopper = User::factory()->create(['name' => 'Teresita Ramos', 'email' => 'tess.ramos@example.test']);
        $match = staffViewOrder($shopper, [[$store, SubOrderStatus::Pending, []]], 'Lorna Ramos');
        staffViewOrder(User::factory()->create(['name' => 'Ben Uy', 'email' => 'ben@example.test']), [[Store::factory()->approved()->create(['name' => 'Kape Bukid']), SubOrderStatus::Pending, []]], 'Ben Uy');

        $q = match ($field) {
            'order' => $match->number,
            'parcel' => $match->number.'-1',
            'shopper' => 'teresita',
            'email' => 'tess.ramos@',
            'recipient' => 'Lorna',
            'store' => 'sabon',
        };

        $this->actingAs(staffMember())->get('/admin/orders?q='.urlencode($q))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.q', $q)
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $match->number));
    })->with(['order', 'parcel', 'shopper', 'email', 'recipient', 'store']);

    it('shows a deleted shopper’s order without a name', function () {
        $shopper = User::factory()->create();
        $order = staffViewOrder($shopper, [[Store::factory()->approved()->create(), SubOrderStatus::Delivered, []]]);
        $order->forceFill(['user_id' => null])->save();

        $this->actingAs(staffMember())->get('/admin/orders')
            ->assertInertia(fn (Assert $page) => $page->where('orders.data.0.shopper', null));
    });

    it('shares the orders ability only with staff', function () {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.viewOrders', false));
        $this->actingAs(Store::factory()->approved()->create()->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.viewOrders', false));
        $this->actingAs(staffMember())->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.viewOrders', true));
    });
});

describe('one order', function () {
    it('shows the shopper, delivery and every parcel with its history', function () {
        $luwad = Store::factory()->approved()->create(['name' => 'Luwad Studio']);
        $habi = Store::factory()->approved()->create(['name' => 'Habi Lane']);
        $shopper = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.test']);
        $order = staffViewOrder($shopper, [
            [$luwad, SubOrderStatus::Shipped, [
                'courier' => 'LBC', 'tracking_number' => 'LBC12345678',
                'processing_at' => now()->subDay(), 'shipped_at' => now(),
            ]],
            [$habi, SubOrderStatus::Cancelled, [
                'cancel_reason' => 'The last towel set was damaged.', 'cancelled_at' => now(),
            ]],
        ]);

        $this->actingAs(staffMember())->get("/admin/orders/{$order->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.number', $order->number)
                ->where('order.payment_label', 'Cash on Delivery')
                ->where('order.total_cents', 220000)
                ->where('order.shopper', ['name' => 'Maria Santos', 'email' => 'maria@example.test'])
                ->where('order.delivery.recipient_name', 'Ana Reyes')
                ->has('order.parcels', 2)
                ->where('order.parcels.0.store.name', 'Luwad Studio')
                ->where('order.parcels.0.status_label', 'On the way')
                ->where('order.parcels.0.courier', 'LBC')
                ->where('order.parcels.0.tracking_number', 'LBC12345678')
                ->where('order.parcels.0.timeline', fn ($timeline) => collect($timeline)->pluck('step')->all() === ['placed', 'processing', 'shipped'])
                ->where('order.parcels.0.items.0.sku', 'SKU-1')
                ->where('order.parcels.0.items.0.quantity', 2)
                ->where('order.parcels.1.status', 'cancelled')
                ->where('order.parcels.1.cancel_reason', 'The last towel set was damaged.')
                ->where('order.parcels.1.timeline', fn ($timeline) => collect($timeline)->pluck('step')->all() === ['placed', 'cancelled']));
    });

    it('shows no shopper once they deleted their account', function () {
        $order = staffViewOrder(User::factory()->create(), [[Store::factory()->approved()->create(), SubOrderStatus::Delivered, []]]);
        $order->forceFill(['user_id' => null])->save();

        $this->actingAs(staffMember())->get("/admin/orders/{$order->number}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.shopper', null)
                ->where('order.delivery.recipient_name', 'Ana Reyes'));
    });
});
