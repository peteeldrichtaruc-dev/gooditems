<?php

use App\Http\Middleware\EnsureStaffHasTwoFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LocalOnly;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SignOutSuspendedUsers;
use App\Support\DemoBanner;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Tighten\Ziggy\Ziggy;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware(['web', 'auth', 'can:access-admin', 'staff.two-factor'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            // Each group in routes/vendor.php adds its own gate (access-vendor or fulfil-orders).
            Route::middleware(['web', 'auth', 'staff.two-factor'])
                ->prefix('vendor')
                ->name('vendor.')
                ->group(base_path('routes/vendor.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Signed by PayMongo instead (checked in the controller).
        $middleware->validateCsrfTokens(except: ['webhooks/paymongo']);

        $middleware->alias([
            'local-only' => LocalOnly::class,
            'staff.two-factor' => EnsureStaffHasTwoFactor::class,
        ]);

        // Behind a proxy (production: Caddy → nginx), trust its X-Forwarded-* headers
        // so links are https:// and secure cookies work. Set only by compose.prod.yaml,
        // as a real environment variable: this runs before .env is loaded.
        if (is_string($proxies = getenv('TRUSTED_PROXIES')) && $proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Every response, including error pages for unknown addresses (which never
        // reach the web group).
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            SignOutSuspendedUsers::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sentry, when SENTRY_LARAVEL_DSN is set (production). Without it nothing is sent.
        Integration::handles($exceptions);

        // Over a rate limit: a toast with the wait on the page they were on, not
        // an error page. Plain page loads (and APIs) keep the 429 response.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || ($request->isMethod('GET') && ! $request->header('X-Inertia'))) {
                return null;
            }

            $seconds = max(1, (int) ($e->getHeaders()['Retry-After'] ?? 60));
            $wait = $seconds < 60 ? "{$seconds} ".str('second')->plural($seconds) : ceil($seconds / 60).' '.str('minute')->plural((int) ceil($seconds / 60));
            Inertia::flash('toast', ['type' => 'error', 'message' => "Too many tries. Wait {$wait}, then try again."]);

            return back(303);
        });

        // Styled error pages (resources/js/Pages/Error.vue) instead of Laravel's
        // plain ones. With APP_DEBUG on, server errors keep the debug page.
        $exceptions->respond(function (SymfonyResponse $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if (! in_array($status, [403, 404, 419, 429, 500, 503], true)
                || $request->expectsJson()
                || $request->is('webhooks/*', 'csp-report')
                || ($status >= 500 && config('app.debug'))
                // Inertia requests that expire are handled on the page (a toast to reload).
                || ($status === 419 && $request->header('X-Inertia'))) {
                return $response;
            }

            // If the styled page can't be drawn (the database is down, say), keep Laravel's plain one.
            try {
                // Only its own props: the shared ones may be missing (unknown addresses skip
                // the web middleware). SSR needs the route list (ziggy) to render.
                return Inertia::render('Error', [
                    'status' => $status,
                    'appName' => config('app.name'),
                    'demoBanner' => DemoBanner::text(),
                    'ziggy' => [...(new Ziggy)->toArray(), 'location' => $request->url()],
                ])
                    ->toResponse($request)
                    ->setStatusCode($status)
                    ->withHeaders(array_filter(['Retry-After' => $response->headers->get('Retry-After')]));
            } catch (Throwable) {
                return $response;
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
