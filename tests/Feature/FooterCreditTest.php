<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The storefront footer's © year and "Designed and built by …" credit.
*/

it('shows the credit linked to the configured address', function () {
    config(['gooditems.credit' => ['name' => 'Ana Reyes', 'url' => 'https://ana.example/']]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('footer.credit', ['name' => 'Ana Reyes', 'url' => 'https://ana.example/']));
});

it('uses the default credit', function () {
    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('footer.credit', [
            'name' => 'Pete Eldrich Taruc',
            'url' => 'https://www.peteeldrichtaruc.dev/',
        ]));
});

it('hides the credit when the name is empty', function () {
    config(['gooditems.credit.name' => '']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('footer.credit', null));
});

it('shows only the name when the address is empty or not a web address', function (string $url) {
    config(['gooditems.credit' => ['name' => 'Ana Reyes', 'url' => $url]]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('footer.credit.url', null));
})->with(['empty' => [''], 'not a web address' => ['javascript:alert(1)']]);

it('dates the © line in Manila time', function () {
    // 31 December, 17:00 UTC is already New Year's Day in Manila.
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 17, 0, 0, 'UTC'));

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('footer.year', 2027));
});

it('renders the credit link in the page HTML', function () {
    config(['gooditems.credit' => ['name' => 'Ana Reyes', 'url' => 'https://ana.example/']]);

    // Without SSR in tests, the HTML carries the page data the footer renders from.
    $this->get('/')->assertOk()->assertSee('https:\/\/ana.example\/', false)->assertSee('Ana Reyes');
});
