<?php

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PhRegion;
use App\Enums\SubOrderStatus;
use App\Models\Order;
use App\Models\PayoutAccount;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\StoreEarnings;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 8, step 2: what a stall has earned (online), owes (Cash on Delivery
| commission) and has pending, and where its payouts go.
*/

/**
 * A parcel for the store: ₱1,000 of items, ₱100 shipping, 10% commission
 * (₱100), so the stall earns ₱1,000.
 */
function earning(Store $store, PaymentMethod $method, SubOrderStatus $status, PaymentStatus $paid = PaymentStatus::Paid): SubOrder
{
    $order = new Order;
    $order->forceFill([
        'number' => Order::newNumber(),
        'user_id' => User::factory()->create()->id,
        'payment_method' => $method,
        'payment_status' => $method === PaymentMethod::Online ? $paid : PaymentStatus::Unpaid,
        'items_cents' => 100000, 'shipping_cents' => 10000, 'total_cents' => 110000,
        'recipient_name' => 'Ana Reyes', 'phone' => '09171234567', 'street' => '12 Mabini St.',
        'barangay' => 'San Antonio', 'city' => 'Quezon City', 'province' => 'Metro Manila',
        'region' => PhRegion::Ncr, 'postal_code' => '1105',
    ])->save();

    return $order->subOrders()->create([
        'number' => $order->number.'-1', 'store_id' => $store->id, 'status' => $status,
        'items_cents' => 100000, 'shipping_cents' => 10000, 'total_cents' => 110000,
        'commission_bps' => 1000, 'commission_cents' => 10000, 'net_cents' => 100000,
    ]);
}

describe('the balance', function () {
    it('counts delivered online parcels as available and the rest as pending', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::Online, SubOrderStatus::Delivered);
        earning($store, PaymentMethod::Online, SubOrderStatus::Shipped);
        earning($store, PaymentMethod::Online, SubOrderStatus::Pending);

        expect(StoreEarnings::summary($store))->toMatchArray([
            'available_cents' => 100000,
            'pending_cents' => 200000,
            'cod_owed_cents' => 0,
            'balance_cents' => 100000,
            'sales_cents' => 110000,
            'commission_cents' => 10000,
        ]);
    });

    it('takes delivered Cash on Delivery commission off the balance', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::Online, SubOrderStatus::Delivered);
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Delivered);
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Processing);

        expect(StoreEarnings::summary($store))->toMatchArray([
            'available_cents' => 100000,
            'cod_owed_cents' => 10000,
            'cod_pending_cents' => 10000,
            'balance_cents' => 90000,
            'sales_cents' => 220000,
        ]);
    });

    it('goes below zero when the stall owes more than it has earned', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Delivered);
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Delivered);

        expect(StoreEarnings::summary($store)['balance_cents'])->toBe(-20000);
    });

    it('ignores cancelled parcels, unpaid or failed online orders, and other stores', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::Online, SubOrderStatus::Cancelled);
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Cancelled);
        earning($store, PaymentMethod::Online, SubOrderStatus::Pending, PaymentStatus::Unpaid);
        earning($store, PaymentMethod::Online, SubOrderStatus::Cancelled, PaymentStatus::Failed);
        earning(Store::factory()->approved()->create(), PaymentMethod::Online, SubOrderStatus::Delivered);

        expect(StoreEarnings::summary($store))->toMatchArray([
            'available_cents' => 0, 'pending_cents' => 0, 'cod_owed_cents' => 0, 'balance_cents' => 0, 'sales_cents' => 0,
        ]);
    });

    it('counts a partly refunded order’s other parcels', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::Online, SubOrderStatus::Delivered, PaymentStatus::Refunded);

        expect(StoreEarnings::summary($store)['available_cents'])->toBe(100000);
    });
});

describe('the earnings page', function () {
    it('shows the summary and each parcel with its state', function () {
        $store = Store::factory()->approved()->create(['commission_bps' => 800]);
        $online = earning($store, PaymentMethod::Online, SubOrderStatus::Delivered);
        $cod = earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Shipped);

        $this->actingAs($store->user)->get('/vendor/earnings')
            ->assertInertia(fn (Assert $page) => $page->component('Vendor/Earnings')
                ->where('summary.balance_cents', 100000)
                ->where('summary.cod_pending_cents', 10000)
                ->where('rate', '8%')
                ->where('account', null)
                ->has('parcels.data', 2)
                ->where('parcels.data', fn ($rows) => collect($rows)->pluck('state', 'number')->all() === [
                    $cod->number => 'cod_pending',
                    $online->number => 'available',
                ] || collect($rows)->pluck('state', 'number')->sortKeys()->all() === collect([$cod->number => 'cod_pending', $online->number => 'available'])->sortKeys()->all()));
    });

    it('filters by state', function (string $show, array $expected) {
        $store = Store::factory()->approved()->create();
        $parcels = [
            'available' => earning($store, PaymentMethod::Online, SubOrderStatus::Delivered),
            'pending' => earning($store, PaymentMethod::Online, SubOrderStatus::Processing),
            'cod' => earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Delivered),
        ];

        $this->actingAs($store->user)->get("/vendor/earnings?show={$show}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', $show)
                ->where('parcels.data', fn ($rows) => collect($rows)->pluck('number')->sort()->values()->all()
                    === collect($expected)->map(fn ($k) => $parcels[$k]->number)->sort()->values()->all()));
    })->with([
        'available' => ['available', ['available']],
        'pending' => ['pending', ['pending']],
        'cash on delivery' => ['cod', ['cod']],
        'all' => ['all', ['available', 'pending', 'cod']],
    ]);

    it('falls back to all for an unknown filter', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->get('/vendor/earnings?show=everything')
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'all'));
    });

    it('puts the balance on the seller dashboard', function () {
        $store = Store::factory()->approved()->create();
        earning($store, PaymentMethod::CashOnDelivery, SubOrderStatus::Delivered);

        $this->actingAs($store->user)->get('/vendor')
            ->assertInertia(fn (Assert $page) => $page->where('earnings.balance_cents', -10000));
    });

    it('is only for approved sellers', function (Closure $who, string $expect) {
        $response = $this->actingAs($who())->get('/vendor/earnings');
        $expect === 'redirect' ? $response->assertRedirect() : $response->assertForbidden();
    })->with([
        'customer' => [fn () => User::factory()->create(), 'forbidden'],
        'pending store' => [fn () => Store::factory()->create()->user, 'forbidden'],
        'suspended store' => [fn () => Store::factory()->suspended()->create()->user, 'forbidden'],
        'moderator' => [fn () => User::factory()->moderator()->create(), 'forbidden'],
        'admin' => [fn () => User::factory()->admin()->create(), 'forbidden'],
    ]);

    it('sends guests to sign in', function () {
        $this->get('/vendor/earnings')->assertRedirect('/login');
        $this->get('/vendor/payout-account')->assertRedirect('/login');
    });
});

describe('the payout account', function () {
    it('saves a bank account, encrypted, and shows only the last four digits', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->put('/vendor/payout-account', [
            'type' => 'bank', 'bank_name' => ' BDO ', 'account_name' => 'Carlo Mendoza', 'account_number' => '0012-3456 7890',
        ])->assertRedirect('/vendor/earnings')->assertInertiaFlash('toast.message', 'Payout account saved.');

        $account = $store->payoutAccount()->sole();
        expect($account->only('type', 'bank_name', 'account_name', 'account_number'))
            ->toBe(['type' => 'bank', 'bank_name' => 'BDO', 'account_name' => 'Carlo Mendoza', 'account_number' => '001234567890'])
            ->and(DB::table('payout_accounts')->value('account_number'))->not->toContain('1234567890')
            ->and($account->label())->toBe('BDO •••• 7890');

        $this->get('/vendor/payout-account')->assertInertia(fn (Assert $page) => $page
            ->where('account.masked_number', '•••• 7890')
            ->missing('account.account_number'));
        $this->get('/vendor/earnings')->assertInertia(fn (Assert $page) => $page
            ->where('account', ['label' => 'BDO •••• 7890', 'account_name' => 'Carlo Mendoza']));
    });

    it('saves a GCash number in any common format, replacing the bank account', function () {
        $store = Store::factory()->approved()->create();
        $store->payoutAccount()->create(['type' => 'bank', 'bank_name' => 'BPI', 'account_name' => 'X', 'account_number' => '1234567890']);

        $this->actingAs($store->user)->put('/vendor/payout-account', [
            'type' => 'gcash', 'bank_name' => 'BPI', 'account_name' => 'Carlo Mendoza', 'account_number' => '+63 917 123 4567',
        ])->assertRedirect();

        $account = PayoutAccount::sole();
        expect($account->type)->toBe('gcash')
            ->and($account->bank_name)->toBeNull()
            ->and($account->account_number)->toBe('09171234567')
            ->and($account->label())->toBe('GCash •••• 4567');
    });

    it('explains what’s wrong', function (array $input, array $errors) {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->put('/vendor/payout-account', $input)->assertSessionHasErrors($errors);
        expect(PayoutAccount::count())->toBe(0);
    })->with([
        'nothing' => [[], ['type' => 'Choose a bank account or GCash.', 'account_name' => 'Enter the name on the account, exactly as the bank or GCash has it.']],
        'no bank' => [['type' => 'bank', 'account_name' => 'A', 'account_number' => '12345678'], ['bank_name' => 'Enter your bank, like BDO or BPI.']],
        'short account number' => [['type' => 'bank', 'bank_name' => 'BDO', 'account_name' => 'A', 'account_number' => '1234'], ['account_number' => 'Enter the account number as digits only, 8 to 16 of them.']],
        'letters' => [['type' => 'bank', 'bank_name' => 'BDO', 'account_name' => 'A', 'account_number' => 'ABCD12345678'], ['account_number' => 'Enter the account number as digits only, 8 to 16 of them.']],
        'not a mobile number' => [['type' => 'gcash', 'account_name' => 'A', 'account_number' => '028123456'], ['account_number' => 'Enter a GCash number like 0917 123 4567.']],
        'no GCash number' => [['type' => 'gcash', 'account_name' => 'A'], ['account_number' => 'Enter your GCash number.']],
    ]);

    it('is only for approved sellers, each for their own store', function () {
        $this->actingAs(User::factory()->create())->put('/vendor/payout-account', [
            'type' => 'gcash', 'account_name' => 'A', 'account_number' => '09171234567',
        ])->assertForbidden();
        $this->actingAs(User::factory()->moderator()->create())->get('/vendor/payout-account')->assertForbidden();

        expect(PayoutAccount::count())->toBe(0);
    });
});
