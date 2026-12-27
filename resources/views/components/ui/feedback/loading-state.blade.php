@props(['label' => 'Učitavanje...'])

{{-- Typically wrapped by the caller in a wire:loading target, e.g. <div wire:loading><x-ui.feedback.loading-state /></div>. --}}

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-3 px-6 py-12 text-center']) }}>
    <x-ui.icon name="loader-2" class="size-6 animate-spin text-primary" />

    @if($label)
        <p class="font-ui text-body text-muted">{{ $label }}</p>
    @endif
</div>
