@props([
    'id' => null,
    'maxWidth' => 'md',
    'variant' => 'danger', // danger | warning | info
    'title',
    'icon' => null,
])

{{--
    Same purpose as the existing <x-confirmation-modal>, restyled on the
    new tokens and built on <x-modal> directly (not on <x-ui.overlays.modal>,
    since this needs its own icon/title layout rather than the generic
    header slot). Pass action buttons in the `footer` slot, e.g.
    <x-ui.overlays.confirmation-dialog wire:model="confirmingDeletion" title="..." variant="danger">
        Ovo se ne može poništiti.
        <x-slot name="footer">
            <x-ui.button variant="secondary" x-on:click="$dispatch('close')">Odustani</x-ui.button>
            <x-ui.button variant="danger" wire:click="delete" wire:loading.attr="disabled">Obriši</x-ui.button>
        </x-slot>
    </x-ui.overlays.confirmation-dialog>
--}}

@php
$variants = [
    'danger' => ['bg' => 'bg-danger-subtle', 'text' => 'text-danger', 'icon' => 'alert-triangle'],
    'warning' => ['bg' => 'bg-warning-subtle', 'text' => 'text-warning', 'icon' => 'alert-triangle'],
    'info' => ['bg' => 'bg-primary-subtle', 'text' => 'text-primary', 'icon' => 'info'],
];

$style = $variants[$variant] ?? $variants['danger'];
$iconName = $icon ?? $style['icon'];
@endphp

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="overflow-hidden rounded-[inherit] bg-surface font-ui">
        <div class="px-6 pb-4 pt-6">
            <div class="flex items-start gap-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $style['bg'] }}">
                    <x-ui.icon :name="$iconName" class="{{ $style['text'] }} size-5" />
                </span>

                <div>
                    <h3 class="text-section-title text-ink">{{ $title }}</h3>
                    <div class="mt-2 text-body text-muted">{{ $slot }}</div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-line bg-canvas px-6 py-4">
            {{ $footer }}
        </div>
    </div>
</x-modal>
