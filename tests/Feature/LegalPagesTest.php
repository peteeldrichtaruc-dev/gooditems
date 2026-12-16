<?php

use App\Models\Store;
use App\Models\User;
use App\Support\Legal;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Terms of Use, Seller Agreement, Privacy Policy and Returns & Refunds Policy (resources/legal, App\Support\Legal),
| with names and emails from config/gooditems.php › contact.
*/

beforeEach(fn () => config(['services.turnstile.enabled' => false]));

it('shows each document to anyone, indexable', function (string $path, string $key, string $title) {
    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Legal')
            ->where('document.key', $key)
            ->where('document.title', $title)
            ->where('document.version', Legal::version($key))
            ->where('meta.robots', null)
            ->where('meta.canonical', url($path))
            ->has('document.toc', fn (Assert $toc) => $toc->each(fn (Assert $item) => $item->hasAll(['id', 'title'])))
            ->has('documents', 4));
})->with([
    ['/terms', 'terms', 'Terms of Use'],
    ['/seller-terms', 'seller-terms', 'Seller Agreement'],
    ['/privacy', 'privacy', 'Privacy Policy'],
    ['/refunds', 'refunds', 'Returns & Refunds Policy'],
]);

it('fills in names, emails and figures from config', function () {
    config([
        'app.name' => 'Palengke',
        'gooditems.contact.legal_name' => 'Palengke Trading Inc.',
        'gooditems.contact.support_email' => 'help@palengke.example',
        'gooditems.contact.privacy_email' => 'dpo@palengke.example',
        'gooditems.contact.legal_email' => 'law@palengke.example',
        'gooditems.contact.sellers_email' => 'stalls@palengke.example',
        'gooditems.contact.business_address' => '1 Rizal Ave, Manila',
    ]);

    $privacy = $this->get('/privacy')->assertOk();
    $privacy->assertInertia(fn (Assert $page) => $page
        ->where('contact.privacy_email', 'dpo@palengke.example')
        ->where('document.html', fn (string $html) => str_contains($html, 'Data Protection Officer, Palengke')
            && str_contains($html, '<a href="mailto:dpo@palengke.example">dpo@palengke.example</a>')
            && str_contains($html, 'Palengke Trading Inc.')
            && str_contains($html, '1 Rizal Ave, Manila')
            && ! str_contains($html, '{')
            && ! str_contains($html, 'gooditems.ph')));

    $this->get('/terms')->assertInertia(fn (Assert $page) => $page
        ->where('document.html', fn (string $html) => str_contains($html, 'mailto:help@palengke.example')
            && str_contains($html, 'mailto:law@palengke.example')
            && ! str_contains($html, '{')));

    $this->get('/seller-terms')->assertInertia(fn (Assert $page) => $page
        ->where('document.html', fn (string $html) => str_contains($html, 'mailto:stalls@palengke.example')
            && str_contains($html, '<strong>10%</strong>')
            && str_contains($html, '₱500.00')));
});

it('uses the defaults when .env sets nothing', function () {
    expect(config('gooditems.contact'))->toMatchArray([
        'support_email' => env('SUPPORT_EMAIL', 'support@gooditems.ph'),
        'privacy_email' => env('PRIVACY_EMAIL', 'privacy@gooditems.ph'),
    ]);
    expect(Legal::contact())->toHaveKeys(['legal_name', 'support_email', 'privacy_email', 'legal_email', 'sellers_email', 'business_address']);
});

it('shares the contact details for the footer', function () {
    config(['gooditems.contact.support_email' => 'help@palengke.example']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('contact.support_email', 'help@palengke.example'));
});

it('strips raw HTML from the source', function () {
    expect(Legal::document('terms')['html'])->not->toContain('<script');
});

it('records the Terms version on sign-up', function () {
    $this->post('/register', [
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $user = User::where('email', 'ana@example.com')->sole();
    expect($user->terms_version)->toBe(Legal::version('terms'))
        ->and($user->terms_accepted_at)->not->toBeNull();
});

it('needs the Seller Agreement ticked on a first application', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/sell/apply', application(['accept_seller_terms' => null]))
        ->assertSessionHasErrors(['accept_seller_terms' => 'Tick the box to agree to the Seller Agreement.']);
    expect($user->store()->exists())->toBeFalse();

    $this->actingAs($user)->post('/sell/apply', application())->assertSessionHasNoErrors();
    $store = $user->store()->sole();
    expect($store->seller_terms_version)->toBe(Legal::version('seller-terms'))
        ->and($store->seller_terms_accepted_at)->not->toBeNull();
});

it('shows the commission next to the checkbox', function () {
    $this->actingAs(User::factory()->create())->get('/sell/apply')
        ->assertInertia(fn (Assert $page) => $page->where('commission', '10%'));
});

it('doesn’t ask again when an application is corrected', function () {
    $store = Store::factory()->create();

    $this->actingAs($store->user)
        ->put('/sell/application', application(['slug' => $store->slug, 'accept_seller_terms' => null]))
        ->assertSessionHasNoErrors();
});
