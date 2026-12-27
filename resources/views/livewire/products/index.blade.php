{{--
    Phase 01.8.8.2 redesign — see docs/phases/PHASE_01_8_8_2_PRODUCTS_REPORT.md.
    app/Livewire/Products/Index.php is UNCHANGED (same wire:model bindings,
    validation, save()/search logic, authorization) — only this view was
    rewritten, onto the same ui/* components and tokens as the Phase
    01.8.8.1 dashboard. No new max-width — content uses the width the
    application shell already gives it.
--}}
<div class="flex flex-col gap-8">

    <x-ui.layout.page-header
        title="Artikli"
        description="Katalog artikala vašeg objekta — jedinice mjere, pakovanja i cijene."
    >
        @if($canManageProducts)
            <x-slot name="actions">
                <x-ui.button variant="primary" href="#dodaj-artikal">
                    <x-ui.icon name="plus" class="size-4" />
                    Dodaj artikal
                </x-ui.button>
            </x-slot>
        @endif
    </x-ui.layout.page-header>

    {{-- Postojeća forma za dodavanje artikla — uvijek vidljiva Owneru, kao i
         prije ove faze (nema modala u originalu, pa nijedan nije uveden).
         Employee je nikad nije vidio ($canManageProducts = isOwner()),
         nepromijenjeno. --}}
    @if($canManageProducts)
        <x-ui.data.card id="dodaj-artikal">
            <x-ui.layout.section-header
                title="Dodaj artikal"
                description="Novi artikal se odmah pojavljuje u katalogu objekta."
            />

            <div class="mt-6 flex flex-col gap-6">

                {{-- Osnovni podaci --}}
                <div>
                    <p class="font-ui text-label font-semibold text-ink">Osnovni podaci</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-ui.forms.label for="product_name" value="Naziv artikla" required />
                            <x-ui.forms.input
                                id="product_name"
                                name="name"
                                wire:model="name"
                                class="mt-1.5"
                                placeholder="npr. Coca-Cola 0.33l"
                            />
                            <x-ui.forms.error for="name" />
                        </div>

                        <div>
                            <x-ui.forms.label for="product_category" value="Kategorija" />
                            <x-ui.forms.input
                                id="product_category"
                                name="category"
                                wire:model="category"
                                class="mt-1.5"
                                placeholder="npr. Bezalkoholna pića"
                            />
                            <x-ui.forms.help-text for="category">Opcionalno, slobodan tekst.</x-ui.forms.help-text>
                        </div>
                    </div>
                </div>

                {{-- Jedinica mjere --}}
                <div>
                    <p class="font-ui text-label font-semibold text-ink">Jedinica mjere</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-ui.forms.label for="product_unit_type" value="Jedinica" />
                            <x-ui.forms.select id="product_unit_type" name="unit_type" wire:model="unit_type" class="mt-1.5">
                                <option value="piece">Komad</option>
                                <option value="liter">Boca / Litar</option>
                            </x-ui.forms.select>
                        </div>
                    </div>
                </div>

                {{-- Postojeći podaci o pakovanju i doziranju --}}
                <div>
                    <p class="font-ui text-label font-semibold text-ink">Pakovanje i doziranje</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-ui.forms.label for="product_package_volume" value="Zapremina pakovanja (l)" />
                            <x-ui.forms.input
                                id="product_package_volume"
                                type="number"
                                step="0.001"
                                name="package_volume"
                                wire:model="package_volume"
                                class="mt-1.5"
                                placeholder="npr. 0.7"
                            />
                            <x-ui.forms.help-text for="package_volume">Za boce/litražu — npr. 0.7 za bocu od 0.7l.</x-ui.forms.help-text>
                        </div>

                        <div>
                            <x-ui.forms.label for="product_dose_size" value="Veličina doze (l)" />
                            <x-ui.forms.input
                                id="product_dose_size"
                                type="number"
                                step="0.001"
                                name="dose_size"
                                wire:model="dose_size"
                                class="mt-1.5"
                                placeholder="npr. 0.03"
                            />
                            <x-ui.forms.help-text for="dose_size">Broj doza po pakovanju se računa automatski pri spremanju.</x-ui.forms.help-text>
                        </div>
                    </div>
                </div>

                {{-- Cijene --}}
                <div>
                    <p class="font-ui text-label font-semibold text-ink">Cijene</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-ui.forms.label for="product_purchase_price" value="Nabavna cijena (KM)" />
                            <x-ui.forms.input
                                id="product_purchase_price"
                                type="number"
                                step="0.01"
                                name="purchase_price"
                                wire:model="purchase_price"
                                class="mt-1.5"
                                placeholder="0.00"
                            />
                        </div>

                        <div>
                            <x-ui.forms.label for="product_sell_price" value="Prodajna cijena (KM)" />
                            <x-ui.forms.input
                                id="product_sell_price"
                                type="number"
                                step="0.01"
                                name="sell_price"
                                wire:model="sell_price"
                                class="mt-1.5"
                                placeholder="0.00"
                            />
                        </div>
                    </div>
                </div>

            </div>

            <div class="mt-6 flex justify-end border-t border-line pt-6">
                <x-ui.button
                    variant="primary"
                    wire:click="save"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    Sačuvaj
                </x-ui.button>
            </div>
        </x-ui.data.card>
    @endif

    <x-ui.data.card :padded="false">
        <div class="p-6 pb-0">
            <x-ui.layout.section-header
                title="Lista artikala"
                description="{{ $products->total() }} {{ $products->total() === 1 ? 'artikal' : 'artikala' }} u katalogu."
            />

            {{-- Postojeća pretraga, nepromijenjena funkcionalnost (wire:model.live.debounce), samo restilizovana. --}}
            <div class="relative mt-4 max-w-sm">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
                <x-ui.forms.input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Pretraži artikle..."
                    aria-label="Pretraži artikle"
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
            @if($products->isEmpty())
                <x-ui.feedback.empty-state
                    icon="package"
                    :title="$search ? 'Nema rezultata' : 'Još nema artikala'"
                    :description="$search ? 'Pokušajte sa drugim pojmom pretrage.' : ($canManageProducts ? 'Dodajte prvi artikal da započnete katalog.' : 'Vlasnik objekta još nije dodao artikle.')"
                />
            @else
                <x-ui.data.table>
                    <thead>
                        <tr>
                            <x-ui.data.table-header>Naziv</x-ui.data.table-header>
                            <x-ui.data.table-header>Kategorija</x-ui.data.table-header>
                            <x-ui.data.table-header>Jedinica</x-ui.data.table-header>
                            <x-ui.data.table-header class="text-right">Doze/pakovanje</x-ui.data.table-header>
                            @if($canViewPurchasePrice)
                                <x-ui.data.table-header class="text-right">Nabavna</x-ui.data.table-header>
                            @endif
                            <x-ui.data.table-header class="text-right">Prodajna</x-ui.data.table-header>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($products as $product)
                            <x-ui.data.table-row wire:key="product-{{ $product->id }}">
                                <x-ui.data.table-cell class="font-medium">{{ $product->name }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell class="text-muted">{{ $product->category ?? '—' }}</x-ui.data.table-cell>
                                <x-ui.data.table-cell>
                                    <x-ui.data.badge variant="neutral">{{ $product->unit_type === 'liter' ? 'Litar' : 'Komad' }}</x-ui.data.badge>
                                </x-ui.data.table-cell>
                                <x-ui.data.table-cell class="text-right text-muted">{{ $product->doses_per_package ?? '—' }}</x-ui.data.table-cell>
                                @if($canViewPurchasePrice)
                                    <x-ui.data.table-cell class="text-right">{{ $product->purchase_price !== null ? number_format($product->purchase_price, 2).' KM' : '—' }}</x-ui.data.table-cell>
                                @endif
                                <x-ui.data.table-cell class="text-right font-medium">{{ $product->sell_price !== null ? number_format($product->sell_price, 2).' KM' : '—' }}</x-ui.data.table-cell>
                            </x-ui.data.table-row>
                        @endforeach
                    </tbody>
                </x-ui.data.table>

                <div class="mt-4">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </x-ui.data.card>

</div>
