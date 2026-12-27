<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Prijava u aplikaciju</h1>

        <x-validation-errors class="mt-4" />

        @session('status')
            <x-ui.feedback.alert variant="success" class="mt-4">{{ $value }}</x-ui.feedback.alert>
        @endsession

        <form method="POST" action="{{ route('login') }}" class="mt-6 flex flex-col gap-4">
            @csrf

            <div>
                <x-label for="email" value="Email adresa" />
                <x-input id="email" class="mt-1.5" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
                <x-input-error for="email" class="mt-1.5" />
            </div>

            <div>
                <x-label for="password" value="Lozinka" />
                <x-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="current-password" />
                <x-input-error for="password" class="mt-1.5" />
            </div>

            <label for="remember_me" class="flex items-center gap-2">
                <x-checkbox id="remember_me" name="remember" />
                <span class="font-ui text-body text-muted">Zapamti me</span>
            </label>

            <div class="mt-2 flex items-center justify-between gap-4">
                @if (Route::has('password.request'))
                    <a class="font-ui text-caption font-medium text-primary hover:underline" href="{{ route('password.request') }}">
                        Zaboravljena lozinka?
                    </a>
                @else
                    <span></span>
                @endif

                <x-button>Prijava</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
