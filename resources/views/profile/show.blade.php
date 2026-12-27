<x-app-layout>
    {{--
        Phase 01.8.8.5: <x-app-layout> already renders the shared sidebar
        shell and resolves this route's title via layouts/admin.blade.php's
        $__pageMeta['profile.show'] (= "Moj profil") — no $header slot is
        read by that layout any more (dropped in 01.8.8.1), so the real,
        visible page title now lives here via <x-ui.layout.page-header>,
        same pattern as every other redesigned screen.

        Every @livewire(...) call below, and the Gate-guarded venue-name
        section, are unchanged from before this phase — same component
        names/props (kept for tests/Feature/Tenancy/RegistrationDisabledTest.php
        assertSeeLivewire(...) and BlockedTeamFlowsTest.php's
        assertDontSee('Naziv objekta') for Employee). Only the surrounding
        markup (page-header + card stacking instead of <x-section-border>
        dividers) changed.

        Phase 01.8.9: content width capped at max-w-4xl (896px, nearest
        existing Tailwind scale value to the ~960px requested) so cards and
        inputs do not stretch unnecessarily wide on large desktop screens —
        purely visual, no change to any form/card inside.
    --}}
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8">

        <x-ui.layout.page-header
            title="Moj profil"
            description="Upravljajte ličnim podacima, lozinkom i sigurnosnim postavkama svog naloga."
        />

        <div class="flex flex-col gap-6">
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')
            @endif

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                @livewire('profile.update-password-form')
            @endif

            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                @livewire('profile.two-factor-authentication-form')
            @endif

            @livewire('profile.logout-other-browser-sessions-form')

            @php($venue = auth()->user()->ownedTeams()->first())
            @if ($venue && auth()->user()->can('update', $venue))
                @livewire('teams.update-team-name-form', ['team' => $venue])
            @endif
        </div>
    </div>
</x-app-layout>
