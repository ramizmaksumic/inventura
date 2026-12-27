@props([
    'name' => null,
    'invalid' => null,
    'rows' => 4,
])

@php
$hasError = $invalid ?? ($name && $errors->has($name));
@endphp

<textarea
    @if($name) name="{{ $name }}" @endif
    rows="{{ $rows }}"
    {{ $attributes->merge([
        'class' => 'block w-full rounded-lg border bg-surface px-3 py-2 font-ui text-body text-ink placeholder:text-muted '
            . 'transition focus:outline-none focus:ring-2 '
            . ($hasError
                ? 'border-danger focus:border-danger focus:ring-danger'
                : 'border-line focus:border-primary focus:ring-primary'),
    ]) }}
>{{ $slot }}</textarea>
