<?php

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 1, step 1: the /sell landing page and a user's store application
| (apply, follow, edit, resend). Approving and rejecting is staff work (step 2).
*/

beforeEach(fn () => Storage::fake('public'));

/** A complete, valid application. */
function application(array $overrides = []): array
{
    return [
        'name' => 'Kape Bukid',
        'slug' => 'kape-bukid',
        'tagline' => 'Small-lot arabica roasted every Monday',
        'description' => 'We grow and roast arabica on our family farm in La Trinidad, Benguet.',
        'contact_email' => 'hello@kapebukid.example',
        'contact_phone' => '0917 123 4567',
        'address_street' => '12 Km 5',
        'address_barangay' => 'Betag',
        'address_city' => 'La Trinidad',
        'address_province' => 'Benguet',
        'address_region' => 'CAR',
        'address_postal_code' => '2601',
        ...$overrides,
    ];
}

describe('the sell page', function () {
    it('offers the one next step for whoever is looking', function (Closure $who, string $next) {
        $user = $who();
        if ($user) {
            $this->actingAs($user);
        }

        $this->get('/sell')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Sell')
                ->where('next', $next));
    })->with([
        'guest' => [fn () => null, 'sign-up'],
        'unconfirmed email' => [fn () => User::factory()->unverified()->create(), 'confirm-email'],
        'customer' => [fn () => User::factory()->create(), 'apply'],
        'moderator' => [fn () => User::factory()->moderator()->create(), 'apply'],
        'admin' => [fn () => User::factory()->admin()->create(), 'apply'],
        'has applied' => [fn () => Store::factory()->create()->user, 'application'],
    ]);

    it('summarises an existing application', function () {
        $store = Store::factory()->rejected()->create(['name' => 'Luwad Studio']);

        $this->actingAs($store->user)->get('/sell')
            ->assertInertia(fn (Assert $page) => $page
                ->where('application.name', 'Luwad Studio')
                ->where('application.status', 'rejected')
                ->where('application.status_label', 'Not approved'));
    });
});

describe('applying', function () {
    it('sends guests to log in, then back to the form', function () {
        $this->get('/sell/apply')->assertRedirect('/login');
        $this->post('/sell/apply', application())->assertRedirect('/login');
    });

    it('asks for a confirmed email first', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/sell/apply')
            ->assertRedirect(route('verification.notice'));
    });

    it('shows an empty form', function () {
        $this->actingAs(User::factory()->create())
            ->get('/sell/apply')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/StoreApplication/Form')
                ->where('application', null));
    });

    it('creates a pending store for the applicant', function (Closure $makeUser) {
        $user = $makeUser();

        $this->actingAs($user)
            ->post('/sell/apply', application([
                'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
                'banner' => UploadedFile::fake()->image('banner.jpg', 1600, 400),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sell.application'))
            ->assertInertiaFlash('toast.message', 'Application sent. We’ll email you when it’s reviewed.');

        $store = $user->store()->first();
        expect($store)
            ->name->toBe('Kape Bukid')
            ->status->toBe(StoreStatus::Pending)
            ->stall_number->toBeNull()
            ->submitted_at->not->toBeNull()
            ->contact_phone->toBe('09171234567');
        Storage::disk('public')->assertExists([$store->logo_path, $store->banner_path]);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('ignores status, stall number and owner sent with the form', function () {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/sell/apply', application([
            'status' => 'approved',
            'stall_number' => 1,
            'user_id' => $other->id,
            'rejection_reason' => 'x',
        ]));

        expect(Store::sole())
            ->user_id->toBe($user->id)
            ->status->toBe(StoreStatus::Pending)
            ->stall_number->toBeNull()
            ->rejection_reason->toBeNull();
    });

    it('allows one store per user', function () {
        $store = Store::factory()->create();

        $this->actingAs($store->user)->get('/sell/apply')->assertForbidden();
        $this->actingAs($store->user)->post('/sell/apply', application(['slug' => 'another']))->assertForbidden();
        expect(Store::count())->toBe(1);
    });

    it('explains each problem in plain words', function (array|Closure $input, string $field, string $message) {
        Store::factory()->create(['slug' => 'taken']);

        // File fakes are built inside the test, once the app is up.
        $this->actingAs(User::factory()->create())
            ->from('/sell/apply')
            ->post('/sell/apply', application(value($input)))
            ->assertRedirect('/sell/apply')
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no name' => [['name' => ''], 'name', 'Enter your store’s name.'],
        'address with spaces' => [['slug' => 'Kape Bukid!'], 'slug', 'Use only lowercase letters, numbers and single hyphens, like kape-bukid.'],
        'address taken' => [['slug' => 'taken'], 'slug', 'Another store has this web address. Try adding your town, like kape-bukid-benguet.'],
        'description too short' => [['description' => 'Coffee.'], 'description', 'Write a little more about your store, at least 40 characters.'],
        'no way to reach you' => [['contact_email' => '', 'contact_phone' => ''], 'contact_email', 'Give us an email or a phone number so we can reach you.'],
        'not a PH number' => [['contact_phone' => '555-0100'], 'contact_phone', 'Enter a Philippine number like 0917 123 4567 or +63 917 123 4567.'],
        'postal code' => [['address_postal_code' => '26011'], 'address_postal_code', 'Postal codes are 4 digits, like 1800.'],
        'logo too small' => [fn () => ['logo' => UploadedFile::fake()->image('logo.png', 100, 100)], 'logo', 'The logo needs to be at least 200 × 200 pixels.'],
        'logo not an image' => [fn () => ['logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')], 'logo', 'The logo must be a JPG, PNG or WebP image.'],
        'banner too narrow' => [fn () => ['banner' => UploadedFile::fake()->image('banner.png', 800, 300)], 'banner', 'The banner needs to be at least 1200 × 300 pixels.'],
    ]);

    it('accepts an email or a phone number on its own', function (array $contact) {
        $this->actingAs(User::factory()->create())
            ->post('/sell/apply', application($contact))
            ->assertSessionHasNoErrors();
    })->with([
        'email only' => [['contact_phone' => '']],
        'phone only, international' => [['contact_email' => '', 'contact_phone' => '+63 917 123 4567']],
    ]);

    it('runs the human check when it is on', function () {
        config(['services.turnstile.enabled' => true, 'services.turnstile.secret_key' => 'secret']);
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false])]);

        $this->actingAs(User::factory()->create())
            ->post('/sell/apply', application(['turnstile_token' => 'bad']))
            ->assertSessionHasErrors('turnstile_token');

        expect(Store::count())->toBe(0);
    });
});

describe('following the application', function () {
    it('sends people without one to the sell page', function () {
        $this->actingAs(User::factory()->create())
            ->get('/sell/application')
            ->assertRedirect('/sell');
    });

    it('shows the owner where it stands and whether they can still edit', function (string $state, bool $canEdit) {
        $factory = Store::factory();
        $store = ($state === 'pending' ? $factory : $factory->{$state}())->create();

        $this->actingAs($store->user)
            ->get('/sell/application')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/StoreApplication/Show')
                ->where('application.status', $state)
                ->where('application.name', $store->name)
                ->where('can.edit', $canEdit)
                ->missing('application.user_id'));
    })->with([
        'in review' => ['pending', true],
        'not approved' => ['rejected', true],
        'approved' => ['approved', false],
        'suspended' => ['suspended', false],
    ]);

    it('shows the rejection reason', function () {
        $store = Store::factory()->rejected('Add photos of your workshop.')->create();

        $this->actingAs($store->user)->get('/sell/application')
            ->assertInertia(fn (Assert $page) => $page->where('application.rejection_reason', 'Add photos of your workshop.'));
    });

    it('shares the owner’s store for the account menu', function () {
        $store = Store::factory()->create(['name' => 'Habi Lane']);

        $this->actingAs($store->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.store', ['name' => 'Habi Lane', 'status' => 'pending']));

        $this->actingAs(User::factory()->create())->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.store', null));
    });
});

describe('editing and resending', function () {
    it('opens the form with the application filled in', function () {
        $store = Store::factory()->create();

        $this->actingAs($store->user)
            ->get('/sell/application/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/StoreApplication/Form')
                ->where('application.slug', $store->slug));
    });

    it('keeps an edited application in review and replaces the logo', function () {
        $store = Store::factory()->create(['slug' => 'kape-bukid', 'logo_path' => 'stores/old.png']);
        Storage::disk('public')->put('stores/old.png', 'old');
        $submitted = $store->submitted_at;

        $this->actingAs($store->user)
            ->put('/sell/application', application([
                'tagline' => 'Now with light roasts',
                'logo' => UploadedFile::fake()->image('new.png', 300, 300),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sell.application'))
            ->assertInertiaFlash('toast.message', 'Application updated.');

        $store->refresh();
        expect($store->tagline)->toBe('Now with light roasts')
            ->and($store->status)->toBe(StoreStatus::Pending)
            ->and($store->submitted_at->equalTo($submitted))->toBeTrue();
        Storage::disk('public')->assertMissing('stores/old.png');
        Storage::disk('public')->assertExists($store->logo_path);
    });

    it('sends a rejected application back into review', function () {
        $store = Store::factory()->rejected()->create(['submitted_at' => now()->subWeek()]);

        $this->actingAs($store->user)
            ->put('/sell/application', application(['slug' => $store->slug]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Application sent again. We’ll email you when it’s reviewed.');

        $store->refresh();
        expect($store->status)->toBe(StoreStatus::Pending)
            ->and($store->rejection_reason)->toBeNull()
            ->and($store->submitted_at->isToday())->toBeTrue();
    });

    it('locks the application once a decision is final', function (string $state) {
        $store = Store::factory()->{$state}()->create();

        $this->actingAs($store->user)->get('/sell/application/edit')->assertForbidden();
        $this->actingAs($store->user)->put('/sell/application', application())->assertForbidden();
    })->with(['approved', 'suspended']);

    it('lets nobody edit an application they do not have', function () {
        Store::factory()->create();

        $this->actingAs(User::factory()->create())->get('/sell/application/edit')->assertRedirect('/sell');
        $this->actingAs(User::factory()->create())->put('/sell/application', application())->assertForbidden();
    });
});
