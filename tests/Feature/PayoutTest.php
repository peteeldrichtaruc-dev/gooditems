<?php

use App\Enums\ModerationAction;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Store;
use App\Models\User;
use App\Notifications\PayoutDeclined;
use App\Notifications\PayoutPaid;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 8, step 3: sellers ask for payouts; admins send them and mark them
| paid with a reference, or decline them with a reason.
*/

/** A store with a GCash payout account and ₱{$pesos} available from delivered online parcels. */
function storeWithBalance(int $pesos = 2000, bool $account = true): Store
{
    $store = Store::factory()->approved()->create();
    if ($account) {
        $store->payoutAccount()->create(['type' => 'gcash', 'account_name' => 'Carlo Mendoza', 'account_number' => '09171234567']);
    }
    if ($pesos > 0) {
        deliveredParcel($store, PaymentMethod::Online, $pesos * 100, 0);
    }

    return $store;
}

/** A delivered parcel for the store with the given total and commission. */
function deliveredParcel(Store $store, PaymentMethod $method, int $totalCents, int $commissionCents): void
{
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(), 'user_id' => User::factory()->create()->id,
        'payment_method' => $method,
        'payment_status' => $method === PaymentMethod::Online ? PaymentStatus::Paid : PaymentStatus::Unpaid,
        'items_cents' => $totalCents, 'shipping_cents' => 0, 'total_cents' => $totalCents,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
    ])->save();
    $order->subOrders()->create([
        'number' => $order->number.'-1', 'store_id' => $store->id, 'status' => SubOrderStatus::Delivered,
        'items_cents' => $totalCents, 'shipping_cents' => 0, 'total_cents' => $totalCents,
        'commission_bps' => $commissionCents ? 1000 : 0, 'commission_cents' => $commissionCents,
        'net_cents' => $totalCents - $commissionCents,
    ]);
}

describe('asking for a payout', function () {
    it('copies the account onto the payout and takes it off the balance', function () {
        $store = storeWithBalance(2000);

        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => '1,500'])
            ->assertRedirect('/vendor/earnings')
            ->assertInertiaFlash('toast.message', 'Payout of ₱1,500.00 requested. We’ll email you when it’s sent.');

        $payout = Payout::sole();
        expect($payout->status)->toBe(PayoutStatus::Requested)
            ->and($payout->amount_cents)->toBe(150000)
            ->and($payout->account_provider)->toBe('GCash')
            ->and($payout->account_number)->toBe('09171234567')
            ->and(DB::table('payouts')->value('account_number'))->not->toContain('1234567');

        expect(StoreEarnings::summary($store))->toMatchArray(['requested_cents' => 150000, 'balance_cents' => 50000]);

        $this->get('/vendor/earnings')->assertInertia(fn (Assert $page) => $page
            ->where('payout.blocked', 'open')
            ->where('payout.history.0.account', 'GCash •••• 4567')
            ->missing('payout.history.0.account_number'));
    });

    it('keeps the payout’s account when the seller changes theirs', function () {
        $store = storeWithBalance();
        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => '1000']);
        $store->payoutAccount->update(['type' => 'bank', 'bank_name' => 'BPI', 'account_number' => '1234567890']);

        expect(Payout::sole()->accountLabel())->toBe('GCash •••• 4567');
    });

    it('refuses what the rules don’t allow', function (Closure $setup, mixed $amount, string $message) {
        $store = $setup();

        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => $amount])
            ->assertSessionHasErrors(['amount' => $message]);
    })->with([
        'no account' => [fn () => storeWithBalance(2000, account: false), '1000', 'Add a payout account first, so we know where to send it.'],
        'below the minimum' => [fn () => storeWithBalance(2000), '499.99', 'The smallest payout is ₱500.00.'],
        'more than available' => [fn () => storeWithBalance(2000), '2000.01', 'That’s more than you have available (₱2,000.00).'],
        'not enough to ask' => [fn () => storeWithBalance(300), '500', 'You need at least ₱500.00 available to ask for a payout.'],
        'blank' => [fn () => storeWithBalance(), '', 'Enter how much to pay out, like 1,500.'],
        'words' => [fn () => storeWithBalance(), 'lots', 'Enter an amount in pesos, like 1,500 or 1,500.50.'],
    ]);

    it('allows one open request at a time', function () {
        $store = storeWithBalance(5000);
        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => '1000']);

        $this->post('/vendor/earnings/payouts', ['amount' => '1000'])
            ->assertSessionHasErrors(['amount' => 'You already have a payout on its way. You can ask for another once it’s paid.']);
        expect(Payout::count())->toBe(1);
    });

    it('refuses while the stall owes Cash on Delivery commission', function () {
        $store = storeWithBalance(0);
        // A delivered COD parcel: the stall keeps the cash and owes ₱100.
        deliveredParcel($store, PaymentMethod::CashOnDelivery, 100000, 10000);

        $this->actingAs($store->user)->get('/vendor/earnings')
            ->assertInertia(fn (Assert $page) => $page->where('summary.balance_cents', -10000)->where('payout.blocked', 'below_minimum'));
        $this->post('/vendor/earnings/payouts', ['amount' => '500'])->assertSessionHasErrors('amount');
    });

    it('is only for approved sellers', function (Closure $who) {
        $this->actingAs($who())->post('/vendor/earnings/payouts', ['amount' => '1000'])->assertForbidden();
        expect(Payout::count())->toBe(0);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'suspended store' => [fn () => Store::factory()->suspended()->create()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);
});

describe('the admin payout queue', function () {
    it('lists requests oldest first, with a count in the navigation', function () {
        $older = Payout::factory()->create(['created_at' => now()->subDay()]);
        $newer = Payout::factory()->create();
        Payout::factory()->paid()->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/payouts')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Payouts/Index')
                ->where('status', 'requested')
                ->where('counts', ['requested' => 2, 'paid' => 1, 'declined' => 0, 'owed' => 0, 'settlements' => 0])
                ->where('payouts.data.0.id', $older->id)
                ->where('payouts.data.1.id', $newer->id)
                ->where('adminCounts.pendingPayouts', 2));
    });

    it('shows the full account only while it still has to be sent', function () {
        $payout = Payout::factory()->create(['account_number' => '09189876543']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.payouts.show', $payout))
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Payouts/Show')
                ->where('payout.account.number', '0918 987 6543')
                ->where('can.decide', true));

        $payout->forceFill(['status' => PayoutStatus::Paid, 'reference' => 'X1234', 'decided_at' => now()])->save();
        $this->get(route('admin.payouts.show', $payout))
            ->assertInertia(fn (Assert $page) => $page
                ->where('payout.account.number', 'GCash •••• 6543')
                ->where('can.decide', false));
    });

    it('is closed to everyone but admins', function (Closure $who) {
        $payout = Payout::factory()->create();
        $user = $who() ?? $payout->store->user;

        $this->actingAs($user)->get('/admin/payouts')->assertForbidden();
        $this->get(route('admin.payouts.show', $payout))->assertForbidden();
        $this->put(route('admin.payouts.paid', $payout), ['reference' => 'GC-99999'])->assertForbidden();
        $this->put(route('admin.payouts.decline', $payout), ['reason' => 'Not today, thank you.'])->assertForbidden();

        expect($payout->fresh()->status)->toBe(PayoutStatus::Requested);
    })->with([
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'the seller' => [fn () => null],
        'customer' => [fn () => User::factory()->create()],
    ]);

    it('doesn’t show moderators the Payouts count', function () {
        Payout::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())->get('/admin/stores')
            ->assertInertia(fn (Assert $page) => $page->where('adminCounts.pendingPayouts', 0));
    });

    it('sends guests to sign in', function () {
        $this->get('/admin/payouts')->assertRedirect('/login');
    });
});

describe('deciding a payout', function () {
    it('marks it paid with the reference, logs it and emails the seller', function () {
        Notification::fake();
        $store = storeWithBalance(2000);
        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => '1500']);
        $payout = Payout::sole();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.payouts.paid', $payout), ['reference' => ' GC-0042-7781 '])
            ->assertRedirect('/admin/payouts')
            ->assertInertiaFlash('toast.message', "₱1,500.00 to {$store->name} marked paid. They’ve been emailed.");

        $payout->refresh();
        expect($payout->status)->toBe(PayoutStatus::Paid)
            ->and($payout->reference)->toBe('GC-0042-7781')
            ->and($payout->decided_by)->toBe($admin->id);
        expect(StoreEarnings::summary($store))->toMatchArray(['paid_out_cents' => 150000, 'requested_cents' => 0, 'balance_cents' => 50000]);

        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::PayoutPaid)->and($log->reason)->toBe('₱1,500.00 sent. Reference GC-0042-7781.');

        Notification::assertSentTo($store->user, PayoutPaid::class, function (PayoutPaid $n) use ($store) {
            $mail = $n->toMail($store->user);

            return $mail->subject === 'We sent your ₱1,500.00 payout'
                && str_contains(implode(' ', $mail->introLines), 'GCash •••• 4567')
                && str_contains(implode(' ', $mail->introLines), 'GC-0042-7781');
        });

        // The seller can ask for the next one (₱500 left is the minimum).
        $this->actingAs($store->user)->get('/vendor/earnings')
            ->assertInertia(fn (Assert $page) => $page->where('payout.blocked', null)
                ->where('summary.paid_out_cents', 150000));
    });

    it('declines it with a reason, putting the money back', function () {
        Notification::fake();
        $store = storeWithBalance(2000);
        $this->actingAs($store->user)->post('/vendor/earnings/payouts', ['amount' => '1500']);
        $payout = Payout::sole();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.payouts.decline', $payout), ['reason' => 'The GCash name doesn’t match the store owner.'])
            ->assertRedirect('/admin/payouts');

        expect($payout->fresh()->status)->toBe(PayoutStatus::Declined)
            ->and(StoreEarnings::summary($store)['balance_cents'])->toBe(200000)
            ->and(ModerationLog::sole()->action)->toBe(ModerationAction::PayoutDeclined);

        Notification::assertSentTo($store->user, PayoutDeclined::class, fn (PayoutDeclined $n) => str_contains(
            implode(' ', $n->toMail($store->user)->introLines), 'The GCash name doesn’t match the store owner.'));

        $this->actingAs($store->user)->get('/vendor/earnings')
            ->assertInertia(fn (Assert $page) => $page->where('payout.blocked', null)
                ->where('payout.history.0.decline_reason', 'The GCash name doesn’t match the store owner.'));
    });

    it('decides each payout once', function () {
        Notification::fake();
        $payout = Payout::factory()->paid()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.payouts.decline', $payout), ['reason' => 'Trying to decline a paid one.'])
            ->assertSessionHasErrors(['payout' => 'Someone already handled this payout. Reload to see what was decided.']);

        expect($payout->fresh()->status)->toBe(PayoutStatus::Paid);
        Notification::assertNothingSent();
    });

    it('needs a reference or a reason', function (string $route, array $input, array $errors) {
        $payout = Payout::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put(route($route, $payout), $input)->assertSessionHasErrors($errors);
        expect($payout->fresh()->status)->toBe(PayoutStatus::Requested);
    })->with([
        'no reference' => ['admin.payouts.paid', [], ['reference' => 'Enter the reference number from the bank or GCash transfer.']],
        'short reference' => ['admin.payouts.paid', ['reference' => 'ab'], ['reference' => 'That reference looks too short. Copy it from the transfer receipt.']],
        'no reason' => ['admin.payouts.decline', ['reason' => '  '], ['reason' => 'Tell the seller why, so they can fix it.']],
        'short reason' => ['admin.payouts.decline', ['reason' => 'No.'], ['reason' => 'Say a little more, so the seller knows what to fix.']],
    ]);
});
