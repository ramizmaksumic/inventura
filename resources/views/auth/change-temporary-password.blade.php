<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Promijenite privremenu lozinku</h1>

        {{--
            Phase 01.8.8.5 (task §4): the screen previously gave no reason
            for the forced change — AccessController::password()/update()
            (unchanged) only redirect here while $user->must_change_password
            is true, which happens after an Owner/Employee account is
            created or reset with a one-time password. This explains why
            without naming who set it or exposing any account detail.
        --}}
        <x-ui.feedback.alert variant="warning" class="mt-4">
            Vaš nalog koristi privremenu lozinku. Iz sigurnosnih razloga morate je zamijeniti vlastitom prije nego što nastavite koristiti aplikaciju.
        </x-ui.feedback.alert>

        <x-validation-errors class="mt-4" />

        <form method="POST" action="{{ route('access.password.update') }}" class="mt-6 flex flex-col gap-4">
            @csrf
            <div>
                <x-label for="current_password" value="Trenutna lozinka" />
                <x-input class="mt-1.5" id="current_password" name="current_password" type="password" autocomplete="current-password" required />
                <x-input-error for="current_password" class="mt-1.5" />
            </div>
            <div>
                <x-label for="password" value="Nova lozinka" />
                <x-input class="mt-1.5" id="password" name="password" type="password" autocomplete="new-password" required />
                <x-input-error for="password" class="mt-1.5" />
            </div>
            <div>
                <x-label for="password_confirmation" value="Potvrdite novu lozinku" />
                <x-input class="mt-1.5" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
                <x-input-error for="password_confirmation" class="mt-1.5" />
            </div>
            <div class="mt-2 flex justify-end">
                <x-button>Sačuvaj lozinku</x-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-line pt-4">
            @csrf
            <x-secondary-button>Odjava</x-secondary-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
