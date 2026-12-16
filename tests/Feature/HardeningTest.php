<?php

use App\Models\User;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Support\SessionKey;

/*
| Chunk 12, step 3: security headers, rate limits, queued auth emails, health.
*/

/** The exact toast for the wait left on the limiter that just tripped. */
function tooManyTries(): string
{
    $flash = session()->get(SessionKey::FLASH_DATA, []);

    expect($flash['toast']['message'] ?? '')->toMatch('/^Too many tries\. Wait (\d+ seconds?|\d+ minutes?), then try again\.$/');

    return $flash['toast']['message'];
}

describe('security headers', function () {
    it('sends the security headers and a report-only policy by default', function () {
        $response = $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Strict-Transport-Security');

        $policy = $response->headers->get('Content-Security-Policy-Report-Only');
        expect($policy)
            ->toContain("default-src 'self'")
            ->toContain('https://challenges.cloudflare.com')
            ->toContain("frame-ancestors 'none'")
            ->toContain("object-src 'none'")
            ->toContain('report-uri '.route('csp-report'));
    });

    it('puts the same nonce on the page scripts as in the policy', function () {
        $response = $this->get('/')->assertOk();

        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy-Report-Only'), $match);
        expect($match[1] ?? null)->not->toBeNull();

        // Ziggy's inline routes script carries it (Vite's tags are skipped in tests).
        expect($response->getContent())->toContain('nonce="'.$match[1].'"');
    });

    it('enforces the policy when switched on', function () {
        config(['security.csp_enforce' => true]);

        $this->get('/')->assertOk()
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    });

    it('sends HSTS over HTTPS when switched on', function () {
        config(['security.hsts' => true]);

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    });

    it('allows images from the media disk’s own address', function () {
        Storage::fake('r2');
        config(['filesystems.media' => 'r2', 'filesystems.disks.r2.url' => 'https://media.example.ph']);

        expect($this->get('/')->headers->get('Content-Security-Policy-Report-Only'))
            ->toContain("img-src 'self' data: blob: https://media.example.ph;");
    });

    it('logs policy reports in both formats', function () {
        Log::spy();
        Log::shouldReceive('channel')->with('csp')->andReturnSelf();

        $this->postJson('/csp-report', ['csp-report' => [
            'document-uri' => 'https://gooditems.test/', 'effective-directive' => 'script-src-elem', 'blocked-uri' => 'https://evil.example/a.js',
        ]])->assertNoContent();

        $this->postJson('/csp-report', [['type' => 'csp-violation', 'body' => [
            'documentURL' => 'https://gooditems.test/basket', 'effectiveDirective' => 'img-src', 'blockedURL' => 'https://cdn.example/x.png',
        ]]])->assertNoContent();

        $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/json'], 'not json')->assertNoContent();

        Log::shouldHaveReceived('warning')->with('CSP violation', Mockery::on(fn ($c) => $c['blocked'] === 'https://evil.example/a.js' && $c['directive'] === 'script-src-elem'));
        Log::shouldHaveReceived('warning')->with('CSP violation', Mockery::on(fn ($c) => $c['page'] === 'https://gooditems.test/basket' && $c['directive'] === 'img-src'));
    });
});

describe('rate limits', function () {
    beforeEach(fn () => config(['services.turnstile.enabled' => false]));

    it('slows down sign-ups from one address with a toast', function () {
        foreach (range(1, 5) as $n) {
            $this->post('/register', [
                'name' => "Person {$n}", 'email' => "person{$n}@example.com",
                'password' => 'password', 'password_confirmation' => 'password',
            ]);
            auth()->logout();
        }

        $this->from('/register')->post('/register', [
            'name' => 'Person 6', 'email' => 'person6@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect('/register')
            ->assertInertiaFlash('toast.type', 'error')
            ->assertInertiaFlash('toast.message', tooManyTries());

        expect(User::where('email', 'person6@example.com')->exists())->toBeFalse();
    });

    it('takes at most three reset requests a minute for one address', function () {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@example.com']);

        foreach (range(1, 3) as $n) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => 'ana@example.com']);
        }
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'ANA@example.com'])
            ->assertInertiaFlash('toast.message', tooManyTries());

        // Laravel's password broker also sends one email a minute per account.
        Notification::assertSentToTimes($user, QueuedResetPassword::class, 1);
    });

    it('limits searches, not browsing', function () {
        foreach (range(1, 60) as $n) {
            $this->get('/products?q=mug')->assertOk();
        }

        $this->get('/products?q=mug')->assertStatus(429);
        $this->from('/products')->get('/products?q=mug', ['X-Inertia' => 'true'])
            ->assertRedirect('/products')
            ->assertInertiaFlash('toast.message', tooManyTries());

        // Browsing without a search term carries on.
        $this->get('/products')->assertOk();
    });
});

describe('emails sent by the queue', function () {
    it('queues the confirmation and password reset emails', function () {
        Notification::fake();
        config(['services.turnstile.enabled' => false]);

        $this->post('/register', [
            'name' => 'Lia Mendoza', 'email' => 'lia@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);
        $lia = User::where('email', 'lia@example.com')->firstOrFail();
        Notification::assertSentTo($lia, QueuedVerifyEmail::class);

        auth()->logout();
        $this->post('/forgot-password', ['email' => 'lia@example.com']);
        Notification::assertSentTo($lia, QueuedResetPassword::class);

        expect(new QueuedVerifyEmail)->toBeInstanceOf(ShouldQueue::class)
            ->and(new QueuedResetPassword('token'))->toBeInstanceOf(ShouldQueue::class);
    });

    it('queues every app email', function () {
        $notifications = collect([...glob(app_path('Notifications/*.php')), ...glob(app_path('Notifications/Auth/*.php'))])
            ->map(fn (string $file) => 'App\\Notifications\\'.str_replace(['/', '.php'], ['\\', ''], str($file)->after(app_path('Notifications/'))));

        expect($notifications)->not->toBeEmpty();
        $notifications->each(fn (string $class) => expect(is_subclass_of($class, ShouldQueue::class))->toBeTrue("{$class} isn't queued"));
    });
});

it('reports healthy when the database answers', function () {
    $this->get('/up')->assertOk();
});
