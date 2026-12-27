@props(['variant' => 'neutral'])

@php
$variants = [
    'neutral' => 'bg-canvas text-muted border border-line',
    'primary' => 'bg-primary-subtle text-primary',
    'success' => 'bg-success-subtle text-success',
    'danger' => 'bg-danger-subtle text-danger',
    'warning' => 'bg-warning-subtle text-warning',
];

$variantClasses = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-ui text-caption font-medium '.$variantClasses]) }}>
    {{ $slot }}
</span>
