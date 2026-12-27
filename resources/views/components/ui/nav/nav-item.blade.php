@props([
    'active' => false,
    'icon' => null,
])

{{--
    Standalone primitive for the future sidebar (Phase 01.8.7) — not wired
    into navigation-menu.blade.php yet, per the Phase 01.8.4-6 constraint
    not to redesign existing navigation.
--}}

<a
    {{ $attributes->merge([
        'class' => 'flex h-11 items-center gap-3 rounded-button px-3 font-ui text-label font-medium transition '
            . ($active ? 'bg-primary-subtle text-primary' : 'text-muted hover:bg-canvas hover:text-ink'),
    ]) }}
    @if($active) aria-current="page" @endif
>
    @if($icon)
        <x-ui.icon :name="$icon" class="size-5 shrink-0" />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
