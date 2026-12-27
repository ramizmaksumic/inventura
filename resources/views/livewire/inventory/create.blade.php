{{--
    Phase 01.8.8.3 redesign — see docs/phases/PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md.
    app/Livewire/Inventory/Create.php is UNCHANGED (same wire:model-equivalent
    @entangle bindings, quantities/volumes semantics, save() workflow,
    authorization) — only this view was rewritten. One DOM, no separate
    desktop/mobile markup — the same stepper row reflows via responsive
    classes, so there is exactly one @entangle per product regardless of
    viewport (duplicating it would double-bind the same Livewire property
    and risk exactly the state/focus problems the task warned against).

    No "previous state"/status/shift/lock-time/draft column is shown —
    Create.php never fetches or exposes any of that (confirmed before
    writing this view); inventing one here would be new business logic,
    out of scope until Phase 05. See the report §7/§8 for the full list of
    findings documented in that phase.

    Phase 01.8.9: the save() success-message flash is now rendered on the
    dashboard (the screen the redirect actually lands on, see
    dashboard.blade.php) instead of here — it was dead code on this view,
    since a successful save redirects away before this view could ever
    render with the flash set (D-034, evidenced in
    PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md §7-8). Also fixed: the
    description below previously produced a double period after the date
    (now()->format('d.m.Y.') already ends in a dot, and a literal '.' was
    appended after it). Also: content width capped at max-w-3xl (reusing
    the Design System's existing "narrow" content-container value, see
    docs/DESIGN_SYSTEM.md §5) so the name-to-controls gap on wide desktop
    screens does not stretch across the full shell width — purely visual,
    no change to the responsive row layout itself.
--}}
<div class="mx-auto flex w-full max-w-3xl flex-col gap-8">

    <x-ui.layout.page-header
        title="Nova inventura"
        :description="$products->isEmpty()
            ? 'Unesite trenutno stanje artikala vašeg objekta.'
            : 'Unesite trenutno stanje za '.$products->count().' '.($products->count() === 1 ? 'artikal' : 'artikala').' iz kataloga. Datum inventure: '.now()->format('d.m.Y.')"
    />

    @if($products->isEmpty())
        <x-ui.data.card>
            <x-ui.feedback.empty-state
                icon="package"
                title="Nema artikala za unos"
                description="Dodajte barem jedan artikal u katalog objekta prije kreiranja inventure."
            >
                @can('create', \App\Models\Product::class)
                    <x-slot name="actions">
                        <x-ui.button variant="primary" href="{{ route('products.index') }}">
                            Dodaj artikal
                        </x-ui.button>
                    </x-slot>
                @endcan
            </x-ui.feedback.empty-state>
        </x-ui.data.card>
    @else
        <x-ui.data.card :padded="false">
            @foreach($this->groupedProducts as $category => $categoryProducts)
                <div x-data="{ open: true }" class="border-b border-line last:border-b-0">
                    <button
                        type="button"
                        x-on:click="open = ! open"
                        class="flex w-full items-center justify-between gap-2 bg-canvas px-4 py-2.5 text-left transition hover:bg-line/40"
                        :aria-expanded="open"
                    >
                        <span class="font-ui text-caption font-semibold uppercase tracking-wide text-muted">{{ $category ?: 'Bez kategorije' }}</span>
                        <x-ui.icon name="chevron-down" class="size-4 shrink-0 text-muted transition" x-bind:class="open ? '' : '-rotate-90'" />
                    </button>

                    <div x-show="open" x-transition class="divide-y divide-line">
                        @foreach($categoryProducts as $product)
                            @php
                                $errorKey = $product->unit_type === 'liter' ? "volumes.{$product->id}" : "quantities.{$product->id}";
                                $hasError = $errors->has($errorKey);
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="truncate font-ui text-body font-medium text-ink">{{ $product->name }}</p>
                                    <x-ui.data.badge variant="neutral" class="mt-1">
                                        {{ $product->unit_type === 'liter' ? 'Litar' : 'Komad' }}
                                    </x-ui.data.badge>
                                </div>

                                <div class="ml-auto shrink-0">
                                    @if($product->unit_type === 'piece')
                                        <div
                                            x-data="{ qty: @entangle('quantities.' . $product->id) }"
                                            class="inline-flex h-11 items-center overflow-hidden rounded-button border {{ $hasError ? 'border-danger' : 'border-line' }} bg-surface"
                                        >
                                            <button
                                                type="button"
                                                x-on:click="qty = Math.max(0, qty - 1)"
                                                class="flex h-full w-11 shrink-0 items-center justify-center text-muted transition hover:bg-canvas hover:text-ink focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-inset"
                                                aria-label="Smanji za artikal {{ $product->name }}"
                                            >
                                                <x-ui.icon name="minus" class="size-4" />
                                            </button>

                                            <input
                                                type="number"
                                                inputmode="numeric"
                                                min="0"
                                                x-model="qty"
                                                placeholder="0"
                                                aria-label="Trenutno stanje — {{ $product->name }}"
                                                class="h-full w-16 border-x {{ $hasError ? 'border-danger' : 'border-line' }} bg-transparent text-center font-ui text-body font-medium text-ink outline-none focus:z-10 focus:ring-2 {{ $hasError ? 'focus:ring-danger' : 'focus:ring-primary' }} focus:ring-inset"
                                            />

                                            <button
                                                type="button"
                                                x-on:click="qty++"
                                                class="flex h-full w-11 shrink-0 items-center justify-center text-muted transition hover:bg-canvas hover:text-ink focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-inset"
                                                aria-label="Povećaj za artikal {{ $product->name }}"
                                            >
                                                <x-ui.icon name="plus" class="size-4" />
                                            </button>
                                        </div>
                                    @else
                                        <div
                                            x-data="{ qty: @entangle('volumes.' . $product->id) }"
                                            class="inline-flex h-11 items-center overflow-hidden rounded-button border {{ $hasError ? 'border-danger' : 'border-line' }} bg-surface"
                                        >
                                            <button
                                                type="button"
                                                x-on:click="qty = (Math.max(0, parseFloat(qty || 0) - 0.1)).toFixed(1)"
                                                class="flex h-full w-11 shrink-0 items-center justify-center text-muted transition hover:bg-canvas hover:text-ink focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-inset"
                                                aria-label="Smanji za artikal {{ $product->name }}"
                                            >
                                                <x-ui.icon name="minus" class="size-4" />
                                            </button>

                                            <input
                                                type="number"
                                                inputmode="decimal"
                                                step="0.1"
                                                min="0"
                                                x-model="qty"
                                                placeholder="0"
                                                aria-label="Trenutno stanje — {{ $product->name }}"
                                                class="h-full w-20 border-x {{ $hasError ? 'border-danger' : 'border-line' }} bg-transparent text-center font-ui text-body font-medium text-ink outline-none focus:z-10 focus:ring-2 {{ $hasError ? 'focus:ring-danger' : 'focus:ring-primary' }} focus:ring-inset"
                                            />

                                            <button
                                                type="button"
                                                x-on:click="qty = (parseFloat(qty || 0) + 0.1).toFixed(1)"
                                                class="flex h-full w-11 shrink-0 items-center justify-center text-muted transition hover:bg-canvas hover:text-ink focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-inset"
                                                aria-label="Povećaj za artikal {{ $product->name }}"
                                            >
                                                <x-ui.icon name="plus" class="size-4" />
                                            </button>
                                        </div>
                                    @endif

                                    <x-ui.forms.error :for="$errorKey" class="text-right" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end p-4">
                <x-ui.button
                    type="button"
                    variant="primary"
                    class="w-full sm:w-auto"
                    wire:click="save"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">Sačuvaj inventuru</span>
                    <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                        <x-ui.icon name="loader-2" class="size-4 animate-spin" />
                        Spremanje...
                    </span>
                </x-ui.button>
            </div>
        </x-ui.data.card>
    @endif

</div>
