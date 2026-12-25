<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <meta name="theme-color" content="#0B3D2E">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        <!-- Scripts -->
        @routes(null, \Illuminate\Support\Facades\Vite::cspNonce())
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        {{-- SSR head (page <title>, meta) when SSR is on; the fallback title only without it. --}}
        <x-inertia::head>
            <title data-inertia>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-surface font-sans text-ink antialiased">
        @inertia
    </body>
</html>
