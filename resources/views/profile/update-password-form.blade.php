<x-form-section submit="updatePassword">
    <x-slot name="title">
        Promjena lozinke
    </x-slot>

    <x-slot name="description">
        Redovno mijenjajte lozinku radi sigurnosti svog naloga.
    </x-slot>

    <x-slot name="form">
        <div>
            <x-label for="current_password" value="Trenutna lozinka" />
            <x-input id="current_password" type="password" class="mt-1.5" wire:model="state.current_password" autocomplete="current-password" />
            <x-input-error for="current_password" class="mt-1.5" />
        </div>

        <div>
            <x-label for="password" value="Nova lozinka" />
            <x-input id="password" type="password" class="mt-1.5" wire:model="state.password" autocomplete="new-password" />
            <x-input-error for="password" class="mt-1.5" />
        </div>

        <div>
            <x-label for="password_confirmation" value="Potvrdite novu lozinku" />
            <x-input id="password_confirmation" type="password" class="mt-1.5" wire:model="state.password_confirmation" autocomplete="new-password" />
            <x-input-error for="password_confirmation" class="mt-1.5" />
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3" on="saved">
            Sačuvano.
        </x-action-message>

        <x-button>
            Sačuvaj
        </x-button>
    </x-slot>
</x-form-section>
