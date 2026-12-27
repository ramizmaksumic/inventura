@props([
    'name' => null,
    'invalid' => null,
])

{{--
    Plain text input. Works with wire:model / wire:model.live etc. exactly
    like the existing <x-input> — those are just HTML attributes forwarded
    via $attributes, untouched here. Error styling keys off Laravel's
    standard $errors bag for $name unless `invalid` is passed explicitly
    (e.g. for a Livewire property not named like the input).
--}}

@php
$hasError = $invalid ?? ($name && $errors->has($name));
@endphp

<input
    @if($name) name="{{ $name }}" @endif
    {{ $attributes->merge([
        'class' => 'block w-full rounded-lg border bg-surface px-3 h-11 font-ui text-body text-ink placeholder:text-muted '
            . 'transition focus:outline-none focus:ring-2 '
            . ($hasError
                ? 'border-danger focus:border-danger focus:ring-danger'
                : 'border-line focus:border-primary focus:ring-primary'),
    ]) }}
/>
