# Inventura App – Phase 01.8.4–01.8.6 – Design System Foundation & Reusable Blade Components

**(Nadograđeno §11: Phase 01.8 Foundation Finalization, isti dan — funkcionalne boje/Inter self-hosting formalno usvojeni, 12 dodatnih ikona, guardovana interaktivna `/_dev/ui-preview` ruta. Vidi §11 za detalje i ažuriran status §9. Nadograđeno §12: ispravka `MissingLayoutException` otkrivenog ručnim testiranjem u browseru, isti dan.)**

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, middleware, autentifikaciju, korisničke uloge, šemu baze, poslovnu logiku, obračune inventure, historijske podatke niti pravila vidljivosti finansijskih podataka — potvrđeno u §6, §9 i (za §11 izmjene) §11.6.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md), [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-016/D-017/D-019/D-020/D-021, [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md). Figma referenca (vizuelna, ne implementaciona): https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298.

## 0. Sažetak

Implementirani su Tailwind design tokens i 28 reusable Blade komponenti (`resources/views/components/ui/`) prema odobrenom "Clean SaaS" vizuelnom identitetu, bez dirranja postojećih ekrana, bez nove rute, bez novih dependency-ja i bez nadogradnje Tailwind-a (ostaje v3.4). Dodano je 6 novih automatizovanih testova (163/0/6/726 ukupno, bez regresije). Frontend production build prolazi. Lucide ikonografija je ugrađena kao statički SVG sa path podacima preuzetim doslovno sa zvaničnog `lucide-static` paketa (ne instaliranog, samo pročitanog kao referenca), ne kao aproksimacija.

**§11 dodaje (isti dan, Phase 01.8 Foundation Finalization):** funkcionalne boje i Inter self-hosting formalno usvojeni (bez izmjene vrijednosti); self-hosted `InterVariable.woff2` (zvanični izvor, OFL-1.1 licenca sačuvana); 12 dodatnih Lucide ikona (31 ukupno); guardovana, stvarno interaktivna `/_dev/ui-preview` ruta (local-only, Super Admin, bez poslovnih upisa, bez novog autorizacijskog mehanizma) posluživana novom Livewire komponentom `App\Livewire\Dev\UiPreview`; 5 novih automatizovanih testova (168/0/6/745 ukupno, bez regresije). I dalje bez novih dependency-ja.

**§12 dodaje (ispravka, isti dan):** ručno testiranje u browseru je otkrilo HTTP 500 (`MissingLayoutException`) koji nijedan automatizovani test iz §11 nije uhvatio (uzrok: Livewire-ov "full-page component" layout mehanizam se aktivira samo kroz pravu HTTP rutu, ne kroz `Livewire::test()`). Ispravljeno lokalno u `UiPreview` komponenti preko `#[Layout('dev.preview-shell')]` atributa i novog `resources/views/dev/preview-shell.blade.php` fajla, bez ikakve izmjene globalne Livewire konfiguracije. Dodan 1 novi regresijski test koji izvršava pravi HTTP GET kroz pravu, neizmijenjenu `routes/web.php` definiciju (169/0/6/747 ukupno).

## 1. Pregled prije implementacije (frontend arhitektura)

| Nalaz | Detalj |
|---|---|
| Tailwind verzija | `^3.4.0`, PostCSS-bazirano (`postcss.config.js` → `tailwindcss: {}`), `tailwind.config.js` u v3 formatu. `@tailwindcss/vite` paket postoji u `package.json` kao neiskorišten devDependency (interno povlači Tailwind 4.2.1 u `node_modules`, ali `vite.config.js` ga nigdje ne registruje) — **ostaje neaktivan**, nije dirnut, i ne predstavlja stvarnu v4 instalaciju aplikacije. |
| Postojeći Blade komponenti | 26 fajlova u `resources/views/components/` — Jetstream scaffold (`button`, `input`, `label`, `modal`, `dialog-modal`, `confirmation-modal`, `dropdown`, `nav-link`, `banner`, itd.), indigo/gray paleta, `font-sans`(Figtree)/`font-oswald` aktivno korišteni na 6+11 mjesta. Nijedan nije mijenjan. |
| `font-sans` upotreba | Aktivna na `layouts/app.blade.php`, `layouts/guest.blade.php`, `welcome.blade.php` (login/reset/Jetstream profil ekrani) — razlog zašto Inter nije repointovan na `sans` (vidi `DESIGN_SYSTEM.md` §2.3). |
| Ikonografija | Nijedan icon paket (ni Composer ni NPM) prije ove faze. Postojeći Blade fajlovi (`banner`, `confirmation-modal`, `dialog-modal`) koriste ručno ukucane Heroicons SVG path-ove, bez biblioteke. |
| Jetstream/Livewire integracija | `config/jetstream.php` stack `livewire`, `Features::teams(['invitations' => false])`. `<x-modal>` koristi `x-data`/`@entangle`/`x-trap` (Alpine, Livewire-vezano). Ništa od ovoga nije mijenjano. |
| Node okruženje | `node_modules` već instaliran (nije pokretan `npm install` za nove pakete — potvrđeno: `package-lock.json`/`package.json`/`composer.lock`/`composer.json` nemaju nijednu izmjenu, vidi §7). |

## 2. Implementirani design tokens (`tailwind.config.js`)

Sve izmjene su **aditivne** (`theme.extend`) — nijedan postojeći Tailwind default ključ nije prepisan, pa nijedan postojeći ekran ne mijenja izgled kao nuspojava ovog fajla.

| Kategorija | Novi tokeni | Napomena |
|---|---|---|
| `colors` | `primary`/`primary-hover`/`primary-subtle`, `canvas`, `surface`, `line`, `ink`, `muted`, `success`/`success-subtle`, `danger`/`danger-subtle`, `warning`/`warning-subtle` | Prvih 8 = Usvojeno. Zadnjih 6 = Predloženo (zadatak ih sam tako označava). Detalji i hex vrijednosti u `DESIGN_SYSTEM.md` §1. |
| `fontFamily` | `ui` (Inter + sistemski fallback) | Nov, odvojen od postojećeg `sans`/`oswald` — razlog u `DESIGN_SYSTEM.md` §2.3. |
| `fontSize` | `page-title`, `section-title`, `body`, `label`, `caption` | Tačno odobrena skala (30/18/14/14/12px) sa line-height/weight. |
| `width` | `sidebar` (248px) | Jedina stvarno nova širina — nema Tailwind default koji se poklapa. |
| `height` | `header` (72px) | Isto. |
| `borderRadius` | `button` (8px), `card` (12px) | **Aliasi** postojećih `lg`/`xl` — ista vrijednost, ne nova. |
| `boxShadow` | `card`, `dropdown` | "Minimalne sjene" princip — suptilne, niskog intenziteta. |

**Nije dodano jer već postoji kao Tailwind v3.4 default** (vidi `DESIGN_SYSTEM.md` §3.2 za punu tabelu): spacing 4/8/12/16/20/24/32px (= `1`-`8`), button height 44px (= `h-11`).

`resources/css/app.css`: dodan isključivo **komentar** (neaktivan, ne-kompajlirajući CSS komentar) sa predloženim `@font-face` blokom za buduće self-hosting Inter-a. Zero efekat na build output — potvrđeno (§7).

## 3. Kreirane i ponovo korištene komponente

28 novih fajlova pod `resources/views/components/ui/` (puna struktura, props i primjeri korištenja u `DESIGN_SYSTEM.md` §5.1). Tri ponovo koriste postojeći mehanizam umjesto dupliciranja (`DESIGN_SYSTEM.md` §5.3):

- `ui.overlays.modal` i `ui.overlays.confirmation-dialog` → wrapperi oko postojećeg `<x-modal>` (Alpine `x-trap`/Escape/`@entangle` logika nije prepisana, samo restilizovana unutrašnjost).
- `ui.forms.error` → isti `@error()` Blade direktiv kao postojeći `<x-input-error>`.

Nijedan postojeći fajl u `resources/views/components/*.blade.php` (van `ui/`) nije mijenjan.

### 3.1. Primjeri korištenja

```blade
{{-- Button varijante (jedna komponenta, props, ne 6 fajlova) --}}
<x-ui.button variant="primary" type="submit">Sačuvaj</x-ui.button>
<x-ui.button variant="secondary" type="button">Odustani</x-ui.button>
<x-ui.button variant="danger" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">Obriši</x-ui.button>
<x-ui.button variant="primary" :loading="$isSaving">Sačuvaj</x-ui.button>

{{-- Forma sa Livewire wire:model i Laravel validacijom --}}
<x-ui.forms.label value="Naziv artikla" required for="name" />
<x-ui.forms.input name="name" wire:model="name" :invalid="$errors->has('name')" />
<x-ui.forms.error for="name" />

{{-- Confirmation dialog nad postojećim wire:model togglom --}}
<x-ui.overlays.confirmation-dialog wire:model="confirmingProductDeletion" variant="danger" title="Obrisati artikal?">
    Ova radnja se ne može poništiti.
    <x-slot name="footer">
        <x-ui.button variant="secondary" x-on:click="$dispatch('close')">Odustani</x-ui.button>
        <x-ui.button variant="danger" wire:click="deleteProduct" wire:loading.attr="disabled">Obriši</x-ui.button>
    </x-slot>
</x-ui.overlays.confirmation-dialog>

{{-- Tabela --}}
<x-ui.data.table>
    <thead><tr>
        <x-ui.data.table-header>Naziv</x-ui.data.table-header>
        <x-ui.data.table-header>Status</x-ui.data.table-header>
    </tr></thead>
    <tbody class="divide-y divide-line">
        @foreach ($products as $product)
            <x-ui.data.table-row wire:key="product-{{ $product->id }}">
                <x-ui.data.table-cell>{{ $product->name }}</x-ui.data.table-cell>
                <x-ui.data.table-cell><x-ui.data.badge variant="success">Aktivan</x-ui.data.badge></x-ui.data.table-cell>
            </x-ui.data.table-row>
        @endforeach
    </tbody>
</x-ui.data.table>
```

## 4. Ikonografija

19 Lucide ikona (`check`, `x`, `x-circle`, `chevron-{down,up,left,right}`, `alert-circle`, `alert-triangle`, `info`, `loader-2`, `inbox`, `search`, `user`, `plus`, `trash-2`, `pencil`, `eye`, `eye-off`, `menu`) ugrađeno u `x-ui.icon` kao statički inline SVG.

**Postupak (bez instalacije paketa):** path podaci preuzeti sa `https://cdn.jsdelivr.net/npm/lucide-static@latest/icons/<ime>.svg` — javni CDN koji servira sadržaj `lucide-static` npm paketa (verzija 1.96.0 u trenutku preuzimanja), pročitan read-only putem `curl` radi referentnih podataka, **ne instaliran** kao dependency (ne postoji u `package.json`/`package-lock.json`). Path `d`/`circle`/`polyline`/`line` elementi su prekopirani **doslovno**, bez izmjene — ovo je provjerljivo tačnije od ručnog pamćenja/aproksimacije ikonica. Licenca: ISC (Lucide), kompatibilna sa upotrebom bez atribucije u kodu (napomena o porijeklu je u komentaru `icon.blade.php`).

Nepoznato ime ikone renderuje prazan `<svg>` bez greške (testirano, §5).

**Ako zatreba širi set:** dvije opcije predložene u `DESIGN_SYSTEM.md` §6, obje čekaju odobrenje (ručno dodavanje dodatnih ikona istim postupkom, ili instalacija `blade-ui-kit/blade-icons` paketa).

## 5. Component Preview — bez nove rute

`resources/views/dev/ui-preview.blade.php` — kompletan "kitchen sink" prikaz svih 28 komponenti (boje, tipografija, dugmad, forme, kartice, tabela, bedževi, alerti, empty/loading stanja, statički mockup modala, breadcrumb/nav-item/avatar, sve ikone). **Nije ni u jednoj ruti** — `routes/web.php`/`routes/access.php` nisu dirani.

**Kako ga lokalno pogledati bez rute** (potvrđeno da radi, §7):

```
php artisan tinker --execute="
view()->share('errors', new \Illuminate\Support\ViewErrorBag);
file_put_contents('C:/Users/PC/Desktop/ui-preview.html', view('dev.ui-preview')->render());
"
```

zatim otvoriti `C:\Users\PC\Desktop\ui-preview.html` direktno u pregledaču (lokalni fajl, ne HTTP, ne zahtijeva server ni autorizaciju, ne postoji javno). CSS/JS se učitavaju preko `@vite()` iz `public/build/` (već generisano, §7) — build mora biti svjež (`npm run build`) da linkovi u manifestu budu validni.

**Ako se ipak želi pregledati kroz pravi HTTP zahtjev u browseru** (predloženo, čeka odobrenje — nije dodano):

```php
// routes/web.php — PRIJEDLOG, NIJE DODANO
if (app()->environment('local')) {
    Route::get('/_dev/ui-preview', fn () => view('dev.ui-preview'))
        ->middleware(['auth', 'can:access-platform']) // samo Super Admin, nikad javno
        ->name('dev.ui-preview');
}
```

Guard `app()->environment('local')` sprečava registraciju rute izvan lokalnog razvojnog okruženja čak i da se greškom deploy-uje; `can:access-platform` sprečava da bilo koji Owner/Employee pristupi (koristi postojeći Gate iz Phase 01, ne nov mehanizam); ne zaobilazi nijednu postojeću autorizaciju. I dalje zahtijeva eksplicitno odobrenje prije dodavanja u `routes/web.php`.

## 6. Sigurnosna provjera (Phase 01.8 ograničenja, §6 zadatka)

| Provjera | Rezultat |
|---|---|
| Tenant arhitektura / `ResolveTenant` / `TenantContext` / `ValidateAssignment` | Nedirnuto — `git status` ne pokazuje nijednu izmjenu u `app/Tenancy/`. |
| Policies | Nedirnuto — `app/Policies/*` bez izmjena. |
| Middleware / autentifikacija | Nedirnuto — `app/Http/Middleware/*`, Fortify/Jetstream provideri bez izmjena. |
| Korisničke uloge | Nedirnuto — `app/Enums/AccessRole.php` bez izmjena. |
| Šema baze | Nedirnuto — nema novih migracija, `database/migrations/` nepromijenjen. |
| Poslovna logika / obračuni inventure | Nedirnuto — `app/Actions/Inventory/SaveInventory.php`, `app/Livewire/Inventory/*`, `app/Livewire/Products/*` bez izmjena. |
| Historijski podaci | Nedirnuto — nijedan DB upit izvršen u ovoj fazi (potvrđeno: nijedan fajl u ovoj fazi ne poziva `DB::`/Eloquent prema `inventura` bazi; sve novo su statički Blade predlošci i konfiguracija). |
| Finansijska vidljivost | Nedirnuto i **eksplicitno zaštićeno u dizajnu**: `ui.data.stat-card` i slične prikazne komponente namjerno ne čitaju ništa iz baze same — primaju već-autorizovanu vrijednost kao prop (vidi upozoravajući komentar u `stat-card.blade.php` i `DESIGN_SYSTEM.md` §8). Nijedna nova komponenta ne prikazuje `purchase_price` niti bilo šta izvedeno iz njega; demonstracijski podaci u `ui-preview.blade.php` su izmišljeni brojevi ("Primjer brojača A: 128"), ne upit nad `inventura` bazom. |
| UI kao zamjena za serversku autorizaciju | Nijedna nova komponenta ne sadrži logiku odlučivanja "ko smije šta vidjeti" — to ostaje na pozivaocu (Livewire komponenta + Policy), tačno kako je bilo i prije ove faze. |
| Figma demo podaci kao izvor finansijskih pravila | Nisu korišteni — Figma je konsultovana isključivo kao vizuelna referenca (raspored, boje, tipografija), ne kao izvor brojki ili formula. |
| Sidebar/header/redizajn postojećih ekrana | Nije implementirano — `ui.nav.*` i `ui.layout.*` su samostalni, nedovezani primitivi pripremljeni za 01.8.7/01.8.8, ne ožičeni u `navigation-menu.blade.php` ni `layouts/admin.blade.php`. |

## 7. Rezultati verifikacije

| Provjera | Rezultat |
|---|---|
| `php vendor/bin/pest --colors=never --compact --display-skipped` | **163 passed, 0 failed, 6 skipped, 726 assertions** (157/661 prije ove faze + 6 novih testova/65 assertions — vidi §7.1). Identični 6 skip-ova kao u Phase 01.7 (namjerna feature-isključenja, ne sigurnosni testovi). |
| `npm run build` (`vite build`) | **Uspješan**, bez grešaka. `public/build/manifest.json` (0.33kB), `app-*.css` (82.05kB, gzip 13.59kB — porast sa ranijih build-ova usljed novih Tailwind klasa generisanih skeniranjem `ui/*`), `app-*.js` (37.17kB, nepromijenjen — nijedan JS fajl nije dirnut). |
| `git diff --check` | Čisto (exit 0), bez whitespace grešaka. |
| `git status` | 2 izmijenjena praćena fajla (`resources/css/app.css`, `tailwind.config.js` — oba čisto aditivna), 4 nova untracked (`docs/DESIGN_SYSTEM.md`, `resources/views/components/ui/`, `resources/views/dev/`, `tests/Feature/DesignSystemFoundationTest.php`). Nema izmjena u `package.json`/`package-lock.json`/`composer.json`/`composer.lock` — potvrđeno da nije instaliran nijedan nov dependency. |
| Kompatibilnost postojećih ekrana | Potvrđeno indirektno kroz nepromijenjen broj/rezultat postojećih 157 testova (Livewire komponente Dashboard/Products/Create/Date/Show se i dalje renderuju identično — nijedan od njihovih Blade predložaka nije dirnut, nijedan ne referencira `ui.*`). Nije ponovljeno ručno u browseru (nema potrebe — kod koji određuje njihov izgled nije mijenjan). |
| Blade rendering (nove komponente) | Potvrđeno direktno: `php artisan tinker` render cijelog `dev.ui-preview` (45.011 bajtova HTML, bez grešaka) + 6 novih Pest testova koji renderuju svaku komponentu/varijantu pojedinačno. |
| Livewire kompatibilnost | Potvrđeno testom `forwards arbitrary attributes (wire:model, wire:click, x-on) through to the rendered element` — `wire:model`, `wire:click`, `wire:loading.attr` prolaze kroz `$attributes` netaknuti do stvarnog DOM elementa. |
| Očuvanje autorizacije | Potvrđeno §6 tabelom — nijedan autorizacijski fajl nije dirnut; svih 157 prethodnih sigurnosnih testova i dalje prolazi bez izmjene. |
| Pristupačnost novih komponenti | **Strukturni pregled** (ne automatizovan alat, ne live browser screen-reader test — vidi §8 za ograničenje): svi interaktivni elementi (`button`, `forms.input/select/textarea/checkbox`, `nav-item`, alert dismiss dugme) imaju `focus:ring-2 focus:ring-primary focus:ring-offset-2`; ikone imaju `aria-hidden="true"`; `avatar` ima `alt`; `breadcrumb` ima `aria-label="Breadcrumb"` i `aria-current="page"` na trenutnoj stavci; `alert` ima `role="alert"`; modal naslijeđuje `<x-modal>`-ovu postojeću `x-trap.inert.noscroll` fokus-zamku i Escape podršku. Kontrast: `primary` (#2563EB, Tailwind blue-600 vrijednost) na bijeloj pozadini i bijeli tekst na `primary` pozadini su u opsegu koji standardno zadovoljava WCAG AA za dugmad; funkcionalne boje su namjerno implementirane kao tamni tekst na svijetlom tintu (npr. `text-success` na `bg-success-subtle`), ne kao bijeli tekst na punoj boji, upravo radi kontrasta. Nije izvršeno mjerenje alatom (npr. axe-core) — nije dodan nijedan nov dependency za to u ovoj fazi. |
| Responsive ponašanje | **Strukturni pregled**: `content-container` ima responsive padding (`px-4 sm:px-6 lg:px-8`), `page-header` prelazi iz `flex-col` u `sm:flex-row`, tabela je omotana u `overflow-x-auto`, `breadcrumb` koristi `flex-wrap`, preview grid-ovi koriste `sm:grid-cols-*`. Nije ručno testirano na stvarnom uređaju/browseru (nema rute za to — vidi §8). |

### 7.1. Novi testovi (`tests/Feature/DesignSystemFoundationTest.php`)

6 novih testova, 65 assertions: kompletan render `dev.ui-preview` bez greške (sa markerom po kategoriji komponenti), render svih 19 registrovanih ikona sa provjerom da svaka ima stvarni SVG shape element, fail-soft ponašanje za nepoznato ime ikone, uslovno `border-danger` stilovanje input polja, `bg-primary`/`bg-danger` po varijanti dugmeta, i eksplicitna provjera da `wire:model`/`wire:click`/`wire:loading.attr` prežive attribute forwarding.

## 8. Poznati nedostaci

- **Nema live browser vizuelne/responsive provjere.** Pošto zadatak eksplicitno zabranjuje dodavanje nove rute bez odobrenja, nije bilo moguće otvoriti `ui-preview` kroz pravi HTTP zahtjev u ovoj sesiji. Verifikacija je ograničena na: statičko renderovanje (tinker, §5), strukturni pregled klasa/ARIA atributa (§7), i automatizovane Pest provjere sadržaja. **Preporučeno prije 01.8.7:** korisnik lično otvori generisani `ui-preview.html` (postupak u §5) u stvarnom browseru (desktop + mobilni viewport) radi vizuelne potvrde.
- **Funkcionalne boje (success/danger/warning) nisu formalno odobrene** — implementirane jer su potrebne za rad `alert`/`badge`, ali ostaju "Predloženo" dok vlasnik projekta eksplicitno ne potvrdi (vidi `DECISION_LOG.md` D-017).
- **Inter font nije self-hosted** — trenutno fallback na sistemski UI font. Predlog integracije dokumentovan (`DESIGN_SYSTEM.md` §2.2), čeka odobrenje prije dodavanja binarnog font fajla u repo.
- **`ui.overlays.modal`/`confirmation-dialog` se ne mogu interaktivno otvoriti u statičkom pregledu** — njihov `<x-modal>` toggle zahtijeva živi Livewire `wire:model` kontekst. `ui-preview.blade.php` zato prikazuje samo statički vizuelni mockup iste unutrašnje strukture (vidi komentar u fajlu). Stvarni toggle će se prvi put vidjeti kad neka buduća komponenta/ekran stvarno koristi `ui.overlays.*` sa pravim Livewire property-jem.
- **`rounded-button`/`rounded-card` su aliasi postojećih `lg`/`xl`**, ne novi brojevi — namjerno, radi čitljivosti markup-a, ali znači da postoje dva imena za istu vrijednost u konfiguraciji (dokumentovano, ne greška).
- **Nijedan postojeći ekran još ne koristi `ui/*` komponente** — to je namjerno (01.8.7/01.8.8 opseg), ali znači da ova faza sama po sebi ne mijenja korisničko iskustvo; vrijednost se materijalizuje tek kad 01.8.7+ počne koristiti ove komponente.

## 9. Odluke koje zahtijevaju odobrenje (Status nakon §11 — Phase 01.8 Foundation Finalization)

**Napomena (26.12.2026.):** Stavke 1, 2 i 4 ispod su riješene istog dana u "Phase 01.8 Foundation Finalization" (vidi §11). Tekst stavki ostaje nepromijenjen kao historijski zapis onoga što je traženo; status rješenja je dodan uz svaku.

1. **Funkcionalne boje** (success `#15803D`/`#F0FDF4`, danger `#DC2626`/`#FEF2F2`, warning `#92400E`/`#FFFBEB`) — formalna potvrda, ili izmjena prije nego 01.8.7 počne naveliko koristiti `alert`/`badge` na stvarnim ekranima. **→ RIJEŠENO, Usvojeno (§11.1, DECISION_LOG.md D-019).**
2. **Inter self-hosting** — dodavanje `InterVariable.woff2` u `public/fonts/inter/` i aktivacija pripremljenog `@font-face` bloka u `app.css` (postupak u `DESIGN_SYSTEM.md` §2.2). **→ RIJEŠENO, Usvojeno (§11.2, DECISION_LOG.md D-019).**
3. **Širi set ikona ako zatreba** — ručno dodavanje (bez dependency-ja) nasuprot instalacije `blade-ui-kit/blade-icons` paketa (`DESIGN_SYSTEM.md` §6). **→ Djelimično riješeno:** 12 dodatnih ikona ručno dodano istim postupkom (§11.3, DECISION_LOG.md D-020); odluka paket-ili-ne ostaje otvorena iznad trenutnog seta od 31.
4. **Guarded `/_dev/ui-preview` ruta** (predložena u §5) — ako se želi pregled kroz pravi browser umjesto generisanog statičkog HTML-a. **→ RIJEŠENO, Usvojeno i implementirano (§11.4, DECISION_LOG.md D-021).**
5. **Da li `sans` token (ili cijeli `layouts/app`/`layouts/guest`/`welcome` ekrani) prelazi na Inter/`font-ui`** tokom 01.8.7/01.8.8, ili ti ekrani ostaju na Figtree trajno — nije odlučeno, namjerno odgođeno (§2.3 `DESIGN_SYSTEM.md`). **I dalje odgođeno** — Inter je odobren kao tehnologija/jedinstvena tipografija (D-019), ali migracija konkretnih ekrana i dalje čeka 01.8.7/01.8.8.

## 11. Phase 01.8 Foundation Finalization (26.12.2026.)

Nadogradnja istog dana, nakon pregleda ovog izvještaja — vlasnik projekta je odobrio sve četiri odluke iz §9 (osim §9.3 koja ostaje djelimično otvorena) i zatražio dodatne konkretne izmjene. Sve izmjene su strogo vizuelne/pomoćne — nema izmjene tenant arhitekture, autorizacije, baze podataka ni poslovne logike (potvrđeno ponovo u §11.6, isti obrazac kao §6).

### 11.1. Funkcionalne boje — formalno Usvojeno

Nijedna hex vrijednost nije mijenjana. `tailwind.config.js` komentari ažurirani sa "Predloženo"/"subject to change" na "Usvojeno". Vidi `DECISION_LOG.md` D-019 i `DESIGN_SYSTEM.md` §1.2.

### 11.2. Inter self-hosting — aktiviran

- `public/fonts/inter/InterVariable.woff2` — preuzet direktno sa zvaničnog izvora `https://github.com/rsms/inter/releases/tag/v4.1` (verzija 4.1, `Inter-4.1.zip` → `web/InterVariable.woff2`), ne sa treće strane ili CDN aproksimacije.
- `public/fonts/inter/LICENSE.txt` — SIL Open Font License 1.1, kopirana doslovno iz zvaničnog release paketa.
- `public/fonts/inter/VERSION.txt` — izvor, verzija, datum preuzimanja, sadržaj fajla (za buduću provjeru/nadogradnju).
- `resources/css/app.css` — `@font-face` blok otkomentarisan i aktiviran: `font-weight: 400 700` (poklapa se sa odobrenom tipografskom skalom, ne pun 100-900 opseg koji font fizički podržava), `font-display: swap` (sprečava FOIT), `src` pokazuje na `/fonts/inter/InterVariable.woff2`, format `woff2-variations`.
- `tailwind.config.js` — `font-ui` nije mijenjan (već je od 01.8.4 navodio "Inter" prvo); samo komentar ažuriran da odražava da je font sada stvarno učitan, ne samo fallback.
- Inter je odobren kao **jedinstvena tipografija cijele aplikacije** — ali migracija `layouts/app`/`layouts/guest`/`welcome` (trenutno `font-sans`/Figtree) na Inter/`font-ui` je eksplicitno odgođena za 01.8.7/01.8.8 (izvršava se postepeno, ne odjednom ovdje) — vidi `DECISION_LOG.md` D-019 tačka 3.
- Build provjera: `npm run build` javlja informativnu poruku da se `/fonts/inter/InterVariable.woff2` "didn't resolve at build time" — ovo je očekivano i bezopasno: putanja je apsolutna (`/fonts/...`), namjerno van Vite asset pipeline-a (font se poslužuje direktno iz `public/`), razrješava se u runtime-u u browseru, ne u build koraku.

### 11.3. 12 dodatnih Lucide ikona

`layout-dashboard`, `package`, `clipboard-list`, `history`, `users`, `settings`, `log-out`, `warehouse`, `calendar`, `wallet`, `panel-left-close`, `panel-left-open` — dodano u `resources/views/components/ui/icon.blade.php`, istim postupkom kao prvih 19 (§4 iznad): path podaci preuzeti doslovno sa `cdn.jsdelivr.net/npm/lucide-static@latest` (i dalje verzija 1.96.0, isti CDN snapshot), ne instaliran kao dependency. `x-ui.icon` registry sada broji 31 ikonu. Postojeći inline SVG pristup je zadržan — zadatak je eksplicitno tražio "Zadržavamo postojeći inline SVG pristup", ne instalaciju paketa. Vidi `DECISION_LOG.md` D-020.

### 11.4. Guardovana interaktivna `/_dev/ui-preview` ruta

- **Ruta** (`routes/web.php`): `Route::get('/_dev/ui-preview', UiPreview::class)->middleware(['auth', 'can:access-platform'])`, registrovana isključivo unutar `if (app()->environment('local'))` bloka — identičan obrazac kao postojeća `/admin` ruta, isti Gate, bez novog autorizacijskog mehanizma.
- **Nova Livewire komponenta** `App\Livewire\Dev\UiPreview` (`app/Livewire/Dev/UiPreview.php`) — namjerno van `App\Livewire\Inventory\*`/`App\Livewire\Products\*` namespace-a, pa je `RequireTenant::protectLivewire()` ne tenant-veže (Super Admin nema tim, pa bi tenant-binding uvijek pucao 403 i za validnog Super Admina da je komponenta u pogrešnom namespace-u). Komponenta ponovo provjerava `Gate::allows('access-platform')` **i** `app()->environment('local')` u `mount()` i u svakoj akciji (`guard()` metoda) — jer Livewire akcije (`wire:click` i sl.) idu na zaseban `/livewire/update` endpoint koji ne nasleđuje middleware stranice koja je prvobitno renderovala komponentu. Ovo je isto obrazloženje koje AGENTS.md §5 traži za poslovne Livewire komponente, primijenjeno ovdje iz opreza premda ovo nije poslovna operacija.
- **Status računa/sesije/obavezna promjena lozinke:** nije dodan nijedan nov mehanizam — `RejectInactiveAccount` (vezan na `EnsureAccountAccess`) je već globalno zakačen na `web` middleware grupu u `bootstrap/app.php` i važi za svaku rutu, uključujući ovu.
- **Interaktivnost (bez poslovnih upisa):**
  - **Modal** — `<x-ui.overlays.modal wire:model="showModal">`, stvaran Livewire `wire:model` toggle (ne više statički mockup kao u 01.8.4-6).
  - **Confirmation dialog** — `<x-ui.overlays.confirmation-dialog wire:model="showConfirmDialog">`; "Obriši (demo)" dugme poziva `confirmDemoAction()`, koja samo postavlja demo string (`confirmResult`) i zatvara dialog — ne poziva nijedan Eloquent model, nijedan `DB::` upit.
  - **Loading state** — dugme "Pokreni demo učitavanje" poziva `simulateLoading()` (server-side `usleep(600ms)`, bez efekta na bilo šta), demonstrira `wire:loading` prelaz na postojećoj `x-ui.feedback.loading-state` komponenti.
- **Demonstracijski podaci:** nepromijenjeno iz 01.8.4-6 — sve vrijednosti na stranici (brojevi, nazivi artikala, itd.) su izmišljene, ne iz baze.

### 11.5. Testovi (`tests/Feature/Dev/UiPreviewTest.php`, 5 novih testova)

- Ruta vraća 404 izvan local okruženja — dokazano direktno time što se **cijeli automatizovani test paket izvršava u `testing` environment-u**, nikad `local` (`tests/TestCase.php`, `DECISION_LOG.md` D-015) — ovo nije simulacija, nego stvaran dokaz da ruta ne postoji u bilo kojem ne-local okruženju.
- Validan Super Admin (aktivan, bez `must_change_password`) može montirati i koristiti komponentu (`Livewire::test(UiPreview::class)->assertOk()`), uključujući dugmad za modal/confirmation/loading.
- Owner, Employee i gost **ne mogu** (403) — testirano tako što se komponenta direktno testira preko `Livewire::test()` uz privremeno postavljen `app()['env'] = 'local'` unutar samog testa (samo string koji `app()->environment()` čita u trenutku poziva, ne DB konekcija niti bilo šta što `tests/TestCase.php`-ov sigurnosni mehanizam štiti) — ovo omogućava da se Super-Admin-only grana koda unutar `guard()` stvarno izvrši i dokaže, bez slabljenja D-015 izolacije (ruta i dalje nikad nije registrovana u ovom test paketu; mijenja se samo runtime zastavica koju komponenta sama čita).
- `confirmDemoAction()` zaista mijenja samo `showConfirmDialog`/`confirmResult` property, bez ijednog pogotka na bazu (nema `assertDatabaseCount`/model provjere jer nema modela koji bi se dirao).
- `tests/Feature/DesignSystemFoundationTest.php` je izgubila svoj stari test punog statičkog renderovanja (`view('dev.ui-preview')->render()`) jer stranica sada sadrži stvaran `@entangle` (zahtijeva aktivan Livewire komponent kontekst, `$__livewire`) — zamijenjen je jačim dokazom u novom test fajlu (stvaran Super Admin auth kontekst, stvarna interaktivnost), ne jednostavno uklonjen. Isti fajl je dobio i 12 novih imena u testu "renders every registered icon" i ispravku shape-detekcije (`<rect>` dodan uz `<path>`/`<circle>`/`<polyline>`/`<line>` jer nove ikone koriste `<rect>`).

### 11.6. Sigurnosna provjera (ponovljena za §11 izmjene)

Isti obrazac kao §6: nedirnuto `app/Tenancy/*`, `app/Policies/*`, `app/Http/Middleware/*` (osim čitanja, ne izmjene), `app/Enums/AccessRole.php`, `database/migrations/`, poslovna logika (`SaveInventory`, `Livewire/Inventory/*`, `Livewire/Products/*`). Jedina nova autorizacijska površina (`routes/web.php` nova ruta, `App\Livewire\Dev\UiPreview`) ponovo koristi postojeći `access-platform` Gate — nema novog `Gate::define`, nema izmjene `AppServiceProvider.php`. Nijedan upit prema `inventura` bazi iz ovog rada (sve demo vrijednosti su literal stringovi/brojevi u Blade predlošku i komponenti).

### 11.7. Rezultati verifikacije (§11, prije §12 ispravke)

| Provjera | Rezultat |
|---|---|
| `php vendor/bin/pest --colors=never --compact --display-skipped` | **168 passed, 0 failed, 6 skipped, 745 assertions** (163/726 iz 01.8.4-6 + 5 novih testova/19 assertions). Identičnih 6 skipova. |
| `npm run build` | Uspješan. `app-*.css` 81.91kB/gzip 13.64kB (blag porast, nove utility klase u preview-u), `app-*.js` 37.17kB (nepromijenjen). Informativna (ne error) poruka o font putanji — objašnjeno u §11.2. |
| `git diff --check` | Čisto (exit 0). |
| `git status` | Nema izmjena u `package.json`/`package-lock.json`/`composer.json`/`composer.lock` — potvrđeno ponovo, nijedan nov dependency. |

**Napomena (vidi §12):** Pest/build/diff-check iz §11.7 su svi prošli jer nijedan od njih stvarno ne izvršava pravi HTTP GET na `/_dev/ui-preview` protiv Livewire-ove stvarne "full-page component" dispatch logike. Korisnik je, testirajući ručno u browseru kao Super Admin, dobio HTTP 500 (`Livewire\Features\SupportPageComponents\MissingLayoutException: ... [components.layouts.app]`). Ispravka i uzrok dokumentovani u §12.

## 12. Ispravka — `MissingLayoutException` pri stvarnom pristupu ruti (26.12.2026., ista sesija)

### 12.1. Uzrok

Livewire 3 komponentu korištenu direktno kao Route cilj (`Route::get('/_dev/ui-preview', UiPreview::class)`) tretira kao **"full-page component"**: `HandlesPageComponents::__invoke()` uvijek uzima HTML koji vrati `UiPreview::render()` kao *sadržaj* i omotava ga u zaseban **layout** (vidi `vendor/livewire/livewire/src/Features/SupportPageComponents/*`). Podrazumijevani layout je `config('livewire.layout')` = `"components.layouts.app"`, tj. očekuje se fajl `resources/views/components/layouts/app.blade.php`. Ovaj projekat **nikad nije imao** taj fajl/konvenciju — koristi `resources/views/layouts/*.blade.php` (klasičan Blade `@extends`/`@section` stil iz Jetstream scaffold-a, ne anonimne Blade komponente). Kad je `UiPreview::render()` vratio `view('dev.ui-preview')` (koja je sama bila kompletan `<html>` dokument), Livewire je ipak pokušao tu stranicu omotati u nepostojeći `components.layouts.app` → `MissingLayoutException` → HTTP 500.

Ovo **nije** bio problem autorizacije, Gate-a, middleware-a niti rute same po sebi — ruta, `auth`, `can:access-platform` i `RejectInactiveAccount` su svi ispravno izvršeni *prije* nego što je Livewire uopšte pokušao renderovati layout; greška se desila u koraku renderovanja/omotavanja stranice.

### 12.2. Zašto to prethodni testovi nisu otkrili (zadatak §6)

`tests/Feature/Dev/UiPreviewTest.php` je u originalnoj verziji (§11.5) koristio isključivo `Livewire::test(UiPreview::class)`. **`Livewire::test()` ne prolazi kroz `HandlesPageComponents::__invoke()`** — on direktno montira/renderuje komponentu kroz Livewire-ov testni harness (`Livewire\Features\SupportTesting`), koji uzima `render()`-ov HTML *kao finalni rezultat*, bez ikakvog pokušaja omotavanja u layout. Full-page-component layout mehanizam se aktivira **isključivo** kad se komponenta stvarno pozove kao Controller preko prave HTTP rute (`$action['uses'] === 'App\Livewire\Dev\UiPreview@__invoke'`, provjereno u `SupportPageComponents::routeActionIsAPageComponent()`). Test `it('is not reachable through the real route outside local environment')` je jedini test koji je radio pravi `$this->get('/_dev/ui-preview')` poziv — ali pošto se automatizovani test paket izvršava u `testing` environment-u (D-015), ta ruta se nikad nije ni registrovala (`if (app()->environment('local'))` u `routes/web.php` je uvijek bio netačan), pa je taj test samo potvrđivao 404 prije nego što je HTTP dispatch uopšte mogao doći do Livewire-a. **Nijedan test nije stvarno izvršio pravi GET kroz registrovanu rutu sa ispravnim environment-om** — to je tačna rupa koju je korisnik ručnim testiranjem pronašao, a koju §12.5 ispravlja.

### 12.3. Ispravka — lokalno u `UiPreview`, bez globalne Livewire konfiguracije

Umjesto objavljivanja/izmjene `config('livewire.layout')` (globalno, uticalo bi na svaku buduću full-page Livewire komponentu u aplikaciji — zadatak §4 to eksplicitno zabranjuje ako je moguće riješiti lokalno):

1. **Nov fajl** `resources/views/dev/preview-shell.blade.php` — anonimna Blade komponenta koja nosi stvaran HTML omot (`<!DOCTYPE html>`/`<head>`/`@vite`/`@livewireStyles`/`<body>`/`{{ $slot }}`/`@livewireScripts`/`</body>`/`</html>`). Namjerno **van** `resources/views/components/` (nije potrebna `<x-...>` tag sintaksa za ovaj fajl, samo Livewire-ov `@component($view)` mehanizam preko dot-path imena) — smještena pored `resources/views/dev/ui-preview.blade.php` kojem logički pripada.
2. **`App\Livewire\Dev\UiPreview`** — dodan `use Livewire\Attributes\Layout;` i `#[Layout('dev.preview-shell')]` atribut na klasu. Ovo postavlja layout **isključivo za ovu jednu komponentu** (Livewire-ov `BaseLayout`/`PageComponentConfig` mehanizam), bez ikakve izmjene `config('livewire.layout')` default vrijednosti ili bilo kojeg drugog fajla van ove komponente.
3. **`resources/views/dev/ui-preview.blade.php`** — uklonjen vanjski `<!DOCTYPE html>`/`<head>`/`<body>` omot, `@vite`, `@livewireStyles`, `@livewireScripts` (sada žive isključivo u `preview-shell.blade.php`). Fajl sada sadrži samo unutrašnji sadržaj (`<x-ui.layout.content-container>...</x-ui.layout.content-container>`), koji Livewire ubacuje u `{{ $slot }}` layouta.

Nijedna autorizacija, middleware, Gate, tenant arhitektura ni poslovna logika nije dirnuta ovom ispravkom — izmjene su ograničene na dva Blade fajla i jedan PHP atribut na već postojećoj dev-only komponenti.

### 12.4. Provjera da assets/Inter/Livewire/Alpine rade

- **Vite CSS** — `@vite(['resources/css/app.css'])` sada živi u `preview-shell.blade.php`; isti poziv kao i ranije, samo premješten iz `ui-preview.blade.php` u layout. `npm run build` (već pokrenut, §7/§11.7) i dalje važi — `public/build/manifest.json` postoji, pa `@vite()` razrješava putanju bez greške.
- **Inter font** — učitava se isključivo preko kompajliranog CSS-a (`@font-face` u `app.css`, §11.2), nepromijenjeno ovom ispravkom — font ne zavisi od toga da li je `@vite()` pozvan iz layouta ili iz komponente, samo da je pozvan negdje u `<head>` prije renderovanja teksta, što i dalje jeste slučaj.
- **Livewire** — `@livewireStyles`/`@livewireScripts` sada u `<head>`/prije `</body>` **layouta** (ne komponente) — ovo je tačno Livewire-ova očekivana pozicija za full-page komponente; `wire:snapshot` hidratacijski marker se i dalje pojavljuje unutar `{{ $slot }}` sadržaja (dokazano regresijskim testom, §12.5).
- **Alpine.js** — Livewire 3 ugrađuje sopstvenu Alpine.js instancu unutar `@livewireScripts` bundle-a (nema zasebnog Alpine `<script>` taga nigdje u projektu niti je ikad bio potreban) — nepromijenjeno.
- **Sve UI komponente** — `ui-preview.blade.php` i dalje referencira iste `<x-ui.*>` komponente, nepromijenjeno; samo je vanjski HTML omot premješten u zaseban fajl.

### 12.5. Novi regresijski test (zadatak §7)

`tests/Feature/Dev/UiPreviewTest.php` — nov test `it('renders the complete page — layout included — for a real GET request, simulating local environment')`:

- Postavlja `app()['env'] = 'local'` **unutar same izvršene Application instance** (string koji `app()->environment()` čita u trenutku poziva — ne DB konekcija, ne bilo šta što `tests/TestCase.php`-ov sigurnosni mehanizam štiti).
- Zatim ponovo izvršava `Route::middleware('web')->group(base_path('routes/web.php'))` — **tačno isti mehanizam** koji `Illuminate\Foundation\Configuration\ApplicationBuilder::withRouting()` koristi za učitavanje `routes/web.php` pri pokretanju aplikacije (`Illuminate\Routing\RouteFileRegistrar::register()` interno samo radi `require $routes;`, **ne** `require_once`, pa je ponovno izvršavanje sigurno i podržano). Pošto je environment sada `local`, ovaj drugi prolaz stvarno registruje `/_dev/ui-preview` koristeći **pravi, neizmijenjen kod iz `routes/web.php`** — nema ručno prepisane/izmišljene definicije rute u testu koja bi mogla krenuti u drugom pravcu od produkcijskog koda.
- Nakon toga, `$this->actingAs($admin)->get('/_dev/ui-preview')` je **stvaran HTTP GET** kroz kompletan stack: `auth` middleware, `can:access-platform` Gate, globalni `RejectInactiveAccount`, Livewire-ov `__invoke()` "full-page component" dispatch, `SupportPageComponents` omotavanje u `#[Layout('dev.preview-shell')]` — tačno onaj korak koji je prije ove ispravke bacao `MissingLayoutException`.
- Asertacije (`assertOk()` + `assertSeeInOrder([...], false)`) potvrđuju **kompletan render uključujući layout**: `<!DOCTYPE html>` i `<title>...</title>` (iz layouta), `wire:snapshot` (Livewire hidratacija), "Design System Preview" i "Otvori modal (demo)" (iz komponente/sadržaja), `</html>` (zatvarajući layout) — svi redom u ispravnom poretku, što dokazuje da je sadržaj stvarno ubačen *unutar* layouta, ne odvojeno.
- Test DB izolacija nije dirnuta — i dalje SQLite `:memory:`, isti `tests/TestCase.php`, nema MySQL-a, nema novih migracija.
- Ostali testovi u istom fajlu (ruta odsutna izvan local, Owner/Employee/gost blokirani, demo potvrda bez upisa u bazu) ostaju nepromijenjeni i i dalje prolaze — vidi §11.5.

### 12.6. Rezultati verifikacije (§12, nakon ispravke)

| Provjera | Rezultat |
|---|---|
| `php vendor/bin/pest --colors=never --compact --display-skipped` | **169 passed, 0 failed, 6 skipped, 747 assertions** (168/745 iz §11 + 1 novi regresijski test/2 assertions). Identičnih 6 skipova. |
| `npm run build` | Uspješan, nepromijenjeno u odnosu na §11.7 (ista veličina izlaznih fajlova). |
| `git diff --check` | Čisto (exit 0). |
| `git status` | Nema izmjena u `package.json`/`package-lock.json`/`composer.json`/`composer.lock`; `config/livewire.php` i dalje ne postoji (nije objavljen/izmijenjen) — potvrđuje da ispravka nije dirnula globalnu Livewire konfiguraciju. |

## 10. Preporuke za Phase 01.8.7 (Sidebar, header, responsive layout)

- Prije početka, lično vizuelno pregledati `ui-preview.html` (§5/§8) i potvrditi da boje/tipografija/razmaci izgledaju kako je zamišljeno — ovo je prvi put da se odobreni identitet stvarno vidi, ne samo čita u tabeli.
- Koristiti `ui.layout.content-container` + `w-sidebar`/`h-header` tokene direktno za novi layout, umjesto da se raspored ponovo izmišlja.
- `ui.nav.nav-item`/`section-label`/`avatar` su spremni za sidebar — trebaju samo stvarne rute/aktivno-stanje logiku iz postojećeg `RequireTenant`/`AccessRole` konteksta (ne novu autorizaciju).
- Odlučiti sudbinu `font-sans`/Figtree na postojećim auth ekranima prije ili tokom te faze (stavka 5 iz §9) — ne ostavljati nedorečeno kroz više faza.
- Razmotriti migraciju jedne niskorizične stranice prvo (npr. `/products` tabela na `ui.data.table`) kao pilot prije punog redizajna, radi ranog otkrivanja problema sa gustoćom podataka/paginacijom na novim tokenima.
