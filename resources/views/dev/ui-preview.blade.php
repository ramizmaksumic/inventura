{{--
    Phase 01.8 Foundation Finalization — local-only, authenticated (Super
    Admin, via the existing access-platform Gate) design system preview,
    served by App\Livewire\Dev\UiPreview at /_dev/ui-preview (routes/web.php,
    registered only when app()->environment('local')). Uses no business
    models and performs no business writes — every interactive piece below
    (modal, confirmation dialog, loading state) is demo-only local state on
    the Livewire component itself.

    This is the component's *content* view, not a full document — the
    doctype/head/body shell, @vite and @livewireStyles/@livewireScripts now
    live in resources/views/dev/preview-shell.blade.php, which UiPreview
    selects via #[Layout('dev.preview-shell')]. See that file's comment for
    why (MissingLayoutException fix).
--}}
<x-ui.layout.content-container>

    <x-ui.layout.page-header title="Design System Preview" description="Phase 01.8.4–01.8.6 — lokalni pregled, bez stvarnih poslovnih podataka.">
        <x-slot name="actions">
            <x-ui.data.badge variant="primary">Lokalno okruženje</x-ui.data.badge>
        </x-slot>
    </x-ui.layout.page-header>

    <div class="mt-8 flex flex-col gap-10">

        {{-- Colors --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Colors" description="Odobreni semantički tokeni (primary/surface/canvas/line/ink/muted) i predloženi funkcionalni tokeni (success/danger/warning)." />
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                @foreach([
                    ['primary', 'bg-primary', 'text-white'],
                    ['primary-hover', 'bg-primary-hover', 'text-white'],
                    ['primary-subtle', 'bg-primary-subtle', 'text-primary'],
                    ['canvas', 'bg-canvas', 'text-ink'],
                    ['surface', 'bg-surface', 'text-ink'],
                    ['line', 'bg-line', 'text-ink'],
                    ['ink', 'bg-ink', 'text-white'],
                    ['muted', 'bg-muted', 'text-white'],
                    ['success', 'bg-success', 'text-white'],
                    ['success-subtle', 'bg-success-subtle', 'text-success'],
                    ['danger', 'bg-danger', 'text-white'],
                    ['danger-subtle', 'bg-danger-subtle', 'text-danger'],
                    ['warning', 'bg-warning', 'text-white'],
                    ['warning-subtle', 'bg-warning-subtle', 'text-warning'],
                ] as [$label, $bg, $text])
                    <div class="rounded-card border border-line {{ $bg }} p-4 {{ $text }}">
                        <p class="font-ui text-caption font-semibold">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </x-ui.data.card>

        {{-- Typography --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Typography" description="Inter (font-ui), skala: page-title/section-title/body/label/caption." />
            <div class="mt-4 flex flex-col gap-2">
                <p class="font-ui text-page-title text-ink">Page title — 30px / 700</p>
                <p class="font-ui text-section-title text-ink">Section title — 18px / 600</p>
                <p class="font-ui text-body text-ink">Body — 14px / 400</p>
                <p class="font-ui text-label font-medium text-ink">Label — 14px / 500</p>
                <p class="font-ui text-caption text-muted">Caption — 12px / 400</p>
            </div>
        </x-ui.data.card>

        {{-- Buttons --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Buttons" description="Primary / Secondary / Danger / Ghost / Disabled / Loading — jedna komponenta, props variant/loading/disabled." />
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-ui.button variant="primary">Primary</x-ui.button>
                <x-ui.button variant="secondary">Secondary</x-ui.button>
                <x-ui.button variant="danger">Danger</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button variant="primary" disabled>Disabled</x-ui.button>
                <x-ui.button variant="primary" :loading="true">Loading</x-ui.button>
            </div>
        </x-ui.data.card>

        {{-- Form elements --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Form elements" description="Input / Select / Textarea / Checkbox / Label / Validation error / Help text." />
            <div class="mt-4 grid gap-6 sm:grid-cols-2">
                <div>
                    <x-ui.forms.label value="Naziv artikla" required />
                    <x-ui.forms.input class="mt-1.5" name="demo_name_ok" placeholder="npr. Coca-Cola 0.33l" />
                    <x-ui.forms.help-text for="demo_name_ok">Prikazuje se samo kad polje nema grešku.</x-ui.forms.help-text>
                </div>
                <div>
                    <x-ui.forms.label value="Polje sa greškom (demo)" />
                    <x-ui.forms.input class="mt-1.5" name="demo_name_error" :invalid="true" value="" />
                    <p class="mt-1.5 flex items-center gap-1 font-ui text-caption text-danger">
                        <x-ui.icon name="alert-circle" class="size-3.5 shrink-0" />
                        Ovo polje je obavezno. (demonstracija stila, ne stvarna validacija)
                    </p>
                </div>
                <div>
                    <x-ui.forms.label value="Jedinica mjere" />
                    <x-ui.forms.select class="mt-1.5" placeholder="Odaberite...">
                        <option value="piece">Komad</option>
                        <option value="liter">Litar</option>
                    </x-ui.forms.select>
                </div>
                <div>
                    <x-ui.forms.label value="Napomena" />
                    <x-ui.forms.textarea class="mt-1.5" placeholder="Opcionalno..." />
                </div>
                <div class="flex items-center gap-2">
                    <x-ui.forms.checkbox id="demo_checkbox" />
                    <x-ui.forms.label for="demo_checkbox" value="Primjer checkbox opcije" />
                </div>
            </div>
        </x-ui.data.card>

        {{-- Stat cards --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Stat cards" description="Isključivo demonstracijski brojevi — ne stvarni poslovni podaci." />
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <x-ui.data.stat-card label="Primjer brojača A" value="128" icon="inbox" hint="demo vrijednost" />
                <x-ui.data.stat-card label="Primjer brojača B" value="24" icon="user" hint="demo vrijednost" />
                <x-ui.data.stat-card label="Primjer brojača C" value="—" icon="alert-triangle" hint="demo: nedostupno" />
            </div>
        </x-ui.data.card>

        {{-- Table --}}
        <x-ui.data.card :padded="false">
            <div class="p-6 pb-0">
                <x-ui.layout.section-header title="Table" description="Demonstracijski redovi — ne stvarni artikli." />
            </div>
            <div class="p-6">
                <x-ui.data.table>
                    <thead>
                        <tr>
                            <x-ui.data.table-header>Naziv (demo)</x-ui.data.table-header>
                            <x-ui.data.table-header>Jedinica</x-ui.data.table-header>
                            <x-ui.data.table-header>Status</x-ui.data.table-header>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <x-ui.data.table-row>
                            <x-ui.data.table-cell>Primjer artikla 1</x-ui.data.table-cell>
                            <x-ui.data.table-cell>Komad</x-ui.data.table-cell>
                            <x-ui.data.table-cell><x-ui.data.badge variant="success">Aktivan</x-ui.data.badge></x-ui.data.table-cell>
                        </x-ui.data.table-row>
                        <x-ui.data.table-row>
                            <x-ui.data.table-cell>Primjer artikla 2</x-ui.data.table-cell>
                            <x-ui.data.table-cell>Litar</x-ui.data.table-cell>
                            <x-ui.data.table-cell><x-ui.data.badge variant="neutral">Arhiviran</x-ui.data.badge></x-ui.data.table-cell>
                        </x-ui.data.table-row>
                    </tbody>
                </x-ui.data.table>
            </div>
        </x-ui.data.card>

        {{-- Badges --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Badges" />
            <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.data.badge variant="neutral">Neutral</x-ui.data.badge>
                <x-ui.data.badge variant="primary">Primary</x-ui.data.badge>
                <x-ui.data.badge variant="success">Success</x-ui.data.badge>
                <x-ui.data.badge variant="danger">Danger</x-ui.data.badge>
                <x-ui.data.badge variant="warning">Warning</x-ui.data.badge>
            </div>
        </x-ui.data.card>

        {{-- Alerts --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Alerts" />
            <div class="mt-4 flex flex-col gap-3">
                <x-ui.feedback.alert variant="success" title="Uspješno">Demonstracijska poruka.</x-ui.feedback.alert>
                <x-ui.feedback.alert variant="danger" title="Greška" :dismissible="true">Demonstracijska poruka, može se zatvoriti.</x-ui.feedback.alert>
                <x-ui.feedback.alert variant="warning" title="Upozorenje">Demonstracijska poruka.</x-ui.feedback.alert>
                <x-ui.feedback.alert variant="info">Demonstracijska informativna poruka bez naslova.</x-ui.feedback.alert>
            </div>
        </x-ui.data.card>

        {{-- Empty / loading states --}}
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ui.data.card :padded="false">
                <x-ui.feedback.empty-state title="Nema rezultata (demo)" description="Ovo je demonstracijski prikaz praznog stanja, ne stvarna poruka iz aplikacije.">
                    <x-slot name="actions">
                        <x-ui.button variant="secondary">Primjer akcije</x-ui.button>
                    </x-slot>
                </x-ui.feedback.empty-state>
            </x-ui.data.card>
            <x-ui.data.card :padded="false">
                <div class="p-6">
                    <x-ui.button variant="secondary" wire:click="simulateLoading" wire:loading.attr="disabled" wire:target="simulateLoading">
                        Pokreni demo učitavanje
                    </x-ui.button>
                </div>
                <div wire:loading wire:target="simulateLoading">
                    <x-ui.feedback.loading-state label="Učitavanje (demo)..." />
                </div>
            </x-ui.data.card>
        </div>

        {{-- Breadcrumb / nav-item / avatar --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Navigation primitives" description="Breadcrumb, nav-item, avatar — za buduću sidebar/header fazu (01.8.7), nisu još ožičeni u postojeći meni." />
            <div class="mt-4 flex flex-col gap-4">
                <x-ui.nav.breadcrumb :items="[
                    ['label' => 'Početna (demo)', 'href' => '#'],
                    ['label' => 'Artikli (demo)', 'href' => '#'],
                    ['label' => 'Primjer artikla (demo)'],
                ]" />

                <div class="flex max-w-xs flex-col gap-1 rounded-card border border-line bg-canvas p-2">
                    <x-ui.nav.section-label>Primjer sekcije</x-ui.nav.section-label>
                    <x-ui.nav.nav-item icon="inbox" :active="true">Aktivna stavka (demo)</x-ui.nav.nav-item>
                    <x-ui.nav.nav-item icon="user">Neaktivna stavka (demo)</x-ui.nav.nav-item>
                </div>

                <div class="flex items-center gap-3">
                    <x-ui.nav.avatar name="Ana Primjer" size="sm" />
                    <x-ui.nav.avatar name="Bojan Test" size="md" />
                    <x-ui.nav.avatar name="Cijeli Primjer Dio" size="lg" />
                </div>
            </div>
        </x-ui.data.card>

        {{-- Modals — live, interactive. These are the real <x-ui.overlays.modal>/
             <x-ui.overlays.confirmation-dialog> components, wired to actual
             Livewire wire:model properties on App\Livewire\Dev\UiPreview
             (showModal/showConfirmDialog) — not a static mockup. Opening,
             closing (Escape/backdrop/footer buttons) and the "confirm"
             action all round-trip through Livewire; confirmDemoAction()
             only sets a demo text property, it does not touch any model. --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Modals i confirmation dialog (interaktivno)" description="Stvarni Livewire wire:model toggle — otvori, zatvori (Escape/backdrop/dugme), potvrdi." />
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-ui.button variant="primary" wire:click="$set('showModal', true)">Otvori modal (demo)</x-ui.button>
                <x-ui.button variant="danger" wire:click="$set('showConfirmDialog', true)">Otvori confirmation dialog (demo)</x-ui.button>
                @if ($confirmResult)
                    <span class="font-ui text-caption text-success">{{ $confirmResult }}</span>
                @endif
            </div>

            <x-ui.overlays.modal wire:model="showModal">
                <x-slot name="header">Primjer modala (demo)</x-slot>
                Ovo je demonstracijski sadržaj modala — ne stvarna poslovna forma. Zatvorite ga pritiskom na Escape, klikom izvan modala, ili dugmetom ispod.
                <x-slot name="footer">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close')">Zatvori</x-ui.button>
                </x-slot>
            </x-ui.overlays.modal>

            <x-ui.overlays.confirmation-dialog wire:model="showConfirmDialog" variant="danger" title="Obrisati artikal? (demo)">
                Ovo je demonstracijski tekst — potvrda ne briše ništa, samo postavlja poruku ispod dugmadi.
                <x-slot name="footer">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close')">Odustani</x-ui.button>
                    <x-ui.button variant="danger" wire:click="confirmDemoAction" wire:loading.attr="disabled" wire:target="confirmDemoAction">Obriši (demo)</x-ui.button>
                </x-slot>
            </x-ui.overlays.confirmation-dialog>
        </x-ui.data.card>

        {{-- Icons --}}
        <x-ui.data.card>
            <x-ui.layout.section-header title="Icons (Lucide)" />
            <div class="mt-4 grid grid-cols-5 gap-4 sm:grid-cols-10">
                @foreach(['check','x','x-circle','chevron-down','chevron-up','chevron-left','chevron-right','alert-circle','alert-triangle','info','loader-2','inbox','search','user','plus','trash-2','pencil','eye','eye-off','menu','layout-dashboard','package','clipboard-list','history','users','settings','log-out','warehouse','calendar','wallet','panel-left-close','panel-left-open'] as $iconName)
                    <div class="flex flex-col items-center gap-1 text-muted">
                        <x-ui.icon :name="$iconName" class="size-5" />
                        <span class="font-ui text-[10px]">{{ $iconName }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.data.card>

    </div>
</x-ui.layout.content-container>
