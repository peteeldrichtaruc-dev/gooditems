<?php

use App\Enums\ModerationAction;
use App\Models\Address;
use App\Models\Cart;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Support\Commission;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 8, step 1: commission rates (platform and per store), recorded on
| each parcel when it's placed, and shown to the seller.
*/

/** Place a COD order for one product from the store, through checkout. */
function orderFrom(Store $store, int $priceCents = 98000, int $quantity = 1): Order
{
    $user = User::factory()->create();
    $address = Address::factory()->for($user)->default()->create();
    $product = Product::factory()->for($store)->published()->create(['price_cents' => $priceCents, 'stock' => 10]);
    Cart::firstOrCreate(['user_id' => $user->id])->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

    $fingerprint = null;
    test()->actingAs($user)->get('/checkout')->assertInertia(function (Assert $page) use (&$fingerprint) {
        $fingerprint = $page->toArray()['props']['fingerprint'];
    });
    test()->post('/checkout', ['payment_method' => 'cod', 'address_id' => $address->id, 'fingerprint' => $fingerprint])
        ->assertSessionHasNoErrors();

    return Order::where('user_id', $user->id)->with('subOrders')->sole();
}

describe('the maths', function () {
    it('takes the rate from the items only, rounding halves up', function (int $items, int $bps, int $expected) {
        expect(Commission::of($items, $bps))->toBe($expected);
    })->with([
        '10% of ₱980' => [98000, 1000, 9800],
        '7.5% of ₱185' => [18500, 750, 1388],   // 1387.5 → 1388
        '12.25% of ₱1.01' => [101, 1225, 12],    // 12.3725 → 12
        '0%' => [98000, 0, 0],
        '50%' => [99, 5000, 50],                 // 49.5 → 50
    ]);

    it('writes rates as percents', function (int $bps, string $percent) {
        expect(Commission::percent($bps))->toBe($percent)
            ->and(Commission::bpsFromPercent(rtrim($percent, '%')))->toBe($bps);
    })->with([[1000, '10%'], [750, '7.5%'], [1225, '12.25%'], [0, '0%']]);
});

describe('recording it on each parcel', function () {
    it('uses the platform rate by default (10%)', function () {
        $store = Store::factory()->approved()->withShippingFee(15000)->create();

        $parcel = orderFrom($store, 98000, 2)->subOrders->sole();

        expect($parcel->commission_bps)->toBe(1000)
            ->and($parcel->commission_cents)->toBe(19600)
            ->and($parcel->net_cents)->toBe(196000 + 15000 - 19600);
    });

    it('uses a rate an admin set for the platform', function () {
        Setting::put(Setting::COMMISSION_BPS, '750');
        $store = Store::factory()->approved()->withShippingFee(0)->create();

        expect(orderFrom($store, 18500)->subOrders->sole()->commission_cents)->toBe(1388);
    });

    it('uses the store’s own rate when it has one', function () {
        Setting::put(Setting::COMMISSION_BPS, '1000');
        $store = Store::factory()->approved()->withShippingFee(0)->create(['commission_bps' => 500]);

        $parcel = orderFrom($store, 100000)->subOrders->sole();
        expect($parcel->commission_bps)->toBe(500)->and($parcel->commission_cents)->toBe(5000);
    });

    it('keeps a parcel’s rate when the rate changes later', function () {
        $store = Store::factory()->approved()->withShippingFee(0)->create();
        $parcel = orderFrom($store, 100000)->subOrders->sole();

        Setting::put(Setting::COMMISSION_BPS, '2000');
        $store->forceFill(['commission_bps' => 300])->save();

        expect($parcel->fresh()->commission_cents)->toBe(10000);
    });

    it('shows the seller the commission and what they earn', function () {
        $store = Store::factory()->approved()->withShippingFee(15000)->create();
        $parcel = orderFrom($store, 98000)->subOrders->sole();

        $this->actingAs($store->user)->get(route('vendor.orders.show', $parcel))
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.commission_label', '10%')
                ->where('order.commission_cents', 9800)
                ->where('order.net_cents', 98000 + 15000 - 9800));
    });
});

describe('the platform rate (admins only)', function () {
    it('lets admins see and change it, logged', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Settings')
                ->where('commission.percent', '10')
                ->where('commission.label', '10%'));

        $this->put('/admin/settings/commission', ['commission' => '7.5 %'])
            ->assertRedirect()
            ->assertInertiaFlash('toast.message', 'Commission saved. New orders use 7.5%.');

        expect(Commission::platformBps())->toBe(750);
        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::CommissionChanged)
            ->and($log->actor_id)->toBe($admin->id)
            ->and($log->reason)->toBe('From 10% to 7.5%. Applies to new orders.');

        $this->get('/admin/settings')->assertInertia(fn (Assert $page) => $page
            ->where('commission.percent', '7.5')
            ->where('history.0.reason', 'From 10% to 7.5%. Applies to new orders.'));
    });

    it('doesn’t log saving the same rate', function () {
        $this->actingAs(User::factory()->admin()->create())->put('/admin/settings/commission', ['commission' => '10']);

        expect(ModerationLog::count())->toBe(0);
    });

    it('explains a rate it can’t use', function (string $value, string $message) {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings/commission', ['commission' => $value])
            ->assertSessionHasErrors(['commission' => $message]);
        expect(Commission::platformBps())->toBe(1000);
    })->with([
        'blank' => ['', 'Enter the commission, like 10.'],
        'too high' => ['60', 'That’s more than 50%. Enter a percent from 0 to 50.'],
        'words' => ['ten', 'Enter a percent from 0 to 50, with up to two decimals, like 7.5.'],
        'three decimals' => ['7.125', 'Enter a percent from 0 to 50, with up to two decimals, like 7.5.'],
        'negative' => ['-5', 'Enter a percent from 0 to 50, with up to two decimals, like 7.5.'],
    ]);

    it('is closed to everyone but admins', function (Closure $who, int $status) {
        $this->actingAs($who())->get('/admin/settings')->assertStatus($status);
        $this->put('/admin/settings/commission', ['commission' => '20'])->assertStatus($status);
        expect(Commission::platformBps())->toBe(1000);
    })->with([
        'customer' => [fn () => User::factory()->create(), 403],
        'seller' => [fn () => Store::factory()->approved()->create()->user, 403],
        'moderator' => [fn () => User::factory()->moderator()->create(), 403],
    ]);

    it('sends guests to sign in', function () {
        $this->get('/admin/settings')->assertRedirect('/login');
    });

    it('shows admins the Settings item and stores with their own rate', function () {
        $store = Store::factory()->approved()->create(['name' => 'Luwad Studio', 'commission_bps' => 800]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.managePlatform', true)
                ->where('commission.overrides.0', ['id' => $store->id, 'name' => 'Luwad Studio', 'label' => '8%']));
    });
});

describe('a store’s own rate (admins only)', function () {
    it('lets admins set and clear it, logged', function () {
        $admin = User::factory()->admin()->create();
        $store = Store::factory()->approved()->create(['name' => 'Kape Bukid']);

        $this->actingAs($admin)->get(route('admin.stores.show', $store))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.manageCommission', true)
                ->where('commission', ['override' => '', 'effective' => '10%', 'platform' => '10%']));

        $this->put(route('admin.stores.commission', $store), ['commission' => '8'])
            ->assertInertiaFlash('toast.message', 'Kape Bukid pays 8% on new orders.');
        expect($store->fresh()->commission_bps)->toBe(800);

        $this->put(route('admin.stores.commission', $store), ['commission' => ''])
            ->assertInertiaFlash('toast.message', 'Kape Bukid uses the platform rate (10%) for new orders.');
        expect($store->fresh()->commission_bps)->toBeNull();

        expect(ModerationLog::where('action', ModerationAction::StoreCommissionChanged)->orderBy('id')->pluck('reason')->all())->toBe([
            'From the platform rate (10%) to 8%. Applies to new orders.',
            'From 8% to the platform rate (10%). Applies to new orders.',
        ]);
    });

    it('doesn’t let moderators see or change it', function () {
        $store = Store::factory()->approved()->create();
        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)->get(route('admin.stores.show', $store))
            ->assertInertia(fn (Assert $page) => $page->where('can.manageCommission', false));
        $this->put(route('admin.stores.commission', $store), ['commission' => '1'])->assertForbidden();
        $this->actingAs($store->user)->put(route('admin.stores.commission', $store), ['commission' => '1'])->assertForbidden();

        expect($store->fresh()->commission_bps)->toBeNull();
    });

    it('checks the store rate the same way', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.stores.commission', $store), ['commission' => '51'])
            ->assertSessionHasErrors(['commission' => 'That’s more than 50%. Enter a percent from 0 to 50.']);
    });
});
