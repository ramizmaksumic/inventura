@props([
    'name' => '',
    'src' => null,
    'size' => 'md', // sm | md | lg
])

@php
$sizes = [
    'sm' => 'size-8 text-caption',
    'md' => 'size-10 text-label',
    'lg' => 'size-12 text-section-title',
];

$sizeClasses = $sizes[$size] ?? $sizes['md'];

$initials = collect(explode(' ', trim($name)))
    ->filter()
    ->map(fn ($part) => mb_substr($part, 0, 1))
    ->take(2)
    ->implode('');
@endphp

@if($src)
    <img
        src="{{ $src }}"
        alt="{{ $name }}"
        {{ $attributes->merge(['class' => 'rounded-full object-cover '.$sizeClasses]) }}
    />
@else
    <span
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-primary-subtle font-ui font-semibold text-primary '.$sizeClasses]) }}
        aria-hidden="{{ $name ? 'false' : 'true' }}"
    >{{ $initials !== '' ? mb_strtoupper($initials) : '?' }}</span>
@endif
