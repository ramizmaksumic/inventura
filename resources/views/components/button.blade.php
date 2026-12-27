@props(['type' => 'submit'])

{{-- Phase 01.8.8.5: thin delegate onto <x-ui.button variant="primary">, see label.blade.php. --}}
<x-ui.button variant="primary" :type="$type" {{ $attributes }}>{{ $slot }}</x-ui.button>
