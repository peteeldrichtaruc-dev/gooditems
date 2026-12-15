<?php

use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 1, step 3: the seller dashboard (/vendor, owners of approved stores
| only), the store profile with its shipping fee, and the public store page.
*/

beforeEach(fn () => Storage::fake('public'));

/** A valid store profile for $store, with overrides. */
function profile(Store $store, array $overrides = []): array
{
    return [
        ...$store->only(['name', 'tagline', 'description', 'contact_email', 'contact_phone',
            'address_street', 'address_barangay', 'address_city', 'address_province',
            'address_region', 'address_postal_code']),
        'shipping_fee' => '120',
        ...$overrides,
    ];
}

describe('who can open the seller dashboard', function () {
    it('opens for the owner of an approved store, whatever their role', function (Closure $owner) {
        $store = Store::factory()->approved()->for($owner())->create();

        $this->actingAs($store->user)->get('/vendor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Dashboard')
                ->where('store.name', $store->name)
                ->where('auth.can.accessVendor', true));
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('stays closed without an approved store', function (Closure $who) {
        $user = $who();

        $this->actingAs($user)->get('/vendor')->assertForbidden();
        $this->actingAs($user)->get('/vendor/store')->assertForbidden();
        $this->actingAs($user)->put('/vendor/store', ['name' => 'x'])->assertForbidden();
    })->with([
        'no store' => [fn () => User::factory()->create()],
        'staff without a store' => [fn () => User::factory()->admin()->create()],
        'pending' => [fn () => Store::factory()->create()->user],
        'rejected' => [fn () => Store::factory()->rejected()->create()->user],
        'suspended' => [fn () => Store::factory()->suspended()->create()->user],
    ]);

    it('sends guests to log in', function () {
        $this->get('/vendor')->assertRedirect('/login');
    });

    it('shares the ability for the account menu', function () {
        $this->actingAs(Store::factory()->approved()->create()->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.accessVendor', true));
        $this->actingAs(Store::factory()->create()->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.accessVendor', false));
    });
});

describe('the dashboard', function () {
    it('lists what is left to set up', function () {
        $store = Store::factory()->approved()->create(['logo_path' => 'stores/logo.png']);

        $this->actingAs($store->user)->get('/vendor')
            ->assertInertia(fn (Assert $page) => $page
                ->where('checklist.0', ['key' => 'logo', 'label' => 'Add your logo', 'done' => true])
                ->where('checklist.1.done', false)
                ->where('checklist.2', ['key' => 'shipping', 'label' => 'Set your shipping fee', 'done' => false])
                ->where('store.shipping_fee_cents', null));
    });
});

describe('the store profile', function () {
    it('shows the profile with the fee in pesos', function () {
        $store = Store::factory()->approved()->create();
        $store->shipping_fee_cents = 12050;
        $store->save();

        $this->actingAs($store->user)->get('/vendor/store')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/StoreProfile')
                ->where('store.shipping_fee', '120.50')
                ->where('store.slug', $store->slug)
                ->missing('store.status'));
    });

    it('saves details, images and the fee in centavos', function (string $typed, int $centavos) {
        $store = Store::factory()->approved()->create(['logo_path' => 'stores/old.png']);
        Storage::disk('public')->put('stores/old.png', 'old');

        $this->actingAs($store->user)
            ->put('/vendor/store', profile($store, [
                'tagline' => 'Now roasting light, too',
                'shipping_fee' => $typed,
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vendor.store.edit'))
            ->assertInertiaFlash('toast.message', 'Store profile saved.');

        $store->refresh();
        expect($store->tagline)->toBe('Now roasting light, too')
            ->and($store->shipping_fee_cents)->toBe($centavos);
        Storage::disk('public')->assertMissing('stores/old.png');
        Storage::disk('public')->assertExists($store->logo_path);
    })->with([
        'whole pesos' => ['120', 12000],
        'centavos' => ['120.5', 12050],
        'with a comma and peso sign' => ['₱1,000.00', 100000],
        'free' => ['0', 0],
    ]);

    it('keeps the web address, status and stall number', function () {
        $store = Store::factory()->approved()->create(['slug' => 'kape-bukid']);
        $stall = $store->stall_number;

        $this->actingAs($store->user)->put('/vendor/store', profile($store, [
            'slug' => 'something-else',
            'status' => 'suspended',
            'stall_number' => 999,
        ]))->assertSessionHasNoErrors();

        expect($store->fresh())
            ->slug->toBe('kape-bukid')
            ->status->value->toBe('approved')
            ->stall_number->toBe($stall);
    });

    it('lets the fee stay unset until the seller sets it', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->put('/vendor/store', profile($store, ['shipping_fee' => null]))
            ->assertSessionHasNoErrors();

        expect($store->fresh()->shipping_fee_cents)->toBeNull();
    });

    it('explains a fee it can’t take', function (?string $fee, string $message) {
        $store = Store::factory()->approved()->create();
        $store->shipping_fee_cents = 10000;
        $store->save();

        $this->actingAs($store->user)->from('/vendor/store')
            ->put('/vendor/store', profile($store, ['shipping_fee' => $fee]))
            ->assertSessionHasErrors(['shipping_fee' => $message]);

        expect($store->fresh()->shipping_fee_cents)->toBe(10000);
    })->with([
        'blanked once set' => [null, 'Set your shipping fee. Enter 0 if shipping is free.'],
        'not a number' => ['free', 'Enter the fee in pesos, like 120 or 120.50.'],
        'three decimals' => ['120.505', 'Enter the fee in pesos, like 120 or 120.50.'],
        'negative' => ['-5', 'Enter the fee in pesos, like 120 or 120.50.'],
        'over the limit' => ['1000.01', 'Keep the shipping fee at ₱1,000.00 or less. Write to us if your items need more.'],
    ]);

    it('validates the details like the application does', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->from('/vendor/store')
            ->put('/vendor/store', profile($store, ['name' => '', 'address_postal_code' => '12']))
            ->assertSessionHasErrors([
                'name' => 'Enter your store’s name.',
                'address_postal_code' => 'Postal codes are 4 digits, like 1800.',
            ]);
    });
});

describe('the public store page', function () {
    it('shows an approved store without private details', function () {
        $store = Store::factory()->approved()->create([
            'slug' => 'kape-bukid', 'address_city' => 'La Trinidad', 'address_province' => 'Benguet',
        ]);

        $this->get('/stores/kape-bukid')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Store')
                ->where('store.name', $store->name)
                ->where('store.stall', $store->stall_number)
                ->where('store.town', 'La Trinidad, Benguet')
                ->where('products', [])
                ->where('isOwner', false)
                ->missing('store.contact_email')
                ->missing('store.contact_phone')
                ->missing('store.address_street'));
    });

    it('tells the owner it is their store', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs($store->user)->get("/stores/{$store->slug}")
            ->assertInertia(fn (Assert $page) => $page->where('isOwner', true));
    });

    it('does not exist for stores that are not open', function (string $state) {
        $factory = Store::factory();
        $store = ($state === 'pending' ? $factory : $factory->{$state}())->create();

        $this->get("/stores/{$store->slug}")->assertNotFound();
        // Not even for the owner or staff: it isn't public yet.
        $this->actingAs($store->user)->get("/stores/{$store->slug}")->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get("/stores/{$store->slug}")->assertNotFound();
    })->with(['pending', 'rejected', 'suspended']);

    it('returns 404 for an unknown store', function () {
        $this->get('/stores/nobody-here')->assertNotFound();
    });
});

describe('money', function () {
    it('turns pesos into centavos without floats', function (string $pesos, int $centavos) {
        expect(Money::pesosToCentavos($pesos))->toBe($centavos)
            ->and(Money::centavosToPesos($centavos))->toBe(number_format($centavos / 100, 2, '.', ''));
    })->with([
        ['0', 0], ['0.1', 10], ['0.01', 1], ['19.99', 1999], ['1,299.00', 129900], ['₱ 85', 8500],
    ]);
});
