{{--
    Phase 01.8.7 — shared "Clean SaaS" application shell (sidebar + header)
    for every authenticated screen: Owner/Employee business pages
    (rendered here via the 5 existing Livewire ->layout('layouts.admin')
    calls — unchanged, zero-touch), the shared /user/profile page (via
    <x-app-layout>, see app/View/Components/AppLayout.php), and the Super
    Admin /admin stub (platform.home.blade.php, now also using
    <x-app-layout> instead of <x-guest-layout>).

    The filename stays "admin.blade.php" (not renamed to avoid touching the
    5 Livewire components' ->layout('layouts.admin') calls) even though
    this is no longer admin-specific — it is the one shared shell for all
    three roles. See docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md for why.

    Role-aware nav/team-name/role-badge below is presentational only — it
    reads the same already-proven App\Tenancy\TenantContext that
    middleware/Policies already computed for this request, purely to
    decide WHAT TO SHOW. It enforces nothing: every route/action behind
    these links is independently guarded by its own middleware/Gate/Policy
    regardless of what this file renders (AGENTS.md §5 — navigation is not
    a security mechanism).
--}}
@php
    // Phase 01.8.9 (D-036): config('app.name', 'Inventura')'s fallback never
    // fires because .env sets APP_NAME=Laravel explicitly — every title was
    // reading "— Laravel". Changing .env is out of scope/requires separate
    // approval, so the application name is hardcoded here instead, in this
    // one shared shell (used by every authenticated screen).
    $__appName = 'Inventura';

    $__tenant = app(\App\Tenancy\ResolveTenant::class)->resolve();
    $__role = $__tenant?->role;
    $__routeName = request()->route()?->getName();

    $__teamName = $__tenant?->teamId
        ? \App\Models\Team::query()->whereKey($__tenant->teamId)->value('name')
        : null;

    $__roleLabels = [
        \App\Enums\AccessRole::SuperAdmin->value => 'Super Admin',
        \App\Enums\AccessRole::Owner->value => 'Vlasnik',
        \App\Enums\AccessRole::Employee->value => 'Zaposlenik',
    ];
    $__roleLabel = $__role ? ($__roleLabels[$__role->value] ?? null) : null;

    $__navItems = [];
    if ($__role === \App\Enums\AccessRole::Owner || $__role === \App\Enums\AccessRole::Employee) {
        $__navItems = [
            ['label' => 'Pregled', 'icon' => 'layout-dashboard', 'href' => route('inventory.dashboard'), 'active' => $__routeName === 'inventory.dashboard'],
            ['label' => 'Artikli', 'icon' => 'package', 'href' => route('products.index'), 'active' => $__routeName === 'products.index'],
            ['label' => 'Nova inventura', 'icon' => 'clipboard-list', 'href' => route('inventories.create'), 'active' => $__routeName === 'inventories.create'],
            ['label' => 'Historija inventura', 'icon' => 'history', 'href' => route('inventories.date'), 'active' => in_array($__routeName, ['inventories.date', 'inventory.show'], true)],
        ];

        if ($__role === \App\Enums\AccessRole::Owner) {
            // Owner-only management screens from the approved roadmap
            // (Phase 03 "Employee Management", and settings — no route for
            // either exists yet). Shown as disabled, non-clickable previews
            // per task instruction, not as dead links to nowhere.
            $__navItems[] = ['label' => 'Zaposlenici', 'icon' => 'users', 'disabled' => true];
            $__navItems[] = ['label' => 'Postavke', 'icon' => 'settings', 'disabled' => true];
        }
    } elseif ($__role === \App\Enums\AccessRole::SuperAdmin) {
        // Deliberately minimal: no tenant data, no team switcher, no
        // object-creation shortcut. The only real Super Admin screen today
        // is the /admin stub itself (Phase 02 not started).
        $__navItems = [
            ['label' => 'Administracija', 'icon' => 'layout-dashboard', 'href' => route('platform.home'), 'active' => $__routeName === 'platform.home'],
        ];
    }

    $__pageMeta = [
        'inventory.dashboard' => ['title' => 'Pregled', 'breadcrumb' => [['label' => 'Pregled']]],
        'products.index' => ['title' => 'Artikli', 'breadcrumb' => [['label' => 'Artikli']]],
        'inventories.create' => ['title' => 'Nova inventura', 'breadcrumb' => [['label' => 'Historija inventura', 'href' => route('inventories.date')], ['label' => 'Nova inventura']]],
        'inventories.date' => ['title' => 'Historija inventura', 'breadcrumb' => [['label' => 'Historija inventura']]],
        'inventory.show' => ['title' => 'Detalji inventure', 'breadcrumb' => [['label' => 'Historija inventura', 'href' => route('inventories.date')], ['label' => 'Detalji inventure']]],
        'profile.show' => ['title' => 'Moj profil', 'breadcrumb' => [['label' => 'Moj profil']]],
        'platform.home' => ['title' => 'Administracija platforme', 'breadcrumb' => [['label' => 'Administracija platforme']]],
    ];
    $__meta = $__pageMeta[$__routeName] ?? ['title' => $__appName, 'breadcrumb' => []];
@endphp
<!DOCTYPE html>
<html lang="bs">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $__meta['title'] }} — {{ $__appName }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body
    class="overflow-x-hidden bg-canvas font-ui text-ink antialiased"
    x-data="{
        sidebarOpen: false,
        isDesktop: window.matchMedia('(min-width: 1024px)').matches,
        init() {
            // Phase 01.8.8.1 fix: crossing the lg breakpoint (resize or
            // device rotation) must reset the mobile drawer — overlay,
            // focus trap and scroll lock are all driven off `sidebarOpen`
            // below, so forcing it false here resets all four at once.
            // Desktop itself never toggles sidebarOpen, so this never
            // affects the always-visible desktop sidebar.
            const query = window.matchMedia('(min-width: 1024px)');
            query.addEventListener('change', (event) => {
                this.isDesktop = event.matches;
                if (this.isDesktop) {
                    this.sidebarOpen = false;
                }
            });
        },
    }"
>

    <div
        x-show="sidebarOpen"
        x-transition.opacity
        class="fixed inset-0 z-30 bg-slate-900/30 lg:hidden"
        x-on:click="sidebarOpen = false"
        style="display: none;"
        aria-hidden="true"
    ></div>

    @include('layouts.partials.sidebar')

    <div class="flex min-h-screen flex-col lg:pl-sidebar">
        @include('layouts.partials.header')

        <main class="flex-1">
            <div class="p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </div>
        </main>
    </div>

    @livewireScripts
</body>

</html>
