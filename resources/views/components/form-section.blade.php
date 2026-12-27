@props(['submit'])

{{--
    Phase 01.8.8.5: a single Design System card (was: a borderless two-column
    Jetstream grid) — this is what turns each profile section into one of
    the "zasebne kartice" the task asks for. Same `submit` prop and same
    `title`/`description`/`form`/`actions` slots as before, so every call
    site (profile/update-profile-information-form.blade.php,
    profile/update-password-form.blade.php,
    teams/update-team-name-form.blade.php) needs no changes at all.
--}}
<x-ui.data.card :padded="false" {{ $attributes }}>
    <form wire:submit="{{ $submit }}">
        <div class="p-6">
            <x-ui.layout.section-header :title="$title" :description="$description ?? null" />

            <div class="mt-6 flex flex-col gap-6">
                {{ $form }}
            </div>
        </div>

        @if (isset($actions))
            <div class="flex items-center justify-end gap-3 border-t border-line bg-canvas px-6 py-4">
                {{ $actions }}
            </div>
        @endif
    </form>
</x-ui.data.card>
