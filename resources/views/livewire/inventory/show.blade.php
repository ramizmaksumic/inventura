{{--
    Phase 01.8.8.4 redesign — see docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md
    §4 for the financial-data finding this view's design is based on.

    app/Livewire/Inventory/Show.php is otherwise unchanged (same tenant/404
    checks, authorization, $items query and cross-tenant defence-in-depth
    filter) — the only PHP change is a single minimal eager load for the
    "Evidentirao" field (see that file's comment).

    Removed: the "Vrijednost inventure"/per-row "Vrijednost" figures. They
    were computed as quantity × *today's* purchase_price for a *historical*
    record — PROJECT_SPECIFICATION.md §9 ("Promjena cijene artikla ne smije
    retroaktivno mijenjati historijske finansijske rezultate") is exactly
    what that violated: re-opening an old inventory after a price change
    would silently show a different number than the day it was recorded.
    No historical price snapshot exists yet (Phase 05), so no reliable
    replacement figure is shown either — documented, not invented.

    Removed: red/blue shading on the "Razlika" cell based on sign. A raw
    quantity delta is safe to show (it is a stored, already-computed
    InventoryItem column, not a live recomputation) — but colouring a
    decrease red implicitly reads as "shortage", which the task explicitly
    says not to imply.
--}}
<div class="flex flex-col gap-6">

    <div>
        <a
            href="{{ route('inventories.date') }}"
            class="inline-flex items-center gap-1 font-ui text-caption font-medium text-muted transition hover:text-ink"
        >
            <x-ui.icon name="chevron-left" class="size-4" />
            Historija inventura
        </a>

        <x-ui.layout.page-header
            class="mt-2"
            :title="'Inventura — '.\Carbon\Carbon::parse($inventory->inventory_date)->format('d.m.Y.')"
            :description="'ID #'.$inventory->id.($inventory->user?->name ? ' · Evidentirao: '.$inventory->user->name : '')"
        />
    </div>

    {{-- Same message for every role — unlike purchase-price visibility,
         this is not a permission gate, it is a data-reliability gap that
         applies regardless of role. Phase 01.8.9 (D-036): shortened and
         the internal "Phase 05" development-phase reference removed — a
         customer-facing screen should not name internal roadmap phases. --}}
    <x-ui.feedback.alert variant="info">
        Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane.
    </x-ui.feedback.alert>

    <x-ui.data.card :padded="false">
        @if($items->isEmpty())
            <div class="p-6">
                <x-ui.feedback.empty-state
                    icon="clipboard-list"
                    title="Nema evidentiranih stavki"
                    description="Ova inventura ne sadrži nijednu stavku."
                />
            </div>
        @else
            <x-ui.data.table>
                <thead>
                    <tr>
                        <x-ui.data.table-header>Artikal</x-ui.data.table-header>
                        <x-ui.data.table-header>Jedinica</x-ui.data.table-header>
                        <x-ui.data.table-header class="text-right">Prethodno stanje</x-ui.data.table-header>
                        <x-ui.data.table-header class="text-right">Evidentirano stanje</x-ui.data.table-header>
                        <x-ui.data.table-header class="text-right">Razlika</x-ui.data.table-header>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($items as $item)
                        @php
                            $isLiter = $item->product->unit_type === 'liter';
                            $previous = $isLiter ? $item->previous_volume : $item->previous_quantity;
                            $current = $isLiter ? $item->volume : $item->quantity;
                            $difference = $isLiter ? $item->volume_difference : $item->difference;
                            $formattedDifference = ($difference > 0 ? '+' : '').($isLiter ? number_format($difference, 2) : $difference);
                        @endphp
                        <x-ui.data.table-row wire:key="inventory-item-{{ $item->id }}">
                            <x-ui.data.table-cell class="font-medium">{{ $item->product->name }}</x-ui.data.table-cell>
                            <x-ui.data.table-cell>
                                <x-ui.data.badge variant="neutral">{{ $isLiter ? 'Litar' : 'Komad' }}</x-ui.data.badge>
                            </x-ui.data.table-cell>
                            <x-ui.data.table-cell class="text-right text-muted">{{ $isLiter ? number_format($previous, 2) : $previous }}</x-ui.data.table-cell>
                            <x-ui.data.table-cell class="text-right font-medium">{{ $isLiter ? number_format($current, 2) : $current }}</x-ui.data.table-cell>
                            <x-ui.data.table-cell class="text-right text-muted">{{ $formattedDifference }}</x-ui.data.table-cell>
                        </x-ui.data.table-row>
                    @endforeach
                </tbody>
            </x-ui.data.table>
        @endif
    </x-ui.data.card>

</div>
