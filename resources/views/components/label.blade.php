@props(['value' => null])

{{--
    Phase 01.8.8.5: thin delegate onto <x-ui.forms.label> instead of a
    parallel copy of its classes — every existing call site across the
    profile forms, auth screens and <x-confirms-password>/<x-dialog-modal>
    dialogs keeps using <x-label> unchanged and now renders on the Design
    System tokens automatically.
--}}
<x-ui.forms.label :value="$value" {{ $attributes }}>{{ $slot }}</x-ui.forms.label>
