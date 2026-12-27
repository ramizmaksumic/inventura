@props(['for' => null])

{{--
    Renders only when the given field has no active validation error, so a
    parent can place <x-ui.forms.help-text> and <x-ui.forms.error> for the
    same field without them visually stacking.
--}}

@if(! $for || ! $errors->has($for))
    <p {{ $attributes->merge(['class' => 'mt-1.5 font-ui text-caption text-muted']) }}>
        {{ $slot }}
    </p>
@endif
