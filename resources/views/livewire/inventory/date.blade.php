{{--
    Phase 01.8.8.4 redesign — see docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md.
    app/Livewire/Inventory/Date.php is UNCHANGED (same wire:model-debounced
    search, pagination, tenant scope, authorization) — only this view was
    rewritten, onto the same ui/* components/tokens as the Dashboard's
    "Posljednje inventure" list (task's explicit instruction to match it).
--}}
<div class="flex flex-col gap-8">

    <x-ui.layout.page-header
        title="Historija inventura"
        description="Pregled svih inventura vašeg objekta, od najnovije."
    >
        @can('create', \App\Models\Inventory::class)
            <x-slot name="actions">
                <x-ui.button variant="primary" href="{{ route('inventories.create') }}">
                    <x-ui.icon name="plus" class="size-4" />
                    Nova inventura
                </x-ui.button>
            </x-slot>
        @endcan
    </x-ui.layout.page-header>

    <x-ui.data.card :padded="false">
        <div class="p-6 pb-0">
            {{-- Postojeća pretraga, nepromijenjena funkcionalnost
                 (wire:model.live.debounce po datumu), samo restilizovana. --}}
            <div class="relative max-w-sm">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
                <x-ui.forms.input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Pretraži po datumu (npr. 2026-01)..."
                    aria-label="Pretraži inventure po datumu"
                    class="{{ $search ? 'pl-10 pr-10' : 'pl-10' }}"
                />
                @if($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted transition hover:text-ink"
                        aria-label="Obriši pretragu"
                    >
                        <x-ui.icon name="x" class="size-4" />
                    </button>
                @endif
            </div>
        </div>

        <div class="p-6">
            @if($allInventories->isEmpty())
                <x-ui.feedback.empty-state
                    icon="clipboard-list"
                    :title="$search ? 'Nema rezultata' : 'Još nema inventura'"
                    :description="$search ? 'Pokušajte sa drugim datumom.' : 'Kad završite prvu inventuru, pojavit će se ovdje.'"
                >
                    @can('create', \App\Models\Inventory::class)
                        @if(! $search)
                            <x-slot name="actions">
                                <x-ui.button variant="secondary" href="{{ route('inventories.create') }}">
                                    Nova inventura
                                </x-ui.button>
                            </x-slot>
                        @endif
                    @endcan
                </x-ui.feedback.empty-state>
            @else
                <x-ui.data.table>
                    <thead>
                        <tr>
                            <x-ui.data.table-header>ID</x-ui.data.table-header>
                            <x-ui.data.table-header>Datum</x-ui.data.table-header>
                            <x-ui.data.table-header>Evidentirao</x-ui.data.table-header>
                            <x-ui.data.table-header><span class="sr-only">Akcija</span></x-ui.data.table-header>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($allInventories as $inventory)
                            <x-ui.data.table-row wire:key="history-inventory-{{ $inventory->id }}">
                                <x-ui.data.table-cell class="text-muted">#{{ $inventory->id }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell>{{ \Carbon\Carbon::parse($inventory->inventory_date)->format('d.m.Y.') }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell>{{ $inventory->user->name ?? '—' }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell class="text-right">
                                    <x-ui.button variant="ghost" type="button" href="{{ route('inventory.show', $inventory->id) }}" class="!h-9 !px-3">
                                        Detalji
                                    </x-ui.button>
                                </x-ui.data.table-cell>
                            </x-ui.data.table-row>
                        @endforeach
                    </tbody>
                </x-ui.data.table>

                <div class="mt-4">
                    {{ $allInventories->links() }}
                </div>
            @endif
        </div>
    </x-ui.data.card>

</div>
