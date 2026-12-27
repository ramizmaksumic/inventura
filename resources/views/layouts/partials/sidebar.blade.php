{{--
    Phase 01.8.7 — sidebar primitive, included by layouts/admin.blade.php
    (shares that file's Blade variable scope: $__navItems, $__teamName,
    $__roleLabel, $__routeName — no extra params needed, @include inherits
    the parent view's variables).

    Always `fixed`, sliding off-canvas on mobile (`-translate-x-full` unless
    `sidebarOpen`) and pinned open on large screens (`lg:translate-x-0`
    always wins at that breakpoint regardless of the Alpine-driven class —
    standard Tailwind responsive-override order). `x-trap.inert.noscroll`
    only engages while `sidebarOpen` is true, i.e. only on the mobile
    drawer — it is always false on desktop, so it never traps focus there.
    This mirrors the exact mechanism resources/views/components/modal.blade.php
    already uses for Escape/backdrop/focus-trap/scroll-lock, instead of
    reinventing it.

    Phase 01.8.8.1 accessibility fix: `:inert="!isDesktop && !sidebarOpen"`
    makes the closed mobile drawer itself untabbable (not just visually
    off-screen) — `x-trap` only ever made the *rest of the page* inert
    while trapping, it never touched this element's own reachability when
    closed. On desktop (`isDesktop` true) the expression is always false,
    so the always-visible desktop sidebar is never affected. Returning
    focus to the menu trigger on close is handled automatically by the
    same `x-trap` plugin (it restores whatever had focus before the trap
    engaged — the trigger button, since that's what the user just clicked)
    — already relied upon by the pre-existing `<x-modal>`, not new here.
--}}
<aside
    x-trap.inert.noscroll="sidebarOpen"
    x-on:keydown.escape.window="sidebarOpen = false"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    :inert="!isDesktop && !sidebarOpen"
    class="fixed inset-y-0 left-0 z-40 flex w-sidebar -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-200 ease-in-out lg:translate-x-0"
>
    <div class="flex h-header shrink-0 items-center gap-2 border-b border-line px-5">
        <a
            href="{{ $__role === \App\Enums\AccessRole::SuperAdmin ? route('platform.home') : (in_array($__role, [\App\Enums\AccessRole::Owner, \App\Enums\AccessRole::Employee], true) ? route('inventory.dashboard') : route('landing')) }}"
            class="font-ui text-section-title font-bold text-ink"
        >
            inventura<span class="text-primary">.</span>
        </a>

        <button
            type="button"
            class="ml-auto -mr-1 rounded-button p-1.5 text-muted transition hover:bg-canvas hover:text-ink lg:hidden"
            x-on:click="sidebarOpen = false"
            aria-label="Zatvori meni"
        >
            <x-ui.icon name="panel-left-close" class="size-5" />
        </button>
    </div>

    <div class="border-b border-line px-5 py-4">
        <p class="font-ui text-caption text-muted">Evidencija zaliha i inventure</p>

        @if($__teamName)
            <p class="mt-2 truncate font-ui text-label font-semibold text-ink">{{ $__teamName }}</p>
        @endif

        @if($__roleLabel)
            <x-ui.data.badge variant="primary" class="mt-2">{{ $__roleLabel }}</x-ui.data.badge>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Glavna navigacija">
        <div class="flex flex-col gap-1">
            @foreach($__navItems as $__item)
                @if(! empty($__item['disabled']))
                    <span
                        class="flex h-11 items-center gap-3 rounded-button px-3 font-ui text-label font-medium text-muted opacity-60"
                        aria-disabled="true"
                    >
                        <x-ui.icon :name="$__item['icon']" class="size-5 shrink-0" />
                        <span class="truncate">{{ $__item['label'] }}</span>
                        <x-ui.data.badge variant="neutral" class="ml-auto shrink-0">Uskoro</x-ui.data.badge>
                    </span>
                @else
                    <x-ui.nav.nav-item
                        :icon="$__item['icon']"
                        :active="$__item['active']"
                        href="{{ $__item['href'] }}"
                        x-on:click="sidebarOpen = false"
                    >
                        {{ $__item['label'] }}
                    </x-ui.nav.nav-item>
                @endif
            @endforeach
        </div>
    </nav>

    <div class="shrink-0 border-t border-line p-3">
        <x-ui.nav.nav-item
            icon="user"
            href="{{ route('profile.show') }}"
            :active="$__routeName === 'profile.show'"
            x-on:click="sidebarOpen = false"
        >
            Moj profil
        </x-ui.nav.nav-item>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="flex h-11 w-full items-center gap-3 rounded-button px-3 font-ui text-label font-medium text-muted transition hover:bg-canvas hover:text-ink"
            >
                <x-ui.icon name="log-out" class="size-5 shrink-0" />
                Odjava
            </button>
        </form>
    </div>
</aside>
