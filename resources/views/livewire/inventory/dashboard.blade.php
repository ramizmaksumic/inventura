{{--
    Phase 01.8.8.1 redesign — see app/Livewire/Inventory/Dashboard.php and
    docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md for the full before/after
    rationale (removed: pastel cards, Oswald, green buttons, the
    difference-based "Prodano danas"/"Manjak"/"Vrijednost artikala" figures,
    the old per-article "prethodno/trenutno stanje" table — see report §5
    for why that table's function is now covered by inventory.show).

    No new max-width is introduced — the application shell
    (resources/views/layouts/admin.blade.php) already provides the content
    padding; this view simply uses the full width it is given.

    Phase 01.8.9: the success flash set by Create::save() (session('message'))
    was previously unreachable — this is the screen the save() redirect
    actually lands on, so it is now rendered here, same alert pattern
    already used (unreachably) on the Create screen itself. No change to
    save()/Create.php — this view only reads the existing flash key.
--}}
<div class="flex flex-col gap-8">

    @if (session()->has('message'))
        <x-ui.feedback.alert variant="success">{{ session('message') }}</x-ui.feedback.alert>
    @endif

    <x-ui.layout.page-header
        title="Pregled poslovanja"
        description="Brz uvid u katalog, zalihe i posljednje inventure vašeg objekta."
    >
        @can('create', \App\Models\Inventory::class)
            <x-slot name="actions">
                <x-ui.button variant="primary" :href="route('inventories.create')">
                    <x-ui.icon name="plus" class="size-4" />
                    Nova inventura
                </x-ui.button>
            </x-slot>
        @endcan
    </x-ui.layout.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.data.stat-card
            label="Ukupno artikala"
            :value="$productsCount"
            icon="package"
        />

        @if($canViewStockValue)
            <x-ui.data.stat-card
                label="Vrijednost zaliha"
                :value="number_format($stockValue, 2).' KM'"
                icon="wallet"
                hint="Po trenutnim nabavnim cijenama, zadnja inventura"
            />
        @endif

        <x-ui.data.stat-card
            label="Ukupno inventura"
            :value="$inventoriesCount"
            icon="clipboard-list"
        />
    </div>

    <x-ui.data.card :padded="false">
        <div class="p-6 pb-0">
            <x-ui.layout.section-header title="Posljednje inventure" description="Posljednjih {{ $recentInventories->count() }} od ukupno {{ $inventoriesCount }}.">
                <x-slot name="actions">
                    <a
                        href="{{ route('inventories.date') }}"
                        class="flex items-center gap-1 font-ui text-label font-medium text-primary transition hover:text-primary-hover"
                    >
                        Sve inventure
                        <x-ui.icon name="chevron-right" class="size-4" />
                    </a>
                </x-slot>
            </x-ui.layout.section-header>
        </div>

        <div class="p-6">
            @if($recentInventories->isEmpty())
                <x-ui.feedback.empty-state
                    icon="clipboard-list"
                    title="Još nema inventura"
                    description="Kad završite prvu inventuru, pojavit će se ovdje."
                >
                    @can('create', \App\Models\Inventory::class)
                        <x-slot name="actions">
                            <x-ui.button variant="secondary" :href="route('inventories.create')">
                                Nova inventura
                            </x-ui.button>
                        </x-slot>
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
                        @foreach($recentInventories as $inventory)
                            <x-ui.data.table-row wire:key="recent-inventory-{{ $inventory->id }}">
                                <x-ui.data.table-cell class="text-muted">#{{ $inventory->id }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell>{{ \Carbon\Carbon::parse($inventory->inventory_date)->format('d.m.Y.') }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell>{{ $inventory->user->name ?? '—' }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell class="text-right">
                                    <x-ui.button variant="ghost" type="button" :href="route('inventory.show', $inventory)" class="!h-9 !px-3">
                                        Detalji
                                    </x-ui.button>
                                </x-ui.data.table-cell>
                            </x-ui.data.table-row>
                        @endforeach
                    </tbody>
                </x-ui.data.table>
            @endif
        </div>
    </x-ui.data.card>

</div>
