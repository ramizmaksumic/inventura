<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            // Phase 01.8.9 (D-036): same fix and same centralized, per-route
            // pattern as layouts/admin.blade.php — config('app.name', ...)'s
            // fallback never fires because .env sets APP_NAME=Laravel
            // explicitly (out of scope to change here), so every guest
            // screen previously showed a bare "Laravel" tab title with no
            // per-page distinction at all.
            $__appName = 'Inventura';
            $__guestRouteName = request()->route()?->getName();
            $__guestTitles = [
                'login' => 'Prijava',
                'password.request' => 'Zaboravljena lozinka',
                'password.reset' => 'Nova lozinka',
                'password.confirm' => 'Potvrda lozinke',
                'two-factor.login' => 'Dvofaktorska provjera',
                'access.password' => 'Promjena lozinke',
                'access.unavailable' => 'Pristup nedostupan',
            ];
            $__guestTitle = $__guestTitles[$__guestRouteName] ?? null;
        @endphp

        <title>{{ $__guestTitle ? $__guestTitle.' — '.$__appName : $__appName }}</title>

        {{-- Phase 01.8.8.5: dropped the external fonts.bunny.net Figtree link —
             Inter is already self-hosted via resources/css/app.css (Phase 01.8
             Foundation Finalization), loaded below like every other screen. --}}

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Styles -->
        @livewireStyles
    </head>
    <body>
        <div class="font-ui text-ink antialiased">
            {{ $slot }}
        </div>

        @livewireScripts
    </body>
</html>
