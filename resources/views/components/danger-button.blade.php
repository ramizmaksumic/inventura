@props(['type' => 'button'])

{{-- Phase 01.8.8.5: thin delegate onto <x-ui.button variant="danger">, see label.blade.php. --}}
<x-ui.button variant="danger" :type="$type" {{ $attributes }}>{{ $slot }}</x-ui.button>
