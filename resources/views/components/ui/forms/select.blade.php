@props([
    'name' => null,
    'invalid' => null,
    'placeholder' => null,
])

@php
$hasError = $invalid ?? ($name && $errors->has($name));
@endphp

<div class="relative">
    <select
        @if($name) name="{{ $name }}" @endif
        {{ $attributes->merge([
            'class' => 'block w-full appearance-none rounded-lg border bg-surface px-3 h-11 pr-9 font-ui text-body text-ink '
                . 'transition focus:outline-none focus:ring-2 '
                . ($hasError
                    ? 'border-danger focus:border-danger focus:ring-danger'
                    : 'border-line focus:border-primary focus:ring-primary'),
        ]) }}
    >
        @if($placeholder)
            <option value="" disabled selected hidden>{{ $placeholder }}</option>
        @endif
        {{ $slot }}
    </select>

    <x-ui.icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
</div>
