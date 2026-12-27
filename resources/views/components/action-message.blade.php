@props(['on'])

{{-- Phase 01.8.8.5: restyled on Design System tokens, same Alpine/Livewire
     event-driven show-then-fade mechanism as before — call sites unchanged. --}}
<div x-data="{ shown: false, timeout: null }"
    x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2000); })"
    x-show.transition.out.opacity.duration.1500ms="shown"
    x-transition:leave.opacity.duration.1500ms
    style="display: none;"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-ui text-caption font-medium text-success']) }}>
    <x-ui.icon name="check" class="size-3.5 shrink-0" />
    {{ $slot->isEmpty() ? 'Sačuvano.' : $slot }}
</div>
