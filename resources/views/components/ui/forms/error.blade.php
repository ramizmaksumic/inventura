@props(['for'])

{{-- Same role as the existing <x-input-error>, restyled — not a replacement, see DESIGN_SYSTEM.md. --}}

@error($for)
    <p {{ $attributes->merge(['class' => 'mt-1.5 flex items-center gap-1 font-ui text-caption text-danger']) }}>
        <x-ui.icon name="alert-circle" class="size-3.5 shrink-0" />
        {{ $message }}
    </p>
@enderror
