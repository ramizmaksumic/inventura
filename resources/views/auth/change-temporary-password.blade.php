<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>
        <h1 class="text-xl font-semibold mb-4">Promijenite privremenu lozinku</h1>
        <x-validation-errors class="mb-4" />
        <form method="POST" action="{{ route('access.password.update') }}" class="space-y-4">
            @csrf
            <div>
                <x-label for="current_password" value="Trenutna lozinka" />
                <x-input class="w-full" id="current_password" name="current_password" type="password" autocomplete="current-password" required />
            </div>
            <div>
                <x-label for="password" value="Nova lozinka" />
                <x-input class="w-full" id="password" name="password" type="password" autocomplete="new-password" required />
            </div>
            <div>
                <x-label for="password_confirmation" value="Potvrdite novu lozinku" />
                <x-input class="w-full" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
            </div>
            <x-button>Sačuvaj lozinku</x-button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit">Odjava</button>
        </form>
    </x-authentication-card>
</x-guest-layout>
