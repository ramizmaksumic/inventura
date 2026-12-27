{{--
    Phase 01.8.8.5: a single Design System card (was: a borderless two-column
    Jetstream grid), same `title`/`description`/`content` slots as before —
    call sites (profile/two-factor-authentication-form.blade.php,
    profile/logout-other-browser-sessions-form.blade.php) need no changes.
--}}
<x-ui.data.card :padded="false" {{ $attributes }}>
    <div class="p-6">
        <x-ui.layout.section-header :title="$title" :description="$description ?? null" />

        <div class="mt-6">
            {{ $content }}
        </div>
    </div>
</x-ui.data.card>
