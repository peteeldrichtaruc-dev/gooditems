<?php

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\User;
use App\Notifications\SettlementRecorded;
use App\Notifications\SettlementVoided;
use App\Support\SettlementDetails;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Money a store sends Gooditems for the Cash on Delivery commission it owes:
| recorded by admins (capped at what's owed), voided with a reason, and shown
| to the seller with where to pay.
*/

function settlementInput(array $overrides = []): array
{
    return [
        'amount' => '150.00',
        'method' => 'gcash',
        'reference' => '5012 887 341',
        'received_on' => now('Asia/Manila')->toDateString(),
        'note' => '',
        ...$overrides,
    ];
}

function recordedSettlement(Store $store, int $cents = 10000): Settlement
{
    $settlement = new Settlement(['amount_cents' => $cents, 'method' => 'gcash', 'reference' => 'REF-1', 'received_on' => now()->toDateString()]);
    $settlement->store()->associate($store);
    $settlement->save();

    return $settlement;
}

describe('recording a settlement', function () {
    it('raises the balance, is logged and emails the seller', function () {
        Notification::fake();
        $store = owingStore(30000);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.settlements.store', $store), settlementInput(['amount' => '₱150', 'note' => 'First half']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $settlement = Settlement::sole();
        expect($settlement)
            ->amount_cents->toBe(15000)
            ->method->toBe('gcash')
            ->note->toBe('First half')
            ->recorded_by->toBe($admin->id);
        expect(StoreEarnings::summary($store))
            ->settled_cents->toBe(15000)
            ->balance_cents->toBe(-15000);

        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::SettlementRecorded)
            ->and($log->reason)->toContain('₱150.00')->toContain('5012 887 341');
        Notification::assertSentTo($store->user, SettlementRecorded::class,
            fn ($n) => str_contains($n->toMail($store->user)->render(), 'You still owe ₱150.00'));
    });

    it('can clear the whole amount owed', function () {
        Notification::fake();
        $store = owingStore(30000);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settlements.store', $store), settlementInput(['amount' => '300']))
            ->assertSessionHasNoErrors();

        expect(StoreEarnings::summary($store)['balance_cents'])->toBe(0);
        Notification::assertSentTo($store->user, SettlementRecorded::class,
            fn ($n) => str_contains($n->toMail($store->user)->render(), 'You don’t owe anything now.'));
    });

    it('is capped at what the store owes', function () {
        $store = owingStore(30000);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settlements.store', $store), settlementInput(['amount' => '300.01']))
            ->assertSessionHasErrors(['amount' => 'That’s more than '.$store->name.' owes (₱300.00). Enter up to that amount.']);
        expect(Settlement::count())->toBe(0);
    });

    it('is refused when the store owes nothing', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settlements.store', $store), settlementInput())
            ->assertSessionHasErrors(['amount' => "{$store->name} doesn’t owe anything right now."]);
    });

    it('checks what was entered', function (array $input, string $field, string $message) {
        $store = owingStore();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settlements.store', $store), settlementInput($input))
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no amount' => [['amount' => ''], 'amount', 'Enter the amount received, like 1,500.'],
        'not pesos' => [['amount' => 'abc'], 'amount', 'Enter an amount in pesos, like 1,500 or 1,500.50.'],
        'zero' => [['amount' => '0'], 'amount', 'Enter an amount above ₱0.'],
        'unknown method' => [['method' => 'cash'], 'method', 'Choose GCash or bank transfer.'],
        'no reference' => [['reference' => '  '], 'reference', 'Enter the reference number from the receipt.'],
        'future date' => [['received_on' => now('Asia/Manila')->addDays(2)->toDateString()], 'received_on', 'The date can’t be in the future.'],
        'too long ago' => [['received_on' => now()->subYears(2)->toDateString()], 'received_on', 'That’s more than a year ago. Check the date.'],
    ]);

    it('is for admins only', function (?string $who) {
        $store = owingStore();
        $user = match ($who) {
            'moderator' => User::factory()->moderator()->create(),
            'customer' => User::factory()->create(),
            'the seller' => $store->user,
            default => null,
        };

        $response = ($user ? $this->actingAs($user) : $this)->post(route('admin.settlements.store', $store), settlementInput());

        $user ? $response->assertForbidden() : $response->assertRedirect(route('login'));
        expect(Settlement::count())->toBe(0);
    })->with(['guest' => [null], 'customer' => ['customer'], 'the seller' => ['the seller'], 'moderator' => ['moderator']]);
});

describe('voiding a settlement', function () {
    it('stops it counting, keeps it on record, logs it and tells the seller', function () {
        Notification::fake();
        $store = owingStore(30000);
        $settlement = recordedSettlement($store, 10000);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settlements.void', $settlement), ['reason' => 'Recorded twice by mistake.'])
            ->assertRedirect()->assertSessionHasNoErrors();

        expect($settlement->fresh())
            ->voided_at->not->toBeNull()
            ->voided_by->toBe($admin->id)
            ->void_reason->toBe('Recorded twice by mistake.');
        expect(StoreEarnings::summary($store))->settled_cents->toBe(0)->balance_cents->toBe(-30000);
        expect(ModerationLog::sole()->action)->toBe(ModerationAction::SettlementVoided);
        Notification::assertSentTo($store->user, SettlementVoided::class);
    });

    it('needs a reason, and only once', function () {
        $store = owingStore();
        $settlement = recordedSettlement($store);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settlements.void', $settlement), ['reason' => 'No.'])
            ->assertSessionHasErrors(['reason' => 'Say a little more, so the seller understands.']);

        $settlement->forceFill(['voided_at' => now()])->save();
        $this->actingAs($admin)->put(route('admin.settlements.void', $settlement), ['reason' => 'Recorded twice by mistake.'])
            ->assertForbidden();
    });

    it('is for admins only', function () {
        $store = owingStore();
        $settlement = recordedSettlement($store);

        foreach ([User::factory()->moderator()->create(), $store->user, User::factory()->create()] as $user) {
            $this->actingAs($user)->put(route('admin.settlements.void', $settlement), ['reason' => 'Recorded twice by mistake.'])
                ->assertForbidden();
        }
        expect($settlement->fresh()->voided_at)->toBeNull();
    });
});

describe('where admins see it', function () {
    it('shows what a store owes on its page to admins, and nothing to moderators', function () {
        $store = owingStore(30000);
        recordedSettlement($store, 10000);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.stores.show', $store))
            ->assertInertia(fn (Assert $page) => $page
                ->where('money.owed_cents', 20000)
                ->where('money.settled_cents', 10000)
                ->has('money.settlements', 1)
                ->where('money.settlements.0.reference', 'REF-1'));

        $this->actingAs(User::factory()->moderator()->create())
            ->get(route('admin.stores.show', $store))
            ->assertInertia(fn (Assert $page) => $page->where('money', null));
    });

    it('lists stores that owe, largest first, and the settlements', function () {
        $small = owingStore(5000);
        $big = owingStore(40000);
        recordedSettlement($big, 10000);
        Store::factory()->approved()->create(); // owes nothing

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.payouts.index', ['status' => 'owed']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Payouts/Index')
                ->where('counts.owed', 2)
                ->where('counts.settlements', 1)
                ->has('owing', 2)
                ->where('owing.0.id', $big->id)
                ->where('owing.0.owed_cents', 30000)
                ->where('owing.1.id', $small->id));

        $this->actingAs($admin)
            ->get(route('admin.payouts.index', ['status' => 'settlements']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('settlements.data', 1)
                ->where('settlements.data.0.store.name', $big->name));
    });

    it('logs settlements in the money tab, out of moderators’ sight', function () {
        $store = owingStore();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.settlements.store', $store), settlementInput());

        $this->actingAs($admin)->get(route('admin.log', ['type' => 'money']))
            ->assertInertia(fn (Assert $page) => $page->where('logs.data.0.subject.label', '₱150.00 settlement'));
        $this->actingAs(User::factory()->moderator()->create())->get(route('admin.log'))
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    });
});

describe('payment details in settings', function () {
    it('saves and logs where stores pay', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.settlement'), [
            'gcash_number' => '+63 917 123 4567', 'gcash_name' => 'Gooditems Market Inc.',
            'bank_name' => '', 'bank_account_name' => '', 'bank_account_number' => '',
        ])->assertSessionHasNoErrors();

        expect(SettlementDetails::all())->toMatchArray(['gcash_number' => '09171234567', 'bank_account_number' => '']);
        expect(SettlementDetails::forSellers())->gcash->toBe(['number' => '0917 123 4567', 'name' => 'Gooditems Market Inc.'])->bank->toBeNull();
        expect(ModerationLog::sole()->action)->toBe(ModerationAction::SettlementDetailsChanged);
    });

    it('needs each way complete', function () {
        $this->actingAs(User::factory()->admin()->create())->put(route('admin.settings.settlement'), [
            'gcash_number' => '0917', 'gcash_name' => '',
            'bank_name' => 'BPI', 'bank_account_name' => '', 'bank_account_number' => '12',
        ])->assertSessionHasErrors([
            'gcash_number' => 'Enter a GCash number like 0917 123 4567.',
            'gcash_name' => 'Enter the name on the GCash account.',
            'bank_account_name' => 'Enter the name on the bank account.',
            'bank_account_number' => 'Enter the account number as digits only, 8 to 16 of them.',
        ]);
    });

    it('is for admins only', function () {
        $this->actingAs(User::factory()->moderator()->create())
            ->put(route('admin.settings.settlement'), ['gcash_number' => '09171234567', 'gcash_name' => 'X'])
            ->assertForbidden();
    });
});

describe('what the seller sees', function () {
    it('shows what they owe, where to pay and what they paid', function () {
        SettlementDetails::put(['gcash_number' => '09171234567', 'gcash_name' => 'Gooditems Market Inc.']);
        $store = owingStore(30000);
        recordedSettlement($store, 10000);
        $voided = recordedSettlement($store, 5000);
        $voided->forceFill(['voided_at' => now(), 'void_reason' => 'Recorded twice by mistake.'])->save();

        $this->actingAs($store->user)->get(route('vendor.earnings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.balance_cents', -20000)
                ->where('summary.settled_cents', 10000)
                ->where('settle.gcash.number', '0917 123 4567')
                ->where('settle.bank', null)
                ->where('settle.email', config('gooditems.contact.sellers_email'))
                ->has('settlements', 2)
                ->where('settlements.0.voided', true)
                ->where('settlements.0.recorded_by', null) // staff names stay with staff
                ->where('settlements.1.voided', false));
    });

    it('lets a store paid back down ask for a payout again', function () {
        $store = owingStore(10000);
        $store->payoutAccount()->create(['type' => 'gcash', 'account_name' => 'Carlo Mendoza', 'account_number' => '09171234567']);

        $this->actingAs($store->user)->get(route('vendor.earnings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('payout.blocked', 'below_minimum'));

        recordedSettlement($store, 10000);
        expect(StoreEarnings::summary($store)['balance_cents'])->toBe(0);
    });
});
