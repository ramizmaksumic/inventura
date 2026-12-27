@props(['for'])

{{-- Phase 01.8.8.5: thin delegate onto <x-ui.forms.error>, see label.blade.php. --}}
<x-ui.forms.error :for="$for" {{ $attributes }} />
