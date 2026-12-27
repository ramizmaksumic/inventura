<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Zaboravljena lozinka</h1>

        <p class="mt-2 font-ui text-body text-muted">
            Unesite svoju email adresu i poslat ćemo vam link za resetovanje lozinke.
        </p>

        @session('status')
            <x-ui.feedback.alert variant="success" class="mt-4">{{ $value }}</x-ui.feedback.alert>
        @endsession

        <x-validation-errors class="mt-4" />

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 flex flex-col gap-4">
            @csrf

            <div>
                <x-label for="email" value="Email adresa" />
                <x-input id="email" class="mt-1.5" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
                <x-input-error for="email" class="mt-1.5" />
            </div>

            <div class="mt-2 flex justify-end">
                <x-button>Pošalji link za resetovanje</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
