<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Resetovanje lozinke</h1>

        <x-validation-errors class="mt-4" />

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 flex flex-col gap-4">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <x-label for="email" value="Email adresa" />
                <x-input id="email" class="mt-1.5" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
                <x-input-error for="email" class="mt-1.5" />
            </div>

            <div>
                <x-label for="password" value="Nova lozinka" />
                <x-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="new-password" />
                <x-input-error for="password" class="mt-1.5" />
            </div>

            <div>
                <x-label for="password_confirmation" value="Potvrdite novu lozinku" />
                <x-input id="password_confirmation" class="mt-1.5" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error for="password_confirmation" class="mt-1.5" />
            </div>

            <div class="mt-2 flex justify-end">
                <x-button>Resetuj lozinku</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
