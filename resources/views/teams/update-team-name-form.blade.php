<x-form-section submit="updateTeamName">
    <x-slot name="title">
        Naziv objekta
    </x-slot>

    <x-slot name="description">
        Promijenite naziv svog objekta.
    </x-slot>

    <x-slot name="form">
        <div class="col-span-6 sm:col-span-4">
            <x-label for="name" value="Naziv objekta" />

            <x-input id="name"
                        type="text"
                        class="mt-1 block w-full"
                        wire:model="state.name"
                        :disabled="! Gate::check('update', $team)" />

            <x-input-error for="name" class="mt-2" />
        </div>
    </x-slot>

    @if (Gate::check('update', $team))
        <x-slot name="actions">
            <x-action-message class="me-3" on="saved">
                Sačuvano.
            </x-action-message>

            <x-button>
                Sačuvaj
            </x-button>
        </x-slot>
    @endif
</x-form-section>
