@props(['id' => null, 'maxWidth' => null])

{{--
    Phase 01.8.8.5: thin delegate onto <x-ui.overlays.modal> (which itself
    wraps the base <x-modal> Alpine/Escape/backdrop/@entangle mechanism,
    untouched) instead of a parallel copy of its classes. Same `id`/
    `maxWidth` props and `title`/`content`/`footer` slots as before, so the
    two call sites (components/confirms-password.blade.php,
    profile/logout-other-browser-sessions-form.blade.php) need no changes.
--}}
<x-ui.overlays.modal :id="$id" :maxWidth="$maxWidth ?? 'lg'" {{ $attributes }}>
    <x-slot name="header">{{ $title }}</x-slot>

    {{ $content }}

    <x-slot name="footer">{{ $footer }}</x-slot>
</x-ui.overlays.modal>
