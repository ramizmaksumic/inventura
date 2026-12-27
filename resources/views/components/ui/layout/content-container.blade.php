@props(['width' => 'default']) {{-- default | narrow | full --}}

@php
$widths = [
    'default' => 'max-w-7xl',
    'narrow' => 'max-w-3xl',
    'full' => 'max-w-none',
];

$widthClass = $widths[$width] ?? $widths['default'];
@endphp

<div {{ $attributes->merge(['class' => 'mx-auto w-full px-4 py-8 sm:px-6 lg:px-8 '.$widthClass]) }}>
    {{ $slot }}
</div>
