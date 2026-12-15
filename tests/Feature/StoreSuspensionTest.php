<?php

use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Enums\SubOrderStatus;
use App\Models\ModerationLog;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreReinstated;
use App\Notifications\StoreSuspended;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 10, step 2: suspending and reinstating stores, and the moderation log.
*/

const SUSPEND_REASON = 'Several shoppers report items that never arrived.';

function openStore(): Store
{
    return Store::factory()->approved()->withShippingFee(10000)->create();
}

describe('suspending a store', function () {
    beforeEach(fn () => Notification::fake());

    it('lets moderators and admins suspend with a reason, logged and emailed', function (string $role) {
        $staff = User::factory()->{$role}()->create();
        $store = openStore();
        $product = Product::factory()->for($store)->published()->create();

        $this->actingAs($staff)->post("/admin/stores/{$store->id}/suspend", ['reason' => SUSPEND_REASON])
            ->assertRedirect("/admin/stores/{$store->id}")
            ->assertInertiaFlash('toast.type', 'success');

        $store->refresh();
        expect($store->status)->toBe(StoreStatus::Suspended)
            ->and($store->suspension_reason)->toBe(SUSPEND_REASON)
            ->and($store->suspended_at)->not->toBeNull()
            ->and(Product::query()->visible()->whereKey($product->id)->exists())->toBeFalse();

        $log = ModerationLog::query()->sole();
        expect($log->action)->toBe(ModerationAction::StoreSuspended)
            ->and($log->actor_id)->toBe($staff->id)
            ->and($log->reason)->toBe(SUSPEND_REASON);
        Notification::assertSentTo($store->user, StoreSuspended::class);

        $this->actingAs($staff)->get("/admin/stores/{$store->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('store.suspension_reason', SUSPEND_REASON)->whereNot('store.suspended_at', null));
        $this->get("/stores/{$store->slug}")->assertNotFound();
        $this->get("/products/{$product->slug}")->assertNotFound();
    })->with(['moderator', 'admin']);

    it('keeps out customers, sellers and guests', function () {
        $store = openStore();

        $this->post("/admin/stores/{$store->id}/suspend", ['reason' => SUSPEND_REASON])->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post("/admin/stores/{$store->id}/suspend", ['reason' => SUSPEND_REASON])->assertForbidden();
        $this->actingAs($store->user)->post("/admin/stores/{$store->id}/suspend", ['reason' => SUSPEND_REASON])->assertForbidden();
        expect($store->refresh()->status)->toBe(StoreStatus::Approved);
    });

    it('only suspends approved stores', function (string $status) {
        $store = Store::factory()->create(['status' => $status]);

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/stores/{$store->id}/suspend", ['reason' => SUSPEND_REASON])->assertForbidden();
    })->with(['pending', 'rejected', 'suspended']);

    it('needs a reason the seller can act on', function (mixed $reason, string $message) {
        $store = openStore();

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/stores/{$store->id}/suspend", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);
        expect($store->refresh()->status)->toBe(StoreStatus::Approved);
        Notification::assertNothingSent();
    })->with([
        'missing' => ['', 'Tell the seller why. They read it in an email.'],
        'too short' => ['Bad seller.', 'Say a little more, at least 20 characters, so the seller knows what happened.'],
        'too long' => [str_repeat('a', 1001), 'Keep the reason to 1,000 characters or fewer.'],
    ]);

    it('writes the reason into the email', function () {
        $store = openStore();
        $store->forceFill(['status' => StoreStatus::Suspended, 'suspension_reason' => SUSPEND_REASON])->save();

        $mail = (new StoreSuspended($store))->toMail($store->user);

        expect($mail->subject)->toBe("{$store->name} is suspended")
            ->and(implode(' ', $mail->introLines))->toContain(SUSPEND_REASON)
            ->and(implode(' ', $mail->introLines))->toContain('pack, ship or cancel');
    });
});

describe('a suspended seller', function () {
    it('keeps their placed orders and nothing else', function () {
        $store = openStore();
        $parcel = boughtItem(User::factory()->create(), Product::factory()->for($store)->published()->create(), SubOrderStatus::Pending)->subOrder;
        $store->forceFill(['status' => StoreStatus::Suspended])->save();
        $seller = $store->user;

        $this->actingAs($seller)->get('/vendor/orders')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.accessVendor', false)->where('auth.can.fulfilOrders', true));
        $this->actingAs($seller)->get("/vendor/orders/{$parcel->number}")->assertOk();
        $this->actingAs($seller)->post("/vendor/orders/{$parcel->number}/pack")->assertRedirect();
        expect($parcel->refresh()->status)->toBe(SubOrderStatus::Processing);

        foreach (['/vendor', '/vendor/products', '/vendor/products/create', '/vendor/store', '/vendor/reviews', '/vendor/earnings', '/vendor/payout-account'] as $url) {
            $this->actingAs($seller)->get($url)->assertForbidden();
        }
        $this->actingAs($seller)->post('/vendor/earnings/payouts', ['amount' => '500'])->assertForbidden();
    });

    it('sees why on their application page', function () {
        $store = openStore();
        $store->forceFill(['status' => StoreStatus::Suspended, 'suspension_reason' => SUSPEND_REASON])->save();

        $this->actingAs($store->user)->get('/sell/application')
            ->assertInertia(fn (Assert $page) => $page->where('application.status', 'suspended')
                ->where('application.suspension_reason', SUSPEND_REASON));
    });

    it('can’t reach another store’s orders', function () {
        $suspended = Store::factory()->suspended()->create();
        $other = boughtItem(User::factory()->create(), null, SubOrderStatus::Pending)->subOrder;

        $this->actingAs($suspended->user)->get("/vendor/orders/{$other->number}")->assertForbidden();
    });

    it('keeps rejected and pending applicants out of orders', function (string $status) {
        $store = Store::factory()->create(['status' => $status]);

        $this->actingAs($store->user)->get('/vendor/orders')->assertForbidden();
    })->with(['pending', 'rejected']);
});

describe('reinstating a store', function () {
    beforeEach(fn () => Notification::fake());

    it('opens it again, logged and emailed', function (string $role) {
        $staff = User::factory()->{$role}()->create();
        $store = Store::factory()->suspended()->withShippingFee(10000)->create(['suspension_reason' => SUSPEND_REASON, 'suspended_at' => now()]);
        $product = Product::factory()->for($store)->published()->create();

        $this->actingAs($staff)->post("/admin/stores/{$store->id}/reinstate", ['note' => 'Shopper complaints resolved.'])
            ->assertRedirect("/admin/stores/{$store->id}");

        $store->refresh();
        expect($store->status)->toBe(StoreStatus::Approved)
            ->and($store->suspension_reason)->toBeNull()
            ->and(Product::query()->visible()->whereKey($product->id)->exists())->toBeTrue();
        expect(ModerationLog::query()->sole())
            ->action->toBe(ModerationAction::StoreReinstated)
            ->reason->toBe('Shopper complaints resolved.');
        Notification::assertSentTo($store->user, StoreReinstated::class);
        $this->actingAs($store->user)->get('/vendor')->assertOk();
    })->with(['moderator', 'admin']);

    it('takes an optional note', function () {
        $store = Store::factory()->suspended()->create();

        $this->actingAs(User::factory()->moderator()->create())->post("/admin/stores/{$store->id}/reinstate")->assertRedirect();
        expect(ModerationLog::query()->sole()->reason)->toBeNull();
    });

    it('only reinstates suspended stores, and only for staff', function () {
        $open = openStore();
        $suspended = Store::factory()->suspended()->create();

        $this->actingAs(User::factory()->admin()->create())->post("/admin/stores/{$open->id}/reinstate")->assertForbidden();
        $this->actingAs(User::factory()->create())->post("/admin/stores/{$suspended->id}/reinstate")->assertForbidden();
        $this->actingAs($suspended->user)->post("/admin/stores/{$suspended->id}/reinstate")->assertForbidden();
    });

    it('shows staff the right action on the store page', function () {
        $moderator = User::factory()->moderator()->create();
        $open = openStore();
        $suspended = Store::factory()->suspended()->create(['suspension_reason' => SUSPEND_REASON, 'suspended_at' => now()]);

        $this->actingAs($moderator)->get("/admin/stores/{$open->id}")
            ->assertInertia(fn (Assert $page) => $page->where('can.suspend', true)->where('can.reinstate', false));
        $this->actingAs($moderator)->get("/admin/stores/{$suspended->id}")
            ->assertInertia(fn (Assert $page) => $page->where('can.suspend', false)->where('can.reinstate', true)
                ->where('store.suspension_reason', SUSPEND_REASON));
    });
});

describe('the moderation log', function () {
    function logged(ModerationAction $action, $subject, User $by, ?string $reason = null): ModerationLog
    {
        return ModerationLog::record($by, $action, $subject, $reason);
    }

    it('keeps out guests, customers and sellers', function () {
        $this->get('/admin/log')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/log')->assertForbidden();
        $this->actingAs(openStore()->user)->get('/admin/log')->assertForbidden();
    });

    it('shows admins every decision, newest first, with money', function () {
        $admin = User::factory()->admin()->create(['name' => 'Ana Admin']);
        $store = openStore();
        $first = logged(ModerationAction::StoreApproved, $store, $admin);
        $first->forceFill(['created_at' => now()->subDay()])->save();
        logged(ModerationAction::PayoutPaid, Payout::factory()->for($store)->paid()->create(['amount_cents' => 150000]), $admin, 'Reference GC-1');

        $this->actingAs($admin)->get('/admin/log')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Log')
                ->has('logs.data', 2)
                ->where('logs.data.0.action', 'payout.paid')
                ->where('logs.data.0.subject.label', '₱1,500.00 payout')
                ->where('logs.data.0.subject.detail', $store->name)
                ->where('logs.data.1.action', 'store.approved')
                ->where('logs.data.1.actor', 'Ana Admin')
                ->has('types', 5));
    });

    it('never shows moderators money decisions', function () {
        $admin = User::factory()->admin()->create();
        $moderator = User::factory()->moderator()->create();
        $store = openStore();
        logged(ModerationAction::StoreApproved, $store, $moderator);
        logged(ModerationAction::StoreCommissionChanged, $store, $admin, 'From 10% to 8%.');
        logged(ModerationAction::CommissionChanged, Setting::put(Setting::COMMISSION_BPS, '900'), $admin, 'From 10% to 9%.');
        logged(ModerationAction::PayoutDeclined, Payout::factory()->for($store)->declined()->create(), $admin, 'Wrong name.');

        $this->actingAs($moderator)->get('/admin/log')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)
                ->where('logs.data.0.action', 'store.approved')
                ->has('types', 3)
                ->where('staff', [['id' => $moderator->id, 'name' => $moderator->name]]));
        $this->actingAs($moderator)->get('/admin/log?type=money')->assertSessionHasErrors('type');
        $this->actingAs($moderator)->get("/admin/stores/{$store->id}")
            ->assertInertia(fn (Assert $page) => $page->has('history', 1));
        $this->actingAs($admin)->get("/admin/stores/{$store->id}")
            ->assertInertia(fn (Assert $page) => $page->has('history', 2));
    });

    it('filters by kind and by staff member', function () {
        $moderator = User::factory()->moderator()->create();
        $other = User::factory()->moderator()->create();
        $store = openStore();
        logged(ModerationAction::StoreSuspended, $store, $moderator, SUSPEND_REASON);
        logged(ModerationAction::ProductUnpublished, Product::factory()->for($store)->create(), $other, 'Photos belong to another shop.');
        logged(ModerationAction::ReviewHidden, reviewOf(Product::factory()->for($store)->published()->create(), 1), $other, 'Spam, nothing about it.');

        $this->actingAs($moderator)->get('/admin/log?type=products')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)->where('logs.data.0.subject.detail', $store->name));
        $this->actingAs($moderator)->get('/admin/log?type=reviews')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)->where('logs.data.0.subject.label', '1-star rating'));
        $this->actingAs($moderator)->get("/admin/log?staff={$other->id}")
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 2));
        $this->actingAs($moderator)->get("/admin/log?type=stores&staff={$other->id}")
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    });

    it('names a former staff member and a deleted subject', function () {
        $gone = User::factory()->moderator()->create();
        $product = Product::factory()->for(openStore())->create();
        logged(ModerationAction::ProductUnpublished, $product, $gone, 'Photos belong to another shop.');
        $product->delete();
        $gone->delete();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/log')
            ->assertInertia(fn (Assert $page) => $page->where('logs.data.0.actor', 'A former staff member')
                ->where('logs.data.0.subject.label', 'Something since deleted'));
    });
});
