<?php

use App\Enums\ModerationAction;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 10, step 1: the staff overview's figures.
*/

/**
 * An order placed at $at (Manila time) with one parcel per [items, commission, status].
 *
 * @param  list<array{0:int,1:int,2?:SubOrderStatus}>  $parcels
 */
function placedOrder(string $at, array $parcels, PaymentMethod $method = PaymentMethod::CashOnDelivery, PaymentStatus $status = PaymentStatus::Unpaid): Order
{
    $when = Carbon::parse($at, 'Asia/Manila')->utc();
    $items = array_sum(array_column($parcels, 0));
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(), 'user_id' => User::factory()->create()->id,
        'payment_method' => $method, 'payment_status' => $status,
        'items_cents' => $items, 'shipping_cents' => 0, 'total_cents' => $items,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
        'created_at' => $when, 'updated_at' => $when,
    ])->save();

    foreach ($parcels as $n => $p) {
        (new SubOrder)->forceFill([
            'order_id' => $order->id, 'store_id' => Store::factory()->approved()->create()->id,
            'number' => $order->number.'-'.($n + 1), 'status' => $p[2] ?? SubOrderStatus::Pending,
            'items_cents' => $p[0], 'shipping_cents' => 0, 'total_cents' => $p[0],
            'commission_bps' => 1000, 'commission_cents' => $p[1], 'net_cents' => $p[0] - $p[1],
        ])->save();
    }

    return $order;
}

beforeEach(fn () => Carbon::setTestNow(Carbon::parse('2026-12-15 14:00', 'Asia/Manila')));
afterEach(fn () => Carbon::setTestNow());

describe('who sees the overview', function () {
    it('sends guests to sign in and keeps out customers and sellers', function () {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(Store::factory()->approved()->create()->user)->get('/admin')->assertForbidden();
    });

    it('gives moderators moderation figures and no money at all', function () {
        placedOrder('2026-12-10 10:00', [[100000, 10000]]);
        Payout::factory()->for(Store::factory()->approved())->create(['amount_cents' => 50000]);

        $response = $this->actingAs(User::factory()->moderator()->create())->get('/admin')->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Admin/Overview')
            ->where('sales', null)
            ->where('newUsers', null)
            ->where('payouts', null)
            ->has('moderation'));

        $props = json_encode($response->viewData('page')['props']);
        expect($props)->not->toContain('sales_cents')
            ->not->toContain('commission_cents')
            ->not->toContain('amount_cents');
    });
});

describe('sales for admins', function () {
    it('counts released, uncancelled parcels on the day the order was placed', function () {
        // In the last 30 days (16 Nov to 15 Dec).
        placedOrder('2026-12-10 10:00', [[100000, 10000], [40000, 4000, SubOrderStatus::Cancelled]]);
        placedOrder('2026-12-12 09:00', [[60000, 6000]], PaymentMethod::Online, PaymentStatus::Paid);
        placedOrder('2026-12-13 09:00', [[999900, 99990]], PaymentMethod::Online, PaymentStatus::Unpaid); // not released
        placedOrder('2026-12-14 09:00', [[20000, 2000, SubOrderStatus::Cancelled]]); // fully cancelled
        // The 30 days before (17 Oct to 15 Nov).
        placedOrder('2026-11-01 09:00', [[80000, 8000]]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('range', '30d')
                ->where('sales.sales_cents', [160000, 80000])
                ->where('sales.orders', [2, 1])
                ->where('sales.average_cents', [80000, 80000])
                ->where('sales.commission_cents', [16000, 8000])
                ->has('sales.chart.bars', 30)
                ->where('sales.chart.unit', 'day')
                ->where('sales.chart.bars.24.date', '2026-12-10')
                ->where('sales.chart.bars.24.sales_cents', 100000)
                ->where('sales.chart.bars.24.orders', 1));
    });

    it('draws the edge of the period in Manila time', function () {
        // 7 days: 9 Dec 00:00 to now, Manila.
        placedOrder('2026-12-08 23:59', [[10000, 1000]]);
        placedOrder('2026-12-09 00:01', [[20000, 2000]]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin?range=7d')
            ->assertInertia(fn (Assert $page) => $page
                ->where('sales.sales_cents', [20000, 10000])
                ->has('sales.chart.bars', 7)
                ->where('sales.chart.bars.0.date', '2026-12-09'));
    });

    it('groups 90 days by week and this month by day', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin?range=90d')
            ->assertInertia(fn (Assert $page) => $page->where('sales.chart.unit', 'week')
                ->where('sales.chart.bars', fn ($bars) => count($bars) >= 13 && count($bars) <= 14));
        $this->actingAs($admin)->get('/admin?range=month')
            ->assertInertia(fn (Assert $page) => $page->has('sales.chart.bars', 15)
                ->where('period.from', '1 Dec 2026'));
    });

    it('counts new accounts and open payouts', function () {
        $admin = User::factory()->admin()->create(['created_at' => now()->subYear()]);
        User::factory()->count(2)->create(['created_at' => now()->subDays(3)]);
        User::factory()->create(['created_at' => now()->subDays(40)]);
        $store = Store::factory()->approved()->create(['created_at' => now()->subYear()]);
        $store->user->forceFill(['created_at' => now()->subYear()])->save();
        Payout::factory()->for($store)->create(['amount_cents' => 50000]);
        Payout::factory()->for($store)->create(['amount_cents' => 70000]);
        Payout::factory()->for($store)->paid()->create(['amount_cents' => 90000]);

        $this->actingAs($admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('newUsers', [2, 1])
                ->where('payouts', ['count' => 2, 'amount_cents' => 120000]));
    });

    it('ignores a range it doesn’t know', function () {
        $this->actingAs(User::factory()->admin()->create())->get('/admin?range=forever')
            ->assertSessionHasErrors('range');
    });
});

describe('moderation figures', function () {
    it('counts what’s waiting and what staff did this period', function () {
        $moderator = User::factory()->moderator()->create();
        Store::factory()->count(2)->create(); // pending
        Store::factory()->suspended()->create();
        $product = ratedProduct();
        reviewOf($product, 1);
        reviewOf($product, 2, ['created_at' => now()->subDays(40)]);
        reviewOf($product, 5);
        $hidden = reviewOf($product, 1, ['hidden_at' => now(), 'hide_reason' => 'Spam, nothing about the item.']);
        ModerationLog::record($moderator, ModerationAction::ReviewHidden, $hidden, 'Spam, nothing about the item.');
        $old = ModerationLog::record($moderator, ModerationAction::ProductUnpublished, $product, 'Photos belong to another shop.');
        $old->forceFill(['created_at' => now()->subDays(35)])->save();

        $this->actingAs($moderator)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('moderation', [
                'pending_stores' => 2,
                'suspended_stores' => 1,
                'low_reviews' => [1, 1],
                'hidden_reviews' => [1, 0],
                'unpublished_products' => [0, 1],
            ]));
    });
});
