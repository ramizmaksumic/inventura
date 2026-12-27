<x-action-section>
    <x-slot name="title">
        Aktivne sesije i uređaji
    </x-slot>

    <x-slot name="description">
        Pregledajte uređaje prijavljene na vaš nalog i po potrebi ih odjavite.
    </x-slot>

    <x-slot name="content">
        <div class="max-w-xl font-ui text-body text-muted">
            Ako je potrebno, možete se odjaviti sa svih ostalih sesija na svim svojim uređajima. Ispod je prikazano nekoliko vaših posljednjih sesija; ovaj popis ne mora biti potpun. Ako sumnjate da je vaš nalog kompromitovan, dodatno promijenite i svoju lozinku.
        </div>

        @if (count($this->sessions) > 0)
            <div class="mt-5 flex flex-col gap-4">
                @foreach ($this->sessions as $session)
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-canvas">
                            <x-ui.icon :name="$session->agent->isDesktop() ? 'monitor' : 'smartphone'" class="size-5 text-muted" />
                        </span>

                        <div>
                            <div class="font-ui text-body text-ink">
                                {{ $session->agent->platform() ?: 'Nepoznato' }} – {{ $session->agent->browser() ?: 'Nepoznato' }}
                            </div>

                            <div class="mt-0.5 flex items-center gap-2 font-ui text-caption text-muted">
                                <span>{{ $session->ip_address }}</span>
                                @if ($session->is_current_device)
                                    <x-ui.data.badge variant="success">Ovaj uređaj</x-ui.data.badge>
                                @else
                                    <span>Zadnja aktivnost: {{ $session->last_active }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-5 flex items-center gap-3">
            <x-button wire:click="confirmLogout" wire:loading.attr="disabled">
                Odjavi ostale sesije
            </x-button>

            <x-action-message on="loggedOut">
                Gotovo.
            </x-action-message>
        </div>

        <!-- Log Out Other Devices Confirmation Modal -->
        <x-dialog-modal wire:model.live="confirmingLogout">
            <x-slot name="title">
                Odjavi ostale sesije
            </x-slot>

            <x-slot name="content">
                Unesite svoju lozinku da potvrdite da se želite odjaviti sa svih ostalih sesija na svim svojim uređajima.

                <div class="mt-4" x-data="{}" x-on:confirming-logout-other-browser-sessions.window="setTimeout(() => $refs.password.focus(), 250)">
                    <x-input type="password" class="w-full"
                                autocomplete="current-password"
                                placeholder="Lozinka"
                                x-ref="password"
                                wire:model="password"
                                wire:keydown.enter="logoutOtherBrowserSessions" />

                    <x-input-error for="password" class="mt-1.5" />
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-secondary-button wire:click="$toggle('confirmingLogout')" wire:loading.attr="disabled">
                    Odustani
                </x-secondary-button>

                <x-button
                            wire:click="logoutOtherBrowserSessions"
                            wire:loading.attr="disabled">
                    Odjavi ostale sesije
                </x-button>
            </x-slot>
        </x-dialog-modal>
    </x-slot>
</x-action-section>
