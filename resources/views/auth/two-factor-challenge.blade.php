<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h1 class="font-ui text-section-title font-semibold text-ink">Dvofaktorska provjera</h1>

        <div x-data="{ recovery: false }">
            <p class="mt-2 font-ui text-body text-muted" x-show="! recovery">
                Potvrdite pristup svom računu unosom koda iz vaše aplikacije za autentifikaciju.
            </p>

            <p class="mt-2 font-ui text-body text-muted" x-cloak x-show="recovery">
                Potvrdite pristup svom računu unosom jednog od svojih rezervnih kodova za oporavak.
            </p>

            <x-validation-errors class="mt-4" />

            <form method="POST" action="{{ route('two-factor.login') }}" class="mt-6">
                @csrf

                <div x-show="! recovery">
                    <x-label for="code" value="Kod" />
                    <x-input id="code" class="mt-1.5" type="text" inputmode="numeric" name="code" autofocus x-ref="code" autocomplete="one-time-code" />
                    <x-input-error for="code" class="mt-1.5" />
                </div>

                <div x-cloak x-show="recovery">
                    <x-label for="recovery_code" value="Kod za oporavak" />
                    <x-input id="recovery_code" class="mt-1.5" type="text" name="recovery_code" x-ref="recovery_code" autocomplete="one-time-code" />
                    <x-input-error for="recovery_code" class="mt-1.5" />
                </div>

                <div class="mt-4 flex items-center justify-between gap-4">
                    <button type="button" class="font-ui text-caption font-medium text-primary hover:underline"
                                    x-show="! recovery"
                                    x-on:click="
                                        recovery = true;
                                        $nextTick(() => { $refs.recovery_code.focus() })
                                    ">
                        Koristi kod za oporavak
                    </button>

                    <button type="button" class="font-ui text-caption font-medium text-primary hover:underline"
                                    x-cloak
                                    x-show="recovery"
                                    x-on:click="
                                        recovery = false;
                                        $nextTick(() => { $refs.code.focus() })
                                    ">
                        Koristi autentifikacijski kod
                    </button>

                    <x-button>Prijava</x-button>
                </div>
            </form>
        </div>
    </x-authentication-card>
</x-guest-layout>
