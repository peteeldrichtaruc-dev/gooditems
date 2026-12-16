<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Styled error pages (resources/js/Pages/Error.vue).
*/

beforeEach(function () {
    config(['app.debug' => false]);

    Route::middleware('web')->group(function () {
        Route::get('/test-error/{status}', fn (int $status) => abort($status));
        Route::get('/test-crash', fn () => throw new RuntimeException('Boom'));
    });
});

function inertiaHeaders(): array
{
    return ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];
}

it('shows the styled page for an address that doesn’t exist', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
            ->where('appName', config('app.name'))
            // SSR needs the route list even though the shared props never ran.
            ->has('ziggy.routes')
            ->where('ziggy.location', url('/no-such-page')));
});

it('shows it for a product that isn’t there', function () {
    $this->get('/products/not-a-product')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

it('shows it when a customer opens the admin area', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403)->where('auth.user.name', fn ($n) => $n !== null));
});

it('shows it for the other statuses', function (int $status) {
    $this->get("/test-error/{$status}")
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', $status));
})->with([403, 404, 419, 429, 500, 503]);

it('shows it for a server error without leaking the message', function () {
    $response = $this->get('/test-crash')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));

    expect($response->getContent())->not->toContain('Boom');
});

it('keeps the debug page for server errors while debugging', function () {
    config(['app.debug' => true]);

    $this->get('/test-crash')->assertStatus(500)->assertHeaderMissing('X-Inertia');
    expect(fn () => $this->get('/test-crash')->assertInertia(fn ($p) => $p))->toThrow(Exception::class);
});

it('opens the same page during an Inertia visit', function () {
    $this->get('/products/not-a-product', inertiaHeaders())
        ->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Error')
        ->assertJsonPath('props.status', 404);
});

it('leaves an expired Inertia form to the page', function () {
    $this->get('/test-error/419', inertiaHeaders())
        ->assertStatus(419)
        ->assertHeaderMissing('X-Inertia');
});

it('answers JSON requests with JSON', function () {
    $this->getJson('/no-such-page')->assertNotFound()->assertJsonStructure(['message']);
});

it('keeps the wait time when someone is over a limit', function () {
    config(['services.turnstile.enabled' => false]);
    foreach (range(1, 60) as $n) {
        $this->get('/products?q=mug');
    }

    $this->get('/products?q=mug')
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 429));
});
