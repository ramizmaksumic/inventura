@props([
    'id' => null,
    'maxWidth' => 'lg',
])

{{--
    Thin restyle around the existing <x-modal> rather than a duplicate
    Alpine implementation — reuses its x-trap/Escape/backdrop-click/
    @entangle wiring verbatim (Phase 01.8 instruction: "Ponovno koristi ili
    proširi postojeće komponente gdje je to moguće"). `rounded-[inherit]`
    makes the inner surface inherit whatever radius <x-modal> itself uses,
    so there is no double-rounded seam regardless of its value.
--}}

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="overflow-hidden rounded-[inherit] bg-surface font-ui">
        @isset($header)
            <div class="flex items-center justify-between gap-4 border-b border-line px-6 py-4">
                <h3 class="text-section-title text-ink">{{ $header }}</h3>
            </div>
        @endisset

        <div class="px-6 py-5 text-body text-ink">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex justify-end gap-3 border-t border-line bg-canvas px-6 py-4">
                {{ $footer }}
            </div>
        @endisset
    </div>
</x-modal>
