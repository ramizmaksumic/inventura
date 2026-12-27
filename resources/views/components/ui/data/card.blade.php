@props(['padded' => true])

<div {{ $attributes->merge(['class' => 'bg-surface border border-line rounded-card shadow-card '.($padded ? 'p-6' : '')]) }}>
    {{ $slot }}
</div>
