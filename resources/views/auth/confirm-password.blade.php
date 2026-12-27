<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Potvrda lozinke</h1>

        <p class="mt-2 font-ui text-body text-muted">
            Ovo je zaštićeni dio aplikacije. Za nastavak potvrdite svoju lozinku.
        </p>

        <x-validation-errors class="mt-4" />

        <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 flex flex-col gap-4">
            @csrf

            <div>
                <x-label for="password" value="Lozinka" />
                <x-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="current-password" autofocus />
                <x-input-error for="password" class="mt-1.5" />
            </div>

            <div class="mt-2 flex justify-end">
                <x-button>Potvrdi</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
