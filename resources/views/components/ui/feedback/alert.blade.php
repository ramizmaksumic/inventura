@props([
    'variant' => 'info', // success | danger | warning | info
    'title' => null,
    'dismissible' => false,
])

@php
$variants = [
    'success' => ['bg' => 'bg-success-subtle', 'text' => 'text-success', 'icon' => 'check'],
    'danger' => ['bg' => 'bg-danger-subtle', 'text' => 'text-danger', 'icon' => 'alert-circle'],
    'warning' => ['bg' => 'bg-warning-subtle', 'text' => 'text-warning', 'icon' => 'alert-triangle'],
    'info' => ['bg' => 'bg-primary-subtle', 'text' => 'text-primary', 'icon' => 'info'],
];

$style = $variants[$variant] ?? $variants['info'];
@endphp

<div
    @if($dismissible) x-data="{ show: true }" x-show="show" @endif
    {{ $attributes->merge(['class' => 'rounded-card border border-line '.$style['bg'].' p-4']) }}
    role="alert"
>
    <div class="flex items-start gap-3">
        <x-ui.icon :name="$style['icon']" class="{{ $style['text'] }} mt-0.5 size-5 shrink-0" />

        <div class="flex-1 font-ui text-body {{ $style['text'] }}">
            @if($title)
                <p class="font-semibold">{{ $title }}</p>
            @endif
            <div class="{{ $title ? 'mt-1' : '' }}">{{ $slot }}</div>
        </div>

        @if($dismissible)
            <button
                type="button"
                @click="show = false"
                class="{{ $style['text'] }} shrink-0 rounded focus:outline-none focus:ring-2 focus:ring-primary"
                aria-label="Zatvori obavijest"
            >
                <x-ui.icon name="x" class="size-4" />
            </button>
        @endif
    </div>
</div>
