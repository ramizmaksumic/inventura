@props([
    'variant' => 'primary', // primary | secondary | danger | ghost
    'type' => 'submit',
    'loading' => false,
    'href' => null,
])

{{--
    Single component covering every button state from the task list
    (Primary/Secondary/Danger/Ghost/Disabled/Loading) via props, per the
    explicit instruction not to split states into separate files.

    - Disabled: pass a plain `disabled` attribute (or `:disabled="$cond"`)
      like any native button — no special prop needed, $attributes already
      forwards it and the `disabled:` Tailwind variants below key off the
      real :disabled pseudo-class.
    - Loading: `loading` shows a spinner and forces `disabled`, for
      server-controlled state. For Livewire-driven loading during a
      request, combine with wire:loading.attr="disabled" / wire:target as
      usual — those are just attributes and pass through untouched.
    - Fully compatible with wire:click, wire:loading, wire:target,
      wire:model (on the rare button-as-field case) and Alpine x-on/@click,
      since nothing here intercepts $attributes.
    - `href` (Phase 01.8.8.1): renders an <a> instead of a <button>, same
      classes, for a button-styled navigation link (e.g. a page-header
      primary action pointing at an existing route) — native <button> has
      no href behaviour, so this was previously unusable for links. No
      existing caller passed `href` before this, so nothing changes for
      them. `loading` has no meaning on a link and is ignored in that case.
--}}

@php
$base = 'inline-flex items-center justify-center gap-2 h-11 px-4 rounded-button font-ui text-label font-medium transition '
    . 'focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 '
    . 'disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none';

$variants = [
    'primary' => 'bg-primary text-white hover:bg-primary-hover active:bg-primary-hover',
    'secondary' => 'bg-surface text-ink border border-line hover:bg-canvas',
    'danger' => 'bg-danger text-white hover:bg-red-700 active:bg-red-700',
    'ghost' => 'bg-transparent text-ink hover:bg-canvas',
];

$variantClasses = $variants[$variant] ?? $variants['primary'];
@endphp

@if($href)
    <a
        {{ $attributes->merge(['href' => $href, 'class' => $base.' '.$variantClasses]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        {{ $attributes->merge(['type' => $type, 'class' => $base.' '.$variantClasses]) }}
        @if($loading) disabled @endif
    >
        @if($loading)
            <x-ui.icon name="loader-2" class="size-4 animate-spin" />
        @endif
        {{ $slot }}
    </button>
@endif
