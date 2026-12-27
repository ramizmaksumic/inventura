{{--
    Phase 01.8.7 — header primitive, included by layouts/admin.blade.php
    (shares its Blade scope: $__meta). Account dropdown reuses the existing
    <x-dropdown> (Jetstream scaffold, Alpine x-data="{ open:false }" +
    @click.away/@close.stop) instead of a new implementation — only the
    trigger/content markup inside it is new, per the same
    reuse-don't-duplicate approach as resources/views/components/ui/overlays/*
    (see docs/DESIGN_SYSTEM.md §5.3).

    Phase 01.8.8.1 fix: dropped the separate <h1>{{ $__meta['title'] }}</h1>
    that used to sit right below the breadcrumb — on a single-level page
    (e.g. "Pregled") the breadcrumb's own current-page item already said
    the exact same word directly above the h1, i.e. the "duplicated
    title"/"breadcrumb repetition" this phase was asked to fix. The real,
    prominent page title now lives in each page's own content (e.g. the
    dashboard's <x-ui.layout.page-header> "Pregled poslovanja") — the
    header keeps only the lightweight breadcrumb trail. $__meta['title']
    is still used for the <title> tag in admin.blade.php, unaffected.
--}}
<header class="sticky top-0 z-20 flex h-header shrink-0 items-center gap-3 border-b border-line bg-surface px-4 sm:px-6 lg:px-8">
    <button
        type="button"
        class="rounded-button p-1.5 text-muted transition hover:bg-canvas hover:text-ink lg:hidden"
        x-on:click="sidebarOpen = true"
        aria-label="Otvori meni"
    >
        <x-ui.icon name="panel-left-open" class="size-5" />
    </button>

    <div class="min-w-0 flex-1">
        @if(! empty($__meta['breadcrumb']))
            <x-ui.nav.breadcrumb :items="$__meta['breadcrumb']" />
        @endif
    </div>

    <x-dropdown align="right" width="60">
        <x-slot name="trigger">
            <button
                type="button"
                class="flex shrink-0 items-center gap-2 rounded-button px-2 py-1.5 transition hover:bg-canvas"
            >
                <x-ui.nav.avatar :name="auth()->user()->name" size="sm" />
                <span class="hidden font-ui text-label font-medium text-ink sm:block">{{ auth()->user()->name }}</span>
                {{-- Phase 01.8.8.1 fix: explicit dropdown affordance — nothing
                     previously signalled that the avatar+name was clickable. --}}
                <x-ui.icon name="chevron-down" class="size-4 shrink-0 text-muted" />
            </button>
        </x-slot>

        <x-slot name="content">
            <a
                href="{{ route('profile.show') }}"
                class="flex items-center gap-2 px-4 py-2 font-ui text-body text-ink transition hover:bg-canvas"
            >
                <x-ui.icon name="user" class="size-4 shrink-0 text-muted" />
                Moj profil
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center gap-2 px-4 py-2 text-left font-ui text-body text-ink transition hover:bg-canvas"
                >
                    <x-ui.icon name="log-out" class="size-4 shrink-0 text-muted" />
                    Odjava
                </button>
            </form>
        </x-slot>
    </x-dropdown>
</header>
