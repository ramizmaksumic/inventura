# Inventura App — Design System

| Podatak | Vrijednost |
|---|---|
| Verzija dokumenta | 1.7.0 |
| Datum | 26.12.2026. |
| Faza | Phase 01.8.8.5 — Profile & Authentication Redesign (nadovezuje se na 01.8.4–01.8.6, Foundation Finalization, 01.8.7, 01.8.8.1–01.8.8.4) |
| Figma referenca (vizuelna, ne implementacijska) | https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298 |

Ovaj dokument definiše odobreni vizuelni identitet aplikacije ("Clean SaaS") i kako je on implementiran kao Tailwind design tokens i reusable Blade komponente. **Figma ostaje vizuelna referenca — dodatne UI komponente se razvijaju direktno u Laravelu, ne u zasebnom Figma UI kitu** (vidi `DECISION_LOG.md` D-017).

**Oznaka u ovom dokumentu:**

| Oznaka | Značenje |
|---|---|
| **Usvojeno** | Vrijednost koju je vlasnik projekta eksplicitno odobrio u zadatku Phase 01.8.4–01.8.6. |
| **Predloženo** | Vrijednost koju je zadatak sam označio kao prijedlog (funkcionalne boje), ili vrijednost koju ovaj dokument predlaže kao implementacijski detalj, a koja nije bila eksplicitno dio odobrenog identiteta (npr. imena Tailwind tokena, set ikona, fallback font). |

**Phase 01.8.7 (26.12.2026.) implementira sidebar i header** — vidi §9 ispod. **Phase 01.8.8.1 (isti dan) redizajnira Dashboard i rafinira application shell** — vidi §9.3/§9.4/§9.6 (shell ispravke) i §10/§11 (Dashboard, `x-ui.button` `href`). Detaljni redizajn Artikala/Nove inventure/Historije/Profila je podijeljen na Phase 01.8.8.2–01.8.8.5 (vidi `PROJECT_ROADMAP.md`, `DECISION_LOG.md` D-026).

---

## 1. Colors

### 1.1. Usvojeno (odobreni vizuelni identitet)

| Naziv | Hex | Tailwind token | Upotreba |
|---|---|---|---|
| Primary | `#2563EB` | `primary` (DEFAULT) | Primarna akcija (dugmad, aktivni linkovi, fokus prsten). |
| Primary hover | `#1D4ED8` | `primary-hover` | Hover/active stanje primarne akcije. |
| Active background | `#EFF6FF` | `primary-subtle` | Pozadina aktivne/odabrane stavke (npr. aktivna stavka navigacije, primary badge). |
| Application background | `#F8FAFC` | `canvas` | Pozadina cijele stranice/aplikacije. |
| Surface | `#FFFFFF` | `surface` | Pozadina kartica, modala, inputa — "podignutih" površina. |
| Border | `#E2E8F0` | `line` | Svi suptilni borderi (kartice, tabele, inputi, razdjelnici). |
| Primary text | `#0F172A` | `ink` | Glavni tekst, naslovi. |
| Secondary text | `#64748B` | `muted` | Sporedni tekst, labele, caption. |

### 1.2. Usvojeno (funkcionalne boje — formalno potvrđeno u Phase 01.8 Foundation Finalization)

| Naziv | Hex (tekst) | Hex (pozadina) | Tailwind token | Upotreba |
|---|---|---|---|---|
| Success | `#15803D` | `#F0FDF4` | `success` / `success-subtle` | Potvrda, uspješna radnja. |
| Error | `#DC2626` | `#FEF2F2` | `danger` / `danger-subtle` | Greška, destruktivna radnja. Implementacijski token se zove `danger`, ne `error`, radi dosljednosti s postojećim `<x-danger-button>` iz Jetstream scaffolda — vrijednost boje je identična odobrenom "Error". |
| Warning | `#92400E` | `#FFFBEB` | `warning` / `warning-subtle` | Upozorenje, nije blokirajuće. |

Implementirano u `tailwind.config.js` (§1.1 vrijednosti i njihove "subtle" pozadinske varijante). Vlasnik projekta je ove vrijednosti formalno potvrdio u zadatku "Phase 01.8 Foundation Finalization" — vidi `DECISION_LOG.md` D-019. Prethodno su bile implementirane kao "Predloženo" (D-017 tačka 2); ovaj status je sada zamijenjen.

### 1.3. Pravila korištenja

- Nijedna boja se ne piše kao proizvoljna (`bg-[#2563EB]`) u Blade predlošcima — uvijek kroz semantički token (`bg-primary`, `text-danger`, itd.).
- Funkcionalne boje (success/danger/warning) se **uvijek** koriste kao tamni tekst na svijetloj "subtle" pozadini (npr. `text-success` na `bg-success-subtle`), nikad bijeli tekst na punoj funkcionalnoj boji za duži tekst — ovo je namjerno radi kontrasta (vidi §6).
- `canvas` je pozadina stranice, `surface` je pozadina elemenata iznad nje (kartica, modal, input) — nikad obrnuto, inače se gubi vizuelna hijerarhija "površina iznad podloge".

---

## 2. Typography

### 2.1. Usvojeno

| Svojstvo | Vrijednost |
|---|---|
| Font family | Inter |
| Regular | 400 |
| Medium | 500 |
| Semibold | 600 |
| Bold | 700 |

| Nivo | Veličina | Tailwind token |
|---|---|---|
| Page title | 30px | `text-page-title` (30px/38px, weight 700) |
| Section title | 18px | `text-section-title` (18px/28px, weight 600) |
| Body | 14px | `text-body` (14px/20px, weight 400) |
| Labels | 14px | `text-label` (14px/20px, weight 500) |
| Caption | 12px | `text-caption` (12px/16px, weight 400) |

### 2.2. Inter — self-hosted (Usvojeno, Phase 01.8 Foundation Finalization)

**Inter je sada self-hosted lokalno.** `public/fonts/inter/InterVariable.woff2` — zvanični varijabilni font (verzija 4.1, preuzet direktno sa `https://github.com/rsms/inter/releases/tag/v4.1`, zvanični izvor projekta Inter). Licenca (SIL Open Font License 1.1) sačuvana u `public/fonts/inter/LICENSE.txt`, podaci o verziji/izvoru u `public/fonts/inter/VERSION.txt`.

`resources/css/app.css` sadrži aktivan (ne više zakomentarisan) `@font-face` blok:

```css
@font-face {
    font-family: "Inter";
    font-style: normal;
    font-weight: 400 700;
    font-display: swap;
    src: url("/fonts/inter/InterVariable.woff2") format("woff2-variations");
}
```

- **Weight raspon:** `400 700` — poklapa se tačno sa odobrenom tipografskom skalom (§2.1: Regular 400, Medium 500, Semibold 600, Bold 700). Varijabilni font fizički podržava puni opseg 100-900, ali se raspon u `@font-face` namjerno ograničava na ono što skala stvarno koristi.
- **`font-display: swap`** — aktivno, spriječava nevidljiv tekst (FOIT) dok se font učitava; tekst se odmah prikazuje fallback-om pa zamjenjuje Inter-om kad stigne.
- **Fallback lanac** (`font-ui` u `tailwind.config.js`) ostaje nepromijenjen: `Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif` — ako font iz bilo kojeg razloga ne učita, i dalje se koristi platformski UI font.
- `tailwind.config.js` nije mijenjan za ovo (`font-ui` je već navodio "Inter" prvo od 01.8.4).

**Migracija postojećih ekrana** (`layouts/app`/`layouts/guest`/`welcome`, trenutno na `font-sans`/Figtree) **nije dio ove izmjene** — Inter je odobren kao jedinstvena tipografija cijele aplikacije, ali ta migracija se izvodi postepeno tokom Phase 01.8.7 i 01.8.8 (vidi `DECISION_LOG.md` D-019), ne odjednom ovdje. `font-ui` ostaje odvojen token od `font-sans` do tada (razlog u §2.3 ispod, i dalje važi dok se migracija ne izvede).

### 2.3. Zašto `font-ui`, ne `font-sans`

Postojeći `fontFamily.sans` (Figtree) je aktivno korišten na `layouts/app.blade.php`, `layouts/guest.blade.php` i `welcome.blade.php` (6 pojavljivanja `font-sans` u postojećim predlošcima — provjereno `grep` pretragom prije izmjene). Da je `sans` token repointovan na Inter, promijenio bi se font na **postojećim, još nedirnutim ekranima** (login/reset stranica, Jetstream profil) kao nuspojava definisanja tokena — suprotno eksplicitnom ograničenju zadatka: *"Ne implementiraj još kompletan sidebar, header ili redizajn postojećih stranica."* Zato je uveden potpuno nov, odvojen token `font-ui` koji **isključivo** nove `components/ui/*` komponente koriste. Migracija postojećih ekrana na `font-ui` (ili repointovanje `sans`) je odluka za Phase 01.8.7/01.8.8, ne za ovu fazu.

---

## 3. Layout

### 3.1. Usvojeno

| Svojstvo | Vrijednost |
|---|---|
| Desktop sidebar | 248px |
| Header | 72px |
| Desktop content padding | 32px |
| Section gap | 24px |
| Card gap | 16px |
| Card radius | 12px |
| Button radius | 8px |
| Standard button height | 44px |
| Spacing scale | 4, 8, 12, 16, 20, 24, 32px |

### 3.2. Mapiranje na postojeći Tailwind (v3.4) — bez duplikata

Tailwind-ove podrazumijevane vrijednosti (spacing, border-radius, height) **već tačno odgovaraju** većini odobrenih vrijednosti. Da se izbjegne "ponavljanje... proizvoljnih vrijednosti" (zadatak §2), tamo gdje postoji tačan default **koristi se taj default**, ne nov token:

| Odobrena vrijednost | Postojeći Tailwind default | Nov token dodan? |
|---|---|---|
| Spacing 4px | `1` (`p-1`, `gap-1`, ...) | Ne — default. |
| Spacing 8px | `2` | Ne — default. |
| Spacing 12px | `3` | Ne — default. |
| Spacing 16px (card gap) | `4` | Ne — default. |
| Spacing 20px | `5` | Ne — default. |
| Spacing 24px (section gap) | `6` | Ne — default. |
| Spacing 32px (content padding) | `8` | Ne — default. |
| Card radius 12px | `rounded-xl` | **Dodan semantički alias** `rounded-card` (ista vrijednost, 12px) — čitljivije u markup-u. |
| Button radius 8px | `rounded-lg` | **Dodan semantički alias** `rounded-button` (ista vrijednost, 8px). |
| Standard button height 44px | `h-11` | Ne — default (`h-11` = 2.75rem = 44px tačno). |
| Sidebar 248px | *(nema default)* | **Dodan** `w-sidebar` = 248px. |
| Header 72px | *(nema default)* | **Dodan** `h-header` = 72px. |

Samo `w-sidebar` i `h-header` su stvarno novi brojevi u Tailwind konfiguraciji — sve ostalo je ili direktno korišten postojeći default, ili čisto čitljivosni alias iste vrijednosti.

### 3.3. Sjene (Predloženo — implementacijski detalj "minimalnih sjena")

| Token | Vrijednost | Upotreba |
|---|---|---|
| `shadow-card` | `0 1px 2px rgb(15 23 42 / .04), 0 1px 3px rgb(15 23 42 / .06)` | Kartice, inputi u fokusu (suptilno). |
| `shadow-dropdown` | `0 4px 6px -1px rgb(15 23 42 / .08), 0 2px 4px -2px rgb(15 23 42 / .06)` | Dropdown/modal nivo podizanja. |

---

## 4. Design principles (Usvojeno)

Clean SaaS · Light interface · Blue primary actions · Neutral surfaces · Minimal shadows · Consistent typography · Clear visual hierarchy · Responsive and mobile-first · Accessible focus states · WCAG AA contrast where applicable · Consistent interactive states · Lucide iconography · No unnecessary decorative elements.

Konkretna provedba ovih principa u komponentama je dokumentovana po komponenti ispod (§5) i detaljno u `docs/phases/PHASE_01_8_FOUNDATION_REPORT.md` §6 (pristupačnost).

---

## 5. Reusable Blade Components

Sve komponente su pod `resources/views/components/ui/`, grupisane po kategoriji iz zadatka. Svaka koristi `@props` + `$attributes->merge()`/attribute forwarding (Blade attribute merging), tako da su sve dodatne HTML/Livewire/Alpine atribute (`wire:model`, `wire:click`, `wire:loading`, `x-on:click`, `class`, `id`, ...) koje pozivalac doda **uvijek proslijeđene na stvarni DOM element** — nijedna komponenta ih ne guta ni ne preusmjerava.

### 5.1. Struktura fajlova

```
resources/views/components/ui/
├── icon.blade.php                      <x-ui.icon name="..." />
├── button.blade.php                    <x-ui.button variant="primary|secondary|danger|ghost" :loading="bool">
├── forms/
│   ├── input.blade.php                 <x-ui.forms.input name="..." :invalid="bool" wire:model="..." />
│   ├── select.blade.php                <x-ui.forms.select placeholder="...">...options...</x-ui.forms.select>
│   ├── textarea.blade.php              <x-ui.forms.textarea rows="4" />
│   ├── label.blade.php                 <x-ui.forms.label value="..." :required="bool" for="..." />
│   ├── checkbox.blade.php              <x-ui.forms.checkbox wire:model="..." />
│   ├── error.blade.php                 <x-ui.forms.error for="fieldName" />
│   └── help-text.blade.php             <x-ui.forms.help-text for="fieldName">...</x-ui.forms.help-text>
├── data/
│   ├── card.blade.php                  <x-ui.data.card :padded="bool">
│   ├── stat-card.blade.php             <x-ui.data.stat-card label="..." value="..." icon="..." hint="..." />
│   ├── table.blade.php                 <x-ui.data.table><thead>...<tbody>...
│   ├── table-header.blade.php          <th> primitiv — koristi se unutar <thead><tr>
│   ├── table-row.blade.php             <x-ui.data.table-row>
│   ├── table-cell.blade.php            <x-ui.data.table-cell>
│   └── badge.blade.php                 <x-ui.data.badge variant="neutral|primary|success|danger|warning">
├── feedback/
│   ├── alert.blade.php                 <x-ui.feedback.alert variant="success|danger|warning|info" :dismissible="bool" title="...">
│   ├── empty-state.blade.php           <x-ui.feedback.empty-state icon="inbox" title="..." description="...">
│   └── loading-state.blade.php         <x-ui.feedback.loading-state label="..." />
├── overlays/
│   ├── modal.blade.php                 <x-ui.overlays.modal wire:model="...">  (wraps <x-modal>)
│   └── confirmation-dialog.blade.php   <x-ui.overlays.confirmation-dialog wire:model="..." variant="danger|warning|info" title="...">
├── nav/
│   ├── nav-item.blade.php              <x-ui.nav.nav-item icon="..." :active="bool"> — priprema za 01.8.7, nije ožičeno
│   ├── section-label.blade.php         <x-ui.nav.section-label>
│   ├── breadcrumb.blade.php            <x-ui.nav.breadcrumb :items="[['label'=>..,'href'=>..], ...]" />
│   └── avatar.blade.php                <x-ui.nav.avatar name="..." :src="..." size="sm|md|lg" />
└── layout/
    ├── page-header.blade.php           <x-ui.layout.page-header title="..." description="..."> <x-slot name="actions">
    ├── section-header.blade.php        <x-ui.layout.section-header title="...">
    └── content-container.blade.php     <x-ui.layout.content-container width="default|narrow|full">
```

28 fajlova. Organizacija po kategorijama iz zadatka je zadržana kao direktorijumska struktura (čista, bez zasebnog fajla po svakoj varijanti dugmeta — vidi §5.2).

### 5.2. Zašto Button nije razbijen na 6 fajlova

Zadatak eksplicitno kaže: *"Ovo je predložena organizacija, ne zahtjev za nepotrebno kreiranje zasebnog fajla za svaku varijantu."* Primary/Secondary/Danger/Ghost su `variant` prop jedne komponente; Disabled je native `disabled` HTML atribut (već radi kroz `$attributes` i Tailwind `disabled:` varijante, bez ikakvog posebnog prop-a); Loading je `:loading="true"` prop koji prikazuje spinner i forsira `disabled`. Isti princip primijenjen na `ui.data.badge` (jedan fajl, `variant` prop) i `ui.feedback.alert` (jedan fajl, `variant` prop).

### 5.3. Ponovno korištenje postojećih komponenti (ne duplikat)

| Nova komponenta | Ponovo koristi | Zašto, ne duplicirati |
|---|---|---|
| `ui.overlays.modal` | `<x-modal>` (postojeći Jetstream-scaffoldovan) | `<x-modal>` već ima potpunu, testiranu Alpine logiku: `x-trap.inert.noscroll`, Escape, backdrop klik, `@entangle($attributes->wire('model'))`. Nov wrapper samo mijenja unutrašnji stil (`rounded-[inherit]` da nasledi radius bez šava), ne ponavlja Alpine kod. |
| `ui.overlays.confirmation-dialog` | `<x-modal>` (isto) | Ista logika kao gore; struktura ikona+naslov+footer je nova (analogna postojećem `<x-confirmation-modal>`, ali na novim tokenima), Alpine toggle je identično naslijeđen. |
| `ui.forms.error` | Isti `@error()` Blade direktiv kao postojeći `<x-input-error>` | Validacijski mehanizam (Laravel `$errors` bag) je identičan — samo je vizuelni sloj nov (ikona + boja), nije izmišljen nov sistem grešaka. |

Ostale komponente (button, input, select, checkbox, itd.) su **nove**, ne restilizacije postojećih `resources/views/components/*.blade.php` fajlova — ti originalni fajlovi ostaju netaknuti jer ih i dalje koriste neizmijenjeni Jetstream ekrani (profil, 2FA, sesije) koji nisu u opsegu Phase 01.8.4–6. Dupliranje bi nastalo da sam *prepisao* te fajlove bez redizajna njihovih potrošača; umjesto toga nova `ui/` hijerarhija živi paralelno dok se 01.8.7/08 ne odluči koji ekrani prelaze na nju.

### 5.4. Kompatibilnost sa Livewire 3 / Alpine.js / Laravel validacijom

- **`wire:model`, `wire:click`, `wire:loading`, `wire:target`** — nikad posebno obrađeni, samo prosljeđeni kroz `$attributes` do stvarnog HTML elementa; Livewire ih čita direktno iz DOM-a, nezavisno od toga koji je Blade partial taj DOM proizveo.
- **Laravel validacija** — `ui.forms.input/select/textarea` koriste `$errors->has($name)` (isti `ViewErrorBag` koji Livewire dijeli sa standardnim zahtjevima); `ui.forms.error` koristi `@error()` direktivu, identično postojećem `<x-input-error>`.
- **Alpine.js** — `ui.feedback.alert` (dismissible) koristi lokalni `x-data="{ show: true }"`; overlay komponente nasleđuju Alpine iz `<x-modal>`. Nijedan nov JS framework nije uveden.
- **Postojeća Jetstream funkcionalnost** — ništa od ovoga nije dirnuto (profil, 2FA, sesije, postojeći `<x-modal>`/`<x-button>`/itd. fajlovi su nepromijenjeni).

---

## 6. Ikonografija

**Lucide** (ISC licenca, https://lucide.dev) je vizuelni standard, ali **nijedan paket nije instaliran** (zadatak §4: "Ne instaliraj paket samostalno"). 38 ikona trenutno registrovano u `x-ui.icon`:

- **19 iz 01.8.4–01.8.6:** check, x, x-circle, chevron-{down,up,left,right}, alert-circle, alert-triangle, info, loader-2, inbox, search, user, plus, trash-2, pencil, eye, eye-off, menu.
- **12 dodano u Phase 01.8 Foundation Finalization:** layout-dashboard, package, clipboard-list, history, users, settings, log-out, warehouse, calendar, wallet, panel-left-close, panel-left-open.
- **1 dodana u Phase 01.8.8.3:** minus (simetričan par postojećem `plus`, za inventory quantity stepper — vidi `DECISION_LOG.md` D-032).
- **6 dodano u Phase 01.8.8.5:** lock, shield, shield-check, smartphone, monitor, key-round (za lozinku/2FA/aktivne sesije ekrane — vidi `DECISION_LOG.md` D-035).

Path podaci za svih 38 preuzeti **doslovno** sa zvaničnog `lucide-static` paketa (verzije 1.96.0 odnosno, za Phase 01.8.8.5, 0.469.0 — javni CDN `cdn.jsdelivr.net/npm/lucide-static`, samo za referencu/čitanje — ne instaliran kao dependency) i ručno ugrađeni kao statički inline SVG, istim postupkom za sva četiri kruga dodavanja. Nepoznato ime ikone renderuje prazan `<svg>` (fail-soft), ne baca grešku.

Zadržan je postojeći inline SVG pristup (nije uveden `blade-ui-kit/blade-icons` ni bilo koji drugi paket) — ova odluka iz D-018 ostaje na snazi; vidi `DECISION_LOG.md` D-020/D-032/D-035 za dodavanje ovih ikona.

---

## 7. Component Preview

**Phase 01.8 Foundation Finalization:** `resources/views/dev/ui-preview.blade.php` je sada ožičen kao stvarna, interaktivna stranica na `/_dev/ui-preview`, posluživana preko `App\Livewire\Dev\UiPreview` (ne više kao statički fajl renderovan preko `tinker`). Ruta se registruje isključivo kad je `app()->environment('local')` tačno (`routes/web.php`), zahtijeva `auth` i isti `access-platform` Gate koji koristi `/admin` (Super Admin, bez novog autorizacijskog mehanizma), te prolazi kroz iste globalne provjere statusa računa/sesije/obavezne promjene lozinke kao svaka druga ruta (`RejectInactiveAccount` na `web` middleware grupi). Sam Livewire komponenta ponovo provjerava isti Gate (i environment) u `mount()`/akcijama, jer Livewire pozivi akcija idu na zaseban endpoint koji ne nasleđuje middleware stranice — isto obrazloženje kao AGENTS.md §5 za poslovne komponente.

Modal i confirmation dialog na ovoj stranici su sada **stvarno interaktivni** (pravi `wire:model` toggle preko Livewire-a, ne statički mockup), kao i demo "loading" dugme (`wire:loading` tokom namjerno usporene demo akcije). Nijedna od ovih akcija ne čita niti upisuje bilo šta u bazu — vidi komentare u `app/Livewire/Dev/UiPreview.php` i `resources/views/dev/ui-preview.blade.php`.

Automatizovani testovi (`tests/Feature/Dev/UiPreviewTest.php`) potvrđuju: ruta ne postoji izvan local okruženja (i sam testni paket se izvršava u `testing` environment-u, nikad `local` — vidi `DECISION_LOG.md` D-015, pa je ovo direktan dokaz, ne simulacija); Super Admin može montirati i koristiti komponentu; Owner, Employee i gost ne mogu (403), čak i kad se environment provjera unutar same komponente privremeno postavi na `local` radi testiranja te grane koda; i (nakon D-022 ispravke) kompletan pravi HTTP GET kroz pravu rutu vraća 200 i renderuje stranicu uključujući layout.

**Layout (D-022):** Livewire 3 tretira komponentu korištenu direktno kao Route cilj kao "full-page component" i uvijek je omotava u zaseban layout — `App\Livewire\Dev\UiPreview` koristi `#[Layout('dev.preview-shell')]`, koji pokazuje na `resources/views/dev/preview-shell.blade.php` (stvarni `<html>`/`<head>`/`@vite`/`@livewireStyles`/`@livewireScripts` omot). `resources/views/dev/ui-preview.blade.php` je zato samo unutrašnji sadržaj, ubačen u `{{ $slot }}` layouta — nije vlastiti kompletan dokument. Ovo je riješeno lokalno na nivou komponente, bez objavljivanja/izmjene globalnog `config('livewire.layout')` (koji projekat i dalje nema).

---

## 8. Sigurnosna napomena (ponovljena namjerno, ne samo u izvještaju)

Nijedna komponenta u ovom dokumentu ne odlučuje **koji podatak** se prikazuje — to ostaje isključivo na pozivaocu (Livewire komponenta + Policy + `ResolveTenant`), kako je uspostavljeno u Phase 01. `x-ui.data.stat-card`, `x-ui.data.table-cell` i slične "glupe" prikazne komponente primaju već-autorizovanu vrijednost kao prop/slot; nikad same ne čitaju `purchase_price` niti bilo šta iz baze. Vidi upozorenje direktno u `stat-card.blade.php` komentaru.

---

## 9. Application Layout, Sidebar & Header (Usvojeno, Phase 01.8.7)

Pun opis arhitekture, strukture fajlova, navigacije po ulozi i rezultata testova je u `docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md`. Ovdje je sažetak implementacijskih odluka relevantnih za design system kao takav.

### 9.1. Jedan shared shell, ne tri odvojena layouta

`resources/views/layouts/admin.blade.php` je jedini fajl koji sadrži sidebar + header markup. Koriste ga **oba** postojeća mehanizma u projektu:
- Livewire `->layout('layouts.admin')` — 5 postojećih Owner/Employee stranica (Dashboard, Products Index, Inventory Create/Date/Show), **netaknuto**, nijedan od tih fajlova nije mijenjan.
- Blade `<x-app-layout>` (`app/View/Components/AppLayout.php`) — `/user/profile` (svaka uloga) i `/admin` (Super Admin, prethodno `<x-guest-layout>`).

Naziv fajla ostaje "admin.blade.php" iako više nije admin-specifičan — vidi `DECISION_LOG.md` D-023 za obrazloženje (izbjegava se preimenovanje koje bi zahtijevalo diranje svih 5 Livewire fajlova bez stvarne funkcionalne koristi).

Sidebar i header su dalje razdvojeni u `resources/views/layouts/partials/sidebar.blade.php` i `.../header.blade.php` (shared Blade varijable iz `admin.blade.php`-ovog `@php` bloka — `$__navItems`, `$__teamName`, `$__roleLabel`, `$__meta`, itd. — nasleđene kroz `@include`, bez eksplicitnog prosljeđivanja parametara).

### 9.2. Nov Tailwind token: `spacing.sidebar`

`tailwind.config.js` dobija `theme.extend.spacing.sidebar = "248px"` (ista vrijednost kao postojeći `width.sidebar`, ne nov broj) — potreban jer fiksni sidebar zahtijeva da glavni sadržaj ima `lg:pl-sidebar` (padding-left) da ga ne prekriva, a Tailwind-ove padding/margin/inset utilities čitaju iz `spacing`, ne iz `width`. Dokumentovano inline u `tailwind.config.js`.

### 9.3. Ponovno korištena komponenta: `<x-dropdown>`

Header account dropdown (avatar + ime + "Moj profil"/"Odjava") koristi postojeći Jetstream `<x-dropdown>` (Alpine `x-data="{ open: false }"`, `@click.away`, `@close.stop`) — isti princip "ponovo koristi, ne dupliciraj Alpine logiku" kao `ui.overlays.modal`/`confirmation-dialog` (§5.3). Samo je unutrašnji trigger/content markup nov, restilizovan na nove tokene. **Phase 01.8.8.1:** dodan `chevron-down` ikona odmah pored imena, kao eksplicitan vizuelni indikator da je riječ o dropdown trigeru (prije ove izmjene nije postojao nikakav znak da je avatar+ime klikabilan).

### 9.4. Mobile drawer koristi isti Alpine mehanizam kao postojeći `<x-modal>`

Sidebar na mobilnim ekranima (`<aside>` u `layouts/partials/sidebar.blade.php`) koristi `x-trap.inert.noscroll="sidebarOpen"` + `x-on:keydown.escape.window="sidebarOpen = false"` — identičan Alpine "focus" plugin mehanizam koji `resources/views/components/modal.blade.php` već koristi za Escape/focus-trap/scroll-lock. Nije uveden nijedan nov JS. `sidebarOpen` je Alpine state definisan na `<body x-data="{ sidebarOpen: false }">` u `admin.blade.php`, dijeljen sa overlay/header/sidebar bez Livewire učešća (čisto klijentska UI interakcija, bez network round-trip-a).

**Phase 01.8.8.1 pristupačnost ispravka:** `x-trap` sam po sebi nikad nije činio *sam* `<aside>` netababilnim kad je zatvoren — samo je trapovao fokus unutra dok je otvoren. Dodano: `:inert="!isDesktop && !sidebarOpen"` na `<aside>`, i `isDesktop`/`init()` (media-query `change` listener na `(min-width: 1024px)`) na `<body x-data>` u `admin.blade.php`. Rezultat: zatvoreni mobile drawer je stvarno van tab-redoslijeda; desktop sidebar (`isDesktop` tačno) nikad nije `inert`, bez obzira na `sidebarOpen`; prelazak preko 1024px granice forsira `sidebarOpen = false`, što automatski resetuje overlay/trap/scroll-lock (sve već vezano za `sidebarOpen`). Povratak fokusa na trigger dugme nakon zatvaranja i dalje dolazi besplatno iz `x-trap`-a (isti mehanizam `<x-modal>` koristi), bez dodatnog koda. Vidi `DECISION_LOG.md` D-029.

### 9.5. Onemogućene buduće navigacijske stavke

"Zaposlenici" i "Postavke" (Owner nav) nemaju postojeću rutu (vidi `DECISION_LOG.md` D-024) — prikazane su kao `<span aria-disabled="true">` sa `ui.data.badge` "Uskoro", ne kao `<a href="#">` ili link ka nepostojećoj ruti.

### 9.6. Header više ne duplira naslov stranice (Phase 01.8.8.1)

`layouts/partials/header.blade.php` je izgubio svoj zaseban `<h1>{{ $__meta['title'] }}</h1>` koji je prije stajao odmah ispod breadcrumb-a — na jednoslojnim stranicama (npr. "Pregled") breadcrumb-ov jedini element i taj `<h1>` su doslovno ponavljali istu riječ. Header sada prikazuje isključivo breadcrumb; stvaran, istaknut naslov stranice živi u sadržaju svake stranice (npr. Dashboard-ov `<x-ui.layout.page-header title="Pregled poslovanja">`, §10 ispod). `$__meta['title']` se i dalje koristi za `<title>` tag u `<head>`, nepromijenjeno. Vidi `DECISION_LOG.md` D-029.

---

## 10. Dashboard (Usvojeno, Phase 01.8.8.1)

Pun opis implementacije, analize nepouzdanih pokazatelja i rezultata testova je u `docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md`. Sažetak relevantan za design system:

- **Raspored:** `<x-ui.layout.page-header>` (naslov "Pregled poslovanja" + opis + primary akcija), responsive grid `<x-ui.data.stat-card>` kartica, `<x-ui.data.card>` sa `<x-ui.layout.section-header>` + `<x-ui.data.table>` za "Posljednje inventure", `<x-ui.feedback.empty-state>` kad nema inventura. Nijedna nova proizvoljna `max-width` vrijednost — sadržaj koristi puni prostor koji mu application shell already daje (`p-4 sm:p-6 lg:p-8` iz `admin.blade.php`).
- **Uklonjeno:** pastelne (`bg-blue-100`/`bg-green-100`/itd.) kartice, `font-oswald`, zeleno (`bg-green-600`) primary dugme, `shadow`/`hover:shadow-xl`, stari `<table class="w-full">` bez `ui.data.*` komponenti, `max-w-6xl` wrapper. Zamijenjeno isključivo postojećim `ui/*` primitivima i tokenima — ništa novo definisano u `tailwind.config.js` za ovu podfazu.
- **Finansijski pokazatelji:** vidi `DECISION_LOG.md` D-027 za potpunu analizu — "Prodano danas"/"Manjak"/"Vrijednost artikala" uklonjeni (nepouzdani, difference-based), "Vrijednost zaliha" zadržana i F-10 bug ispravljen (Owner-only, nikad populisana za Employee).
- **Stara per-artikal tabela:** uklonjena, funkcija pokrivena sa `inventory.show` — vidi `DECISION_LOG.md` D-028.

---

## 11. `x-ui.button` — opcioni `href` (Usvojeno, Phase 01.8.8.1)

`href` prop (vidi `DECISION_LOG.md` D-030): kad je prisutan, komponenta renderuje `<a href="...">` identičnih klasa/varijanti umjesto `<button>`, za link-stilizovane navigacijske akcije (npr. page-header primary akcija ka postojećoj ruti). `loading` nema efekta na `href` varijantu. Nijedan postojeći poziv (provjereno prije izmjene) ne koristi `href`, pa se ništa ne mijenja za postojeće pozive.

---

## 12. Products (Usvojeno, Phase 01.8.8.2)

Pun opis u `docs/phases/PHASE_01_8_8_2_PRODUCTS_REPORT.md`. Sažetak relevantan za design system:

- **Raspored:** identičan obrazac kao Dashboard (§10) — `<x-ui.layout.page-header>` ("Artikli" + opis + "Dodaj artikal" akcija vidljiva samo Owneru, `href="#dodaj-artikal"` anchor skok, vidi `DECISION_LOG.md` D-031), `<x-ui.data.card>` za formu, `<x-ui.data.card :padded="false">` + `<x-ui.data.table>` za katalog, `<x-ui.feedback.empty-state>`.
- **Forma:** `ui.forms.label/input/select/error/help-text`, grupisana u 4 vizuelne cjeline (Osnovni podaci, Jedinica mjere, Pakovanje i doziranje, Cijene) — grupe prate stvarna postojeća polja modela, bez izmišljenih. Nijedan overlay/modal uveden — forma nikad nije koristila modal prije ove faze, ostaje inline.
- **Tabela:** `unit_type` prikazan kao `ui.data.badge` (bosanski naziv, čisto prikazna transliteracija postojeće vrijednosti). Numeričke kolone (doze, nabavna, prodajna) desno poravnate. Bez izmišljenog statusa — `Product` model nema takvo polje.
- **`app/Livewire/Products/Index.php` nije mijenjan** — isključivo vizuelni sloj (`resources/views/livewire/products/index.blade.php`), identično obrazcu D-023 (shared shell) i §10 (Dashboard).

---

## 13. Inventory Create (Usvojeno, Phase 01.8.8.3)

Pun opis u `docs/phases/PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md`. Sažetak relevantan za design system:

- **Jedan DOM, responsive CSS, ne dupliciran markup za desktop/mobile** — svaki artikal je jedan flex red (naziv + `ui.data.badge` jedinice mjere, pa stepper), ne `<table>` (koji bi na mobilnom zahtijevao horizontalni scroll) niti odvojene desktop/mobile komponente (što bi dupliciralo `@entangle` i rizikovalo probleme sa stanjem forme/fokusom — izričito upozorenje iz zadatka). Kategorije ostaju collapsible sekcije (isti Alpine `x-data="{ open: true }"` mehanizam kao prije, samo restilizovan — chevron rotacija umjesto "▲"/"▼" teksta).
- **Stepper (+/-)**: restilizovan na `rounded-button`/`border-line`/`focus:ring-primary` tokene, `size-11` (44px) dodirna površina za oba dugmeta, nova `minus` Lucide ikona (D-032) uparena sa postojećom `plus`. Numerička polja dobijaju `inputmode="numeric"` (komad) / `inputmode="decimal"` (litar) — ispravan mobilni tastatura hint, bez izmjene stvarnog tipa/semantike vrijednosti.
- **Validacija sada vidljiva:** `<x-ui.forms.error :for="'quantities.'.$product->id">` (i `volumes.*`) ispod svakog polja — prethodno bacane, nikad prikazane poruke iz `SaveInventory` (vidi `DECISION_LOG.md` D-032). Nijedno pravilo nije mijenjano, samo renderovanje postojeće poruke.
- **Save dugme:** `ui.button` + `wire:loading.attr="disabled" wire:target="save"` (sprečava višestruke klikove tokom zahtjeva — UI mehanizam, ne zamjena za sersku idempotency zaštitu iz Phase 05) + `wire:loading`/`wire:loading.remove` tekst/spinner swap.
- **Bez izmišljenih podataka:** nema "prethodno stanje", statusa, smjene, vremena zaključavanja niti draft indikatora — `Create.php` ništa od toga trenutno ne izlaže.
- **`app/Livewire/Inventory/Create.php` i `app/Actions/Inventory/SaveInventory.php` nisu mijenjani** — isključivo vizuelni sloj (`resources/views/livewire/inventory/create.blade.php`).

---

## 14. Inventory History & Details (Usvojeno, Phase 01.8.8.4)

Pun opis u `docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md`. Sažetak relevantan za design system:

- **Historija (`/inventories/date`):** identičan obrazac kao Dashboard-ova "Posljednje inventure" lista (eksplicitno traženo zadatkom) — `ui.data.card :padded="false">` + `ui.data.table` (ID/Datum/Evidentirao/Detalji), `ui.feedback.empty-state`, postojeća pretraga/paginacija restilizovane, nepromijenjene funkcionalno. `app/Livewire/Inventory/Date.php` nije mijenjan.
- **Detalji (`/inventory/{inventory}`):** `chevron-left` link nazad na historiju + `ui.layout.page-header` (datum + ID + Evidentirao, iz stvarno dostupnih podataka), `ui.data.table` za stavke (Artikal/Jedinica/Prethodno/Evidentirano/Razlika), `ui.feedback.empty-state` kad inventura nema stavki.
- **Uklonjena "Vrijednost inventure"** (D-033) — računata kao qty × **današnja** nabavna cijena predstavljena kao da je historijska vrijednost, direktno kršeći `PROJECT_SPECIFICATION.md` §9. Zamijenjena neutralnom `ui.feedback.alert variant="info"` porukom, ista za obje uloge (razlog nije više vidljivost po ulozi, nego pouzdanost podatka za bilo koga).
- **Razlika bez boje** — uklonjeno crveno/plavo bojenje po predznaku (ranije: smanjenje = crveno, implicitno "manjak") — raw količinska razlika ostaje prikazana (pouzdan, sačuvan podatak), ali neutralno stilizovana, bez finansijske/manjak konotacije.
- **`app/Livewire/Inventory/Show.php`** — jedina PHP izmjena u ovoj podfazi je jedna linija (`loadMissing` za autora, radi prikaza "Evidentirao" bez odvojenog lazy upita); sve ostalo (tenant/404 provjere, autorizacija, `$items` upit, cross-tenant zaštita) nepromijenjeno.

---

## 15. Profile & Authentication (Usvojeno, Phase 01.8.8.5)

Pun opis u `docs/phases/PHASE_01_8_8_5_AUTH_PROFILE_REPORT.md` i `DECISION_LOG.md` D-035/D-036. Sažetak relevantan za design system:

- **Mehanizam:** umjesto prepisivanja svakog ekrana posebno, zadatak je ispunjen restilizovanjem zajedničkih Blade primitiva (`components/label.blade.php`, `input.blade.php`, `input-error.blade.php`, `button.blade.php`, `secondary-button.blade.php`, `danger-button.blade.php`, `checkbox.blade.php`, `validation-errors.blade.php`, `action-message.blade.php`, `form-section.blade.php`, `action-section.blade.php`, `dialog-modal.blade.php`) kao tankih delegata na `ui/*` komponente — isti propovi/slotovi, isti pozivni sajtovi, nula izmjena na desetinama mjesta koja ih koriste. `form-section`/`action-section` sada renderuju jednu `ui.data.card` + `ui.layout.section-header` po sekciji (umjesto stare dvokolonske Jetstream rešetke) — ovo je mehanizam kojim je "grupiši postojeće funkcionalnosti u zasebne kartice" (task §6) ispunjen.
- **Guest shell (`layouts/guest.blade.php`, `components/authentication-card*.blade.php`):** neutralna `bg-canvas` pozadina, centrirana kolona, Inventura wordmark ("inventura.", isti kao sidebar) iznad bijele kartice sa standardnim borderom (`rounded-card border-line shadow-card`), diskretan opis ispod wordmark-a, optimalna širina (`max-w-md`). Vanjski `fonts.bunny.net` Figtree link uklonjen — Inter je već self-hosted.
- **Login/password/2FA ekrani:** naslov "Prijava u aplikaciju" (task §3), postojeća polja/funkcionalnosti nepromijenjene (Fortify pipeline, rate limiting, remember me, session handling, role-based redirects — ništa od ovoga dirano), svi tekstovi prevedeni na bosanski (ranije neprevedeni Jetstream default engleski tekst, pošto projekat nema `lang/` fajlove). `/change-password` sada eksplicitno objašnjava zašto je promjena obavezna.
- **Profil (`/user/profile`):** naslov "Moj profil", četiri kartice tačno kako ih je zadatak imenovao — "Lični podaci", "Promjena lozinke", "Dvofaktorska autentifikacija", "Aktivne sesije i uređaji" — plus postojeća "Naziv objekta" kartica za Ownera (pre-postojeća, autorizovana funkcionalnost, ne nova — zadržana nepromijenjena). Sve `@livewire(...)` komponente i njihovi propovi identični kao prije.
- **`access-unavailable`:** restilizovan, poruka ostaje namjerno generička (ne otkriva zašto je pristup nedostupan).
- **Nijedna PHP klasa nije mijenjana** — ni Fortify/Jetstream akcije, ni `AccessController`, ni middleware/Policy/Gate. Isključivo Blade.

---

## 16. Final Design System Verification & Polish (Usvojeno, Phase 01.8.9)

Pun opis u `docs/phases/PHASE_01_8_9_FINAL_VERIFICATION.md` i `DECISION_LOG.md` D-037–D-039. Sažetak relevantan za design system:

- **Max-width na gusto popunjenim ekranima:** `inventories/create` ograničen na `max-w-3xl` (768px — ista vrijednost kao postojeći, ranije nekorišten `ui.layout.content-container width="narrow"` iz §5.1, primijenjena direktno kao klasa da se izbjegne dupliranje paddinga sa shell-om), `/user/profile` na `max-w-4xl` (896px — najbliža postojeća Tailwind vrijednost traženom ~960px). Dashboard/Products/History namjerno **ostaju** bez max-width (nepromijenjeno, već obrazloženo u §10/§12/§14 — pune širine tabele).
- **Pagination — nov nalaz i ispravka:** Laravel-ov/Livewire-ov podrazumijevani `pagination`/`livewire` view (koriste ga `Products\Index` i `Inventory\Date`, oba `use WithPagination`) renderovao je na **engleskom** ("Previous"/"Next"/"Showing X to Y of Z results", iz framework-ovog ugrađenog `lang/en/pagination.php` fallback-a) i starim `gray-*`/`blue-*` klasama — suprotno ostatku aplikacije (bosanski, semantic tokeni od Phase 01.8.7). Ispravljeno jedinim, stvarno korištenim override-om: `resources/views/vendor/livewire/tailwind.blade.php` (Livewire-ova sopstvena `livewire::tailwind` view namespace, ne Laravel-ova `pagination::tailwind` — ta druga nikad nije stvarno pozvana ni na jednom ekranu u ovoj aplikaciji, provjereno `grep -rn "->paginate("`, pa override za nju nije ni kreiran). Isti `wire:click`/`wire:loading.attr`/`wire:key` mehanizam kao original — paginacija ostaje Livewire-ov property-based state, bez promjene ponašanja pretrage/filtera.
- **Browser title — ispravka bez `.env`:** `config('app.name', 'Inventura')` nikad nije koristio svoj fallback jer `.env` eksplicitno postavlja `APP_NAME=Laravel` (van opsega za izmjenu). `layouts/admin.blade.php` i `layouts/guest.blade.php` sada hardkodiraju `$__appName = 'Inventura'` lokalno (jedno mjesto po layoutu) umjesto da se oslanjaju na taj fallback. `guest.blade.php` je dodatno dobio isti per-route `$__pageMeta`-stil mehanizam kao `admin.blade.php` (login/zaboravljena/reset/potvrda lozinke/2FA/promjena lozinke/access-unavailable), čime svaki guest ekran sada ima svoj naslov (ranije: svi su dijelili identičan, generički naslov).
- **Nepotrebno učitavanje `purchase_price`:** uklonjeno iz `app/Livewire/Inventory/Show.php::mount()` (D-036 nalaz) — redizajnirani view ga nikad nije prikazivao. `$canViewStockValuation` property zadržan nepromijenjen (postojeći test `tests/Feature/Tenancy/InventoryAccessTest.php` ga i dalje provjerava za obje uloge), samo više ne utiče na `$productColumns` jer ta grana više ne postoji.
- **Success flash premješten, ne dupliran:** `session('message')` iz `Create::save()` (nepromijenjen PHP) sada se čita na `dashboard.blade.php` (stvaran redirect odredište), uklonjen sa `create.blade.php` gdje je od početka bio nedostižan dead code.
- **Sitne tekstualne ispravke:** info poruka na Inventory Details skraćena i bez "Phase 05" spomena (sada: "Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane."); dupla tačka nakon datuma na `inventories/create` uklonjena (`now()->format('d.m.Y.')` već završava tačkom).
- **Nijedna PHP klasa nije mijenjana osim `Show.php`** (jedna uklonjena kolona iz postojećeg select-a) — sve ostalo je Blade/pogled. Nema novih Tailwind tokena, nema novih zavisnosti, nema izmjene `.env`/migracija/baze.
