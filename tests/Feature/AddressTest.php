<?php

use App\Enums\PhRegion;
use App\Models\Address;
use App\Models\Store;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 5, step 1: the shopper's saved delivery addresses.
*/

function addressInput(array $overrides = []): array
{
    return [
        'label' => 'Home',
        'recipient_name' => 'Lia Mendoza',
        'phone' => '0917 123 4567',
        'street' => 'Unit 4B, 18 Kalantiaw Street',
        'barangay' => 'Loyola Heights',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'region' => 'NCR',
        'postal_code' => '1108',
        'is_default' => false,
        ...$overrides,
    ];
}

describe('who can use the address book', function () {
    it('sends guests to sign in', function (string $method, string $url) {
        $this->{$method}($url)->assertRedirect('/login');
    })->with([
        'list' => ['get', '/account/addresses'],
        'form' => ['get', '/account/addresses/new'],
        'save' => ['post', '/account/addresses'],
    ]);

    it('is open to every signed-in role', function (Closure $who) {
        $this->actingAs($who())->get('/account/addresses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Account/Addresses/Index'));
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'unconfirmed' => [fn () => User::factory()->unverified()->create()],
        'vendor' => [fn () => Store::factory()->approved()->create()->user],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);

    it('never shows or changes someone else’s address, staff included', function (Closure $who) {
        $theirs = Address::factory()->create();
        $user = $who();

        $this->actingAs($user)->get('/account/addresses')
            ->assertInertia(fn (Assert $page) => $page->where('addresses', []));
        $this->actingAs($user)->get("/account/addresses/{$theirs->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/account/addresses/{$theirs->id}", addressInput())->assertForbidden();
        $this->actingAs($user)->patch("/account/addresses/{$theirs->id}/default")->assertForbidden();
        $this->actingAs($user)->delete("/account/addresses/{$theirs->id}")->assertForbidden();

        expect($theirs->fresh()->street)->not->toBe('Unit 4B, 18 Kalantiaw Street');
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'moderator' => [fn () => User::factory()->moderator()->create()],
        'admin' => [fn () => User::factory()->admin()->create()],
    ]);
});

describe('adding an address', function () {
    it('saves it, tidies the phone, and makes the first one the default', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', addressInput(['phone' => '+63 917-123-4567']))
            ->assertRedirect('/account/addresses')
            ->assertInertiaFlash('toast.message', 'Address saved.');

        $address = $user->addresses()->sole();
        expect($address->phone)->toBe('09171234567')
            ->and($address->region)->toBe(PhRegion::Ncr)
            ->and($address->is_default)->toBeTrue();
    });

    it('keeps one default when another is chosen', function () {
        $user = User::factory()->create();
        $home = Address::factory()->for($user)->default()->create();

        $this->actingAs($user)->post('/account/addresses', addressInput(['label' => 'Office', 'is_default' => true]));

        expect($home->fresh()->is_default)->toBeFalse()
            ->and($user->addresses()->where('is_default', true)->sole()->label)->toBe('Office');
    });

    it('offers the name and the default on the form', function () {
        $user = User::factory()->create(['name' => 'Bea Cruz']);

        $this->actingAs($user)->get('/account/addresses/new')->assertInertia(fn (Assert $page) => $page
            ->component('Account/Addresses/Form')
            ->where('defaults', ['recipient_name' => 'Bea Cruz', 'is_default' => true])
            ->has('regions', count(PhRegion::cases())));
    });

    it('explains each problem', function (array $input, string $field, string $message) {
        $this->actingAs(User::factory()->create())
            ->post('/account/addresses', addressInput($input))
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no name' => [['recipient_name' => ''], 'recipient_name', 'Enter who will receive the parcel.'],
        'no phone' => [['phone' => ''], 'phone', 'Enter a mobile number so the courier can call on delivery.'],
        'landline' => [['phone' => '02 8123 4567'], 'phone', 'Enter a Philippine mobile number like 0917 123 4567 or +63 917 123 4567.'],
        'no street' => [['street' => ''], 'street', 'Enter the house or unit number and street.'],
        'no barangay' => [['barangay' => ''], 'barangay', 'Enter the barangay.'],
        'no city' => [['city' => ''], 'city', 'Enter the city or municipality.'],
        'no province' => [['province' => ''], 'province', 'Enter the province. For Metro Manila, enter Metro Manila.'],
        'no region' => [['region' => ''], 'region', 'Choose the region.'],
        'unknown region' => [['region' => 'Region 99'], 'region', 'Choose a region from the list.'],
        'short postal code' => [['postal_code' => '110'], 'postal_code', 'Postal codes are 4 digits, like 1800.'],
    ]);

    it('accepts the common ways of writing a mobile number', function (string $phone) {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', addressInput(['phone' => $phone]))->assertSessionHasNoErrors();

        expect($user->addresses()->sole()->phone)->toBe('09171234567');
    })->with(['09171234567', '0917 123 4567', '+639171234567', '639171234567', '9171234567', '(0917) 123-4567']);
});

describe('changing addresses', function () {
    it('edits an address', function () {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->default()->create();

        $this->actingAs($user)->get("/account/addresses/{$address->id}/edit")
            ->assertInertia(fn (Assert $page) => $page->where('address.id', $address->id));
        $this->actingAs($user)->put("/account/addresses/{$address->id}", addressInput(['city' => 'Pasig City']))
            ->assertRedirect('/account/addresses');

        expect($address->fresh()->city)->toBe('Pasig City');
    });

    it('makes another address the default', function () {
        $user = User::factory()->create();
        $home = Address::factory()->for($user)->default()->create();
        $office = Address::factory()->for($user)->create(['label' => 'Office']);

        $this->actingAs($user)->patch("/account/addresses/{$office->id}/default")->assertRedirect();

        expect($office->fresh()->is_default)->toBeTrue()
            ->and($home->fresh()->is_default)->toBeFalse();
        $this->actingAs($user)->get('/account/addresses')
            ->assertInertia(fn (Assert $page) => $page->where('addresses.0.label', 'Office'));
    });

    it('passes the default on when the default is deleted', function () {
        $user = User::factory()->create();
        $home = Address::factory()->for($user)->default()->create();
        $office = Address::factory()->for($user)->create();

        $this->actingAs($user)->delete("/account/addresses/{$home->id}")->assertRedirect('/account/addresses');

        expect(Address::find($home->id))->toBeNull()
            ->and($office->fresh()->is_default)->toBeTrue();
    });

    it('lists the address book, default first, without other people’s', function () {
        $user = User::factory()->create();
        Address::factory()->for($user)->create(['label' => 'Office']);
        Address::factory()->for($user)->default()->create(['label' => 'Home', 'phone' => '09171234567']);
        Address::factory()->create();

        $this->actingAs($user)->get('/account/addresses')->assertInertia(fn (Assert $page) => $page
            ->has('addresses', 2)
            ->where('addresses.0.label', 'Home')
            ->where('addresses.0.phone', '0917 123 4567')
            ->where('addresses.0.region', 'NCR (Metro Manila)')
            ->where('addresses.0.is_default', true));
    });
});
