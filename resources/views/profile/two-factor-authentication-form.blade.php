<x-action-section>
    <x-slot name="title">
        Dvofaktorska autentifikacija
    </x-slot>

    <x-slot name="description">
        Dodajte dodatni nivo sigurnosti prijavi na svoj nalog.
    </x-slot>

    <x-slot name="content">
        <div class="flex items-start gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $this->enabled ? 'bg-success-subtle' : 'bg-canvas' }}">
                <x-ui.icon :name="$this->enabled ? 'shield-check' : 'shield'" class="size-5 {{ $this->enabled ? 'text-success' : 'text-muted' }}" />
            </span>
            <h3 class="pt-1.5 font-ui text-body font-medium text-ink">
                @if ($this->enabled)
                    @if ($showingConfirmation)
                        Završite aktivaciju dvofaktorske autentifikacije.
                    @else
                        Dvofaktorska autentifikacija je aktivna.
                    @endif
                @else
                    Dvofaktorska autentifikacija nije aktivna.
                @endif
            </h3>
        </div>

        <div class="mt-3 max-w-xl font-ui text-body text-muted">
            <p>
                Kada je dvofaktorska autentifikacija aktivna, prilikom prijave će vam biti zatražen siguran, nasumični kod. Ovaj kod možete preuzeti iz aplikacije za autentifikaciju na svom telefonu.
            </p>
        </div>

        @if ($this->enabled)
            @if ($showingQrCode)
                <div class="mt-4 max-w-xl font-ui text-body text-muted">
                    <p class="font-semibold text-ink">
                        @if ($showingConfirmation)
                            Da završite aktivaciju, skenirajte sljedeći QR kod aplikacijom za autentifikaciju na telefonu ili unesite ključ za podešavanje i generisani OTP kod.
                        @else
                            Dvofaktorska autentifikacija je sada aktivna. Skenirajte sljedeći QR kod aplikacijom za autentifikaciju na telefonu ili unesite ključ za podešavanje.
                        @endif
                    </p>
                </div>

                <div class="mt-4 inline-block rounded-card border border-line bg-surface p-2">
                    {!! $this->user->twoFactorQrCodeSvg() !!}
                </div>

                <div class="mt-4 max-w-xl font-ui text-body text-muted">
                    <p class="font-semibold text-ink">
                        Ključ za podešavanje: {{ decrypt($this->user->two_factor_secret) }}
                    </p>
                </div>

                @if ($showingConfirmation)
                    <div class="mt-4 max-w-xs">
                        <x-label for="code" value="Kod" />

                        <x-input id="code" type="text" name="code" class="mt-1.5" inputmode="numeric" autofocus autocomplete="one-time-code"
                            wire:model="code"
                            wire:keydown.enter="confirmTwoFactorAuthentication" />

                        <x-input-error for="code" class="mt-1.5" />
                    </div>
                @endif
            @endif

            @if ($showingRecoveryCodes)
                <div class="mt-4 max-w-xl font-ui text-body text-muted">
                    <p class="font-semibold text-ink">
                        Sačuvajte ove rezervne kodove na sigurnom mjestu (npr. u menadžeru lozinki). Mogu se koristiti za pristup nalogu ako izgubite uređaj sa aplikacijom za autentifikaciju.
                    </p>
                </div>

                <div class="mt-4 grid max-w-xl gap-1 rounded-card border border-line bg-canvas px-4 py-4 font-mono text-caption text-ink">
                    @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
                        <div>{{ $code }}</div>
                    @endforeach
                </div>
            @endif
        @endif

        <div class="mt-5 flex flex-wrap items-center gap-3">
            @if (! $this->enabled)
                <x-confirms-password wire:then="enableTwoFactorAuthentication" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                    <x-button type="button" wire:loading.attr="disabled">
                        Aktiviraj
                    </x-button>
                </x-confirms-password>
            @else
                @if ($showingRecoveryCodes)
                    <x-confirms-password wire:then="regenerateRecoveryCodes" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                        <x-secondary-button>
                            Generiši nove rezervne kodove
                        </x-secondary-button>
                    </x-confirms-password>
                @elseif ($showingConfirmation)
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                        <x-button type="button" wire:loading.attr="disabled">
                            Potvrdi
                        </x-button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="showRecoveryCodes" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                        <x-secondary-button>
                            Prikaži rezervne kodove
                        </x-secondary-button>
                    </x-confirms-password>
                @endif

                @if ($showingConfirmation)
                    <x-confirms-password wire:then="disableTwoFactorAuthentication" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                        <x-secondary-button wire:loading.attr="disabled">
                            Otkaži
                        </x-secondary-button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="disableTwoFactorAuthentication" title="Potvrdite lozinku" content="Iz sigurnosnih razloga, potvrdite svoju lozinku da nastavite." button="Potvrdi">
                        <x-danger-button wire:loading.attr="disabled">
                            Deaktiviraj
                        </x-danger-button>
                    </x-confirms-password>
                @endif
            @endif
        </div>
    </x-slot>
</x-action-section>
