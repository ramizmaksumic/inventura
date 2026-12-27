# Inventura App – Phase 01.8.7 – Application Layout, Sidebar & Header

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, autentifikaciju, sigurnost sesije, korisničke uloge, šemu baze, poslovnu logiku, obračune inventure niti pravila vidljivosti finansijskih podataka — potvrđeno u §6.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md), [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.7), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-017/D-019/D-020/D-021/D-023/D-024/D-025, [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §9, [PHASE_01_8_FOUNDATION_REPORT.md](PHASE_01_8_FOUNDATION_REPORT.md). Figma referenca (vizuelna, ne implementaciona): https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298.

## 0. Sažetak

Implementiran je jedan zajednički "Clean SaaS" application shell (sidebar 248px + header 72px) koji koriste sve tri korisničke uloge, ožičen na 5 postojećih Owner/Employee Livewire stranica (bez ijedne izmjene u tim fajlovima), na `/user/profile` i na `/admin` (Super Admin). Navigacija je role-aware: Owner, Employee i Super Admin vide različite stavke, bez izmišljenih ruta — stavke koje pripadaju budućim fazama (Zaposlenici, Postavke) su prikazane kao onemogućene, ne kao linkovi ka nepostojećem. Responsive mobile off-canvas drawer koristi isti Alpine mehanizam (`x-trap.inert.noscroll`) koji već koristi postojeći `<x-modal>`, bez ijedne nove JS biblioteke. Dodano je 16 novih automatizovanih testova — svi stvarni HTTP GET pozivi kroz prave rute (ne `Livewire::test()`), po izričitom nalogu iz zadatka i iskustvu iz prethodne `MissingLayoutException` ispravke (185/0/6/808 ukupno, bez regresije). Frontend production build prolazi. Nema novih dependency-ja, migracija, izmjena baze ili `.env`.

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| Postojeći layout mehanizmi | Tri odvojena: `layouts/admin.blade.php` (Livewire `->layout('layouts.admin')`, 5 Owner/Employee stranica — Dashboard, Products Index, Inventory Create/Date/Show), `layouts/app.blade.php` (`<x-app-layout>`, samo `/user/profile` od stvarnih ruta), `layouts/guest.blade.php` (`<x-guest-layout>`, login/2FA/access-unavailable/change-password i, prije ove faze, `/admin`). |
| `/admin` (Super Admin) | Prije ove faze koristio `<x-guest-layout>` — minimalna login-card stranica, bez ikakve navigacije (Phase 02 nije započet, stranica je stub "Administratorski panel je u pripremi"). |
| Postojeći `ui/*` primitivi pripremljeni za ovu fazu | `ui.nav.nav-item`/`section-label`/`breadcrumb`/`avatar`, `ui.layout.*`, `w-sidebar`/`h-header` Tailwind tokeni — svi već postojali iz 01.8.4-6, dokumentovano kao "priprema za 01.8.7, nije ožičeno" (vidi `DESIGN_SYSTEM.md` §5.1 prije ove izmjene). Ova faza ih prvi put stvarno koristi. |
| Postojeće rute/dozvole (provjereno prije pisanja koda) | `products.index`, `inventories.create`, `inventory.dashboard`, `inventories.date`, `inventory.show` (sve `auth`+`RequireTenant`); `profile.show` (`auth`); `platform.home`=`/admin` (`auth`+`can:access-platform`). Nema rute za "Zaposlenici" (Phase 03) ni za "Postavke" — potvrđeno `grep` pretragom `routes/web.php`/`routes/access.php` prije pisanja navigacije. |
| `ProductPolicy`/`InventoryPolicy` | Employee smije `viewAny` oba resursa (katalog i historija) — potvrđeno čitanjem Policy fajlova prije odluke da Employee nav uključuje "Artikli" i "Historija inventura". |
| Alpine.js dostupnost | Već bundlovan sa Livewire 3 (`@livewireScripts`), potvrđeno postojećom upotrebom `x-trap.inert.noscroll` u `resources/views/components/modal.blade.php` — isti mehanizam ponovo iskorišten za mobile drawer, bez ijedne nove biblioteke. |

## 2. Implementirana layout arhitektura

### 2.1. Jedan shared shell, ne tri odvojena layouta po ulozi

Umjesto dupliciranja sidebar/header markup-a za Owner/Employee/Super Admin zasebno, kompletan sadržaj `resources/views/layouts/admin.blade.php` je zamijenjen novim shell-om, koji **oba** postojeća mehanizma u projektu renderuju identično:

- **Livewire `->layout('layouts.admin')`** — 5 postojećih Owner/Employee stranica. **Nijedan od tih 5 fajlova nije mijenjan** (`app/Livewire/Products/Index.php`, `app/Livewire/Inventory/{Dashboard,Create,Date,Show}.php`) — isti poziv, isti string `'layouts.admin'`, samo je sadržaj te mete zamijenjen.
- **Blade `<x-app-layout>`** (`app/View/Components/AppLayout.php`) — repointovan sa `view('layouts.app')` na `view('layouts.admin')`. Koriste ga `resources/views/profile/show.blade.php` (`/user/profile`, svaka uloga) i, nakon izmjene u ovoj fazi, `resources/views/platform/home.blade.php` (`/admin`, prethodno `<x-guest-layout>`).

Role-aware odluke (koja navigacija, naziv objekta, bedž uloge) se računaju **unutar** `admin.blade.php` na osnovu `app(\App\Tenancy\ResolveTenant::class)->resolve()` — istog izvora istine koji middleware/Policy već koriste za stvarnu autorizaciju. Ovo je **isključivo prikazna** upotreba (AGENTS.md §5 — "Navigacija nije sigurnosni mehanizam") — ništa ovdje ne odlučuje da li je zahtjev dozvoljen, to i dalje rade middleware/Gate/Policy nezavisno, kao i prije ove faze.

Naziv fajla namjerno **nije preimenovan** u nešto poput `shell.blade.php` — to bi zahtijevalo izmjenu svih 5 Livewire fajlova radi čisto kozmetičkog imena. Vidi `DECISION_LOG.md` D-023.

### 2.2. Struktura fajlova

```
resources/views/layouts/
├── admin.blade.php              IZMIJENJEN — kompletan sadržaj zamijenjen novim shell-om:
│                                 doctype/head (@vite, @livewireStyles, naslov po ruti),
│                                 Alpine root (x-data="{ sidebarOpen: false }"),
│                                 mobile overlay, @include sidebar/header, <main>{{ $slot }}</main>,
│                                 @livewireScripts. Sadrži @php blok koji računa
│                                 $__tenant/$__role/$__teamName/$__roleLabel/$__navItems/$__meta
│                                 jednom, dijeljeno sa oba partiala ispod (@include nasleđuje scope).
├── partials/
│   ├── sidebar.blade.php        NOV — wordmark, opis, naziv objekta, bedž uloge,
│   │                             role-aware nav (ui.nav.nav-item + onemogućene stavke),
│   │                             profil/odjava na dnu. Mobile drawer Alpine wiring.
│   └── header.blade.php         NOV — mobile trigger, breadcrumb+naslov (ui.nav.breadcrumb),
│                                 account dropdown (<x-dropdown>, avatar+ime+profil+odjava).
├── app.blade.php                NEDIRNUT, ali sada neiskorišten (orphaned) — AppLayout više ne
│                                 pokazuje ovdje. Nije obrisan (vidi D-023).
└── guest.blade.php              NEDIRNUT, i dalje aktivno korišten (login/2FA/change-password/
                                  access-unavailable) — namjerno izvan opsega, vidi §5 i D-025.

app/View/Components/AppLayout.php   IZMIJENJEN — render() vraća view('layouts.admin') umjesto
                                     view('layouts.app'). Jedina PHP klasa dirana u ovoj fazi.

resources/views/platform/home.blade.php   IZMIJENJEN — <x-guest-layout> → <x-app-layout>.
                                            Sadržaj unutar (stub tekst, logout dugme) nepromijenjen.

tailwind.config.js                  IZMIJENJEN — dodan theme.extend.spacing.sidebar = "248px"
                                     (ista vrijednost kao postojeći width.sidebar; potreban da
                                     `lg:pl-sidebar` postoji kao padding-left utility — Tailwind
                                     padding/margin čita iz `spacing`, ne iz `width`).

tests/Feature/Layout/ApplicationShellTest.php   NOV — 16 testova, svi stvarni HTTP GET pozivi.
```

Nijedan od 5 Livewire fajlova, nijedna Policy, nijedan middleware, nijedna migracija nije dirana.

### 2.3. Vizuelna pravila (provedba)

| Pravilo | Provedba |
|---|---|
| Light Clean SaaS | `bg-canvas`/`bg-surface`/`border-line` tokeni iz 01.8.4-6, ništa novo. |
| Inter font | `<body class="... font-ui ...">` u `admin.blade.php` — svaka stranica kroz novi shell sada je na Inter-u (self-hosted iz Foundation Finalization), ne samo `ui/*` komponente. |
| Bijeli sidebar 248px | `<aside class="... w-sidebar ... bg-surface ...">`. |
| Bijeli header 72px | `<header class="... h-header ... bg-surface ...">`. |
| Canvas pozadina #F8FAFC | `<body class="... bg-canvas ...">`. |
| Diskretne granice | `border-line` na sidebar/header/odjeljcima, bez punih/tamnih bordera. |
| Desktop content padding 32px | `<main><div class="p-4 sm:p-6 lg:p-8">` — `lg:p-8` = 32px. |
| Responsive content padding | `p-4` (16px) mobile → `sm:p-6` (24px) → `lg:p-8` (32px). |
| Bez nepotrebnih sjena/dekoracija | Nijedan nov `shadow-*` dodan header/sidebar/nav elementima (samo postojeći `shadow-dropdown` na `<x-dropdown>`, naslijeđen, nedirnut). |

## 3. Sidebar

### 3.1. Vrh (odozgo nadolje, tačno po traženom redoslijedu)

1. **Wordmark** "inventura." — link na `/admin` (Super Admin) ili `/inventory` (Owner/Employee) ili `/` (fallback bez role).
2. **Diskretan opis** — "Evidencija zaliha i inventure" (caption stil, `text-muted`).
3. **Naziv trenutnog objekta** — samo za Owner/Employee, iz `Team::query()->whereKey($tenant->teamId)->value('name')` (provjereni `teamId` iz `TenantContext`, **ne** iz potencijalno zastarjelog `auth()->user()->currentTeam`/`current_team_id` pokazivača — vidi Phase 01 nalaze o nepouzdanosti tog pokazivača, `AccountAccessTest.php` "routes tenant users by proven assignment even with a foreign pointer"). Izostavljeno za Super Admin (nema tim).
4. **Bedž uloge** — `ui.data.badge variant="primary"`: "Vlasnik" / "Zaposlenik" / "Super Admin".

### 3.2. Navigacija

| Uloga | Stavke | Napomena |
|---|---|---|
| **Owner** | Pregled → `/inventory`, Artikli → `/products`, Nova inventura → `/inventories/create`, Historija inventura → `/inventories/date`, **Zaposlenici** (onemogućeno), **Postavke** (onemogućeno) | Zaposlenici/Postavke nemaju postojeću rutu (Zaposlenici = Phase 03, nije započeto; Postavke nema dodijeljenu fazu). Prikazane kao `<span aria-disabled="true">` sa bedžom "Uskoro", **bez** `href` atributa — nema nijednog `href="#"` niti linka ka nepostojećoj ruti (vidi `DECISION_LOG.md` D-024). |
| **Employee** | Pregled, Artikli, Nova inventura, Historija inventura (iste rute kao Owner) | Bez Zaposlenici/Postavke — te stavke nikad nisu bile dio Employee navigacije ni u zadatku ni u specifikaciji, pa se uopšte ne prikazuju (ne samo onemogućene). Potvrđeno Policy-jem da Employee smije `viewAny` i Products i Inventory prije nego su ove stavke dodane u navigaciju. |
| **Super Admin** | Administracija → `/admin` | Namjerno minimalno — nema tenant podataka, nema prikaza objekta, **nema team switchera niti opcije kreiranja novog objekta** (eksplicitno zabranjeno zadatkom). Jedina stvarna Super Admin stranica danas je `/admin` stub (Phase 02 nije započet). |

Aktivna stavka: `bg-primary-subtle text-primary` + `aria-current="page"` (identično `ui.nav.nav-item`-ovoj postojećoj `:active` logici iz 01.8.4-6, ništa novo dodano u tu komponentu). Aktivno stanje za "Historija inventura" pokriva i `inventories.date` i `inventory.show` (detalj pojedinačne inventure se logično nalazi "unutar" historije).

### 3.3. Dno

**Moj profil** (`ui.nav.nav-item`, link na `/user/profile`) i **Odjava** (`<form method="POST" action="{{ route('logout') }}">` + CSRF, identična postojeća sigurna logout akcija korištena već na više mjesta u projektu — `layouts/admin.blade.php` je prije ove faze imao doslovno isti `<form action="/logout" method="POST">` obrazac, samo restilizovan na nove tokene).

## 4. Header

- **Mobile menu trigger** — `panel-left-open` ikona (lijevo), vidljiv samo `lg:hidden`.
- **Breadcrumb** — `ui.nav.breadcrumb`, stavke izvedene iz mape ruta u `admin.blade.php` (`$__pageMeta`), npr. "Nova inventura" dobija dvoslojni trag (Historija inventura → Nova inventura).
- **Naslov trenutne stranice** — `<h1>` ispod breadcrumb-a, izveden iz iste mape. Vidi §7 "Poznati nedostaci" za kozmetički preklop sa postojećim inline naslovima na 3 stranice.
- **Avatar s inicijalima** — `ui.nav.avatar` (postojeća komponenta iz 01.8.4-6, inicijali izračunati iz `auth()->user()->name`, bez nove logike).
- **Ime korisnika** — pored avatara (sakriveno na `<sm`, da ne zauzima prostor na uskom ekranu).
- **Dropdown korisničkog računa** — ponovo koristi postojeći `<x-dropdown>` (Jetstream scaffold, Alpine `x-data="{ open: false }"` + `@click.away`/`@close.stop`) — nova je samo unutrašnjost (trigger dugme, stavke), ne Alpine logika (isti princip kao `ui.overlays.modal`/`confirmation-dialog` iz 01.8.4-6, `DESIGN_SYSTEM.md` §5.3).
- **Postojeći link za profil** — `route('profile.show')`, identičan URL kao prije.
- **Postojeća sigurna logout akcija** — ista CSRF-zaštićena POST forma kao svugdje drugo u projektu.

Nema lažnih notifikacija, pretrage ili bilo koje funkcionalnosti koja trenutno ne postoji — potvrđeno da header ne sadrži nijedan element osim gore navedenih.

## 5. Integracija — koje stranice su (i nisu) povezane

| Stranica | Mehanizam | Promjena |
|---|---|---|
| `/inventory` (Dashboard) | Livewire `->layout('layouts.admin')` | Samo layout meta promijenjen sadržajno; `app/Livewire/Inventory/Dashboard.php` i `resources/views/livewire/inventory/dashboard.blade.php` **nedirnuti**. |
| `/products` (Index) | Isto | Isto, nedirnuto. |
| `/inventories/create` (Create) | Isto | Isto, nedirnuto. |
| `/inventories/date` (Date) | Isto | Isto, nedirnuto. |
| `/inventory/{id}` (Show) | Isto | Isto, nedirnuto. |
| `/user/profile` | `<x-app-layout>` | `AppLayout::render()` repointovan; `profile/show.blade.php` nedirnut (isti `$header` slot kao prije — koji layout ni prije ove faze nije renderovao, vidi §7). |
| `/admin` (platform.home) | `<x-guest-layout>` → `<x-app-layout>` | Jedina izmjena u samom view fajlu je zamjena taga; stub tekst/logout dugme unutra nedirnuti. |
| `/login`, 2FA, `/change-password`, `/access-unavailable` | `<x-guest-layout>` | **Namjerno izostavljeno** iz ove faze — vidi `DECISION_LOG.md` D-025: ovo su stanja prije/van normalne autorizacije (gost, ili `must_change_password` prisiljen na jednu akciju) gdje puna navigacija nema smisla i mogla bi zbuniti ili zavoditi na blokirane linkove. |
| `/_dev/ui-preview` | `App\Livewire\Dev\UiPreview` + `#[Layout('dev.preview-shell')]` | **Nedirnuto** — zaseban layout iz Phase 01.8 Foundation Finalization (D-022), potpuno nezavisan od `layouts/admin.blade.php`. I dalje funkcionalan — vidi §7.1. |

## 6. Sigurnosna provjera (§6 zadatka)

| Provjera | Rezultat |
|---|---|
| Tenant arhitektura / `ResolveTenant`/`TenantContext`/`ValidateAssignment` | Nedirnuto — `git status` ne pokazuje nijednu izmjenu u `app/Tenancy/`. Shell samo **čita** `ResolveTenant::resolve()` (isti poziv koji middleware već radi), ne mijenja njegovu logiku niti dodaje novi put do iste informacije. |
| Policies | Nedirnuto — `app/Policies/*` bez izmjena. |
| Gates | Nedirnuto — `app/Providers/AppServiceProvider.php` (jedini `Gate::define`) bez izmjena. |
| Middleware | Nedirnuto — `app/Http/Middleware/*` bez izmjena. |
| Autentifikacija / sigurnost sesije | Nedirnuto — Fortify konfiguracija, `EnsureAccountAccess`, `RejectInactiveAccount` bez izmjena. |
| Korisničke uloge | Nedirnuto — `app/Enums/AccessRole.php` bez izmjena. |
| Šema baze | Nedirnuto — nema novih migracija. |
| Poslovna logika / obračuni inventure | Nedirnuto — `app/Actions/Inventory/SaveInventory.php`, nijedan Livewire komponent fajl u `app/Livewire/Inventory|Products/*` nije mijenjan. |
| Finansijska vidljivost | Nedirnuto — `canViewFinancials`/`canViewStockValuation`/`canViewPurchasePrice` logika u Dashboard/Show/Index komponentama nije dirana; shell ne prikazuje nijedan finansijski podatak sam (samo sadržaj tih komponenti, nepromijenjen, unutar `{{ $slot }}`). |
| Navigacija kao (ne)sigurnosni mehanizam | Onemogućene/izostavljene stavke su isključivo kozmetičke — svaka stvarna ruta i dalje prolazi kroz svoj middleware/Policy nezavisno od toga šta sidebar prikazuje. Test "keeps existing authorization intact through the new shell" (§7) to direktno dokazuje: Owner/Employee i dalje dobijaju 403 na `/admin` bez obzira na novi shell. |
| Regresija postojeće autorizacije | Kompletan postojeći Tenancy test paket (`AccountAccessTest`, `InventoryAccessTest`, `ResolveTenantTest`, `BlockedTeamFlowsTest`, `CredentialFlowTest`, `LivewireIsolationTest`, itd.) **prolazi bez izmjene**, protiv istih, nedirnutih Policy/Gate/middleware fajlova — najjači mogući dokaz da shell izmjena nije regresirala autorizaciju. |

## 7. Responsive ponašanje

| Zahtjev | Implementacija |
|---|---|
| Desktop: stalno vidljiv sidebar | `<aside class="fixed ... -translate-x-full lg:translate-x-0">` — `lg:translate-x-0` uvijek nadjača Alpine-driven klasu na `lg` i širim ekranima (standardni Tailwind responsive-override redoslijed). |
| Desktop: header i sadržaj pravilno pozicionirani | Wrapping `<div class="flex min-h-screen flex-col lg:pl-sidebar">` pomjera header+main udesno tačno za širinu sidebar-a na `lg:`, bez toga na manjim ekranima. |
| Desktop: sidebar dostupan kod dužeg sadržaja | `<aside>` je `fixed inset-y-0` (puna visina viewporta); `<nav class="flex-1 overflow-y-auto">` unutra se scrolla nezavisno od `<main>` sadržaja. |
| Mobile: off-canvas drawer | `-translate-x-full` kad `sidebarOpen` nije true, `translate-x-0` kad jeste (Alpine `:class`). |
| Mobile: overlay iza otvorenog sidebara | `<div x-show="sidebarOpen" class="fixed inset-0 z-30 bg-slate-900/30 lg:hidden" x-on:click="sidebarOpen = false">`. |
| Mobile: zatvaranje klikom izvan | Isti overlay `x-on:click="sidebarOpen = false"`. |
| Mobile: zatvaranje Escape tipkom | `x-on:keydown.escape.window="sidebarOpen = false"` na `<aside>`, identičan obrazac kao postojeći `<x-modal>`. |
| Mobile: ispravno upravljanje fokusom | `x-trap.inert.noscroll="sidebarOpen"` — isti Alpine "focus" plugin koji `<x-modal>` već koristi; aktivan **samo** dok je `sidebarOpen` true (nikad na desktopu, pošto se tamo ne togluje). |
| Mobile: sprečavanje background scrolla | Isti `x-trap.inert.noscroll` (`.noscroll` modifikator). |
| Mobile: zatvaranje nakon odabira navigacije | Svaki `ui.nav.nav-item` u sidebaru i dugme "Moj profil" nose `x-on:click="sidebarOpen = false"`. |
| Bez horizontalnog overflowa cijele stranice | `<body class="overflow-x-hidden ...">` kao dodatna zaštita; `fixed` sidebar/overlay ionako ne doprinose document flow širini. |
| Bez dodatnih JS biblioteka | Isključivo postojeći Alpine.js (bundlovan sa Livewire 3) — potvrđeno `git diff --stat package.json package-lock.json` prazno. |

**Napomena o ograničenju automatizovanog testiranja:** Pest/HTTP testovi mogu potvrditi da je ispravan HTML/Alpine markup **prisutan** u odgovoru (§8), ali ne mogu izvršiti stvarni CSS layout, transicije ili JS interakciju u browseru. Stvarna vizuelna/interaktivna provjera (otvoriti/zatvoriti drawer, probati Escape, promijeniti veličinu prozora) zahtijeva ručnu provjeru — vidi §9.

## 8. Rezultati testova i builda

### 8.1. Novi testovi (`tests/Feature/Layout/ApplicationShellTest.php`, 16 testova)

Svi su **stvarni HTTP GET pozivi kroz prave rute** (`$this->get(...)`), namjerno ne `Livewire::test()` — izričit zahtjev iz zadatka ("Ne oslanjaj se isključivo na izolovane Livewire component testove... Provjeri stvarno HTTP renderovanje layouta kako se ne bi ponovila MissingLayoutException"), direktna primjena pouke iz `PHASE_01_8_FOUNDATION_REPORT.md` §12.

| Test | Šta dokazuje |
|---|---|
| Render shell strukture za Owner (`/inventory`) | `<!DOCTYPE html>` → `<aside` → wordmark → "Glavna navigacija" → `wire:snapshot` → `</html>` u ispravnom redoslijedu; mobile drawer Alpine atributi (`sidebarOpen`, `x-trap.inert.noscroll`, `-translate-x-full`, `aria-label="Otvori meni"`) stvarno prisutni u odgovoru. |
| Owner navigacija s onemogućenim stavkama | "Zaposlenici"/"Postavke"/"Uskoro" vidljivi, **nijedan** `href="#"` u cijeloj stranici. |
| Employee navigacija bez Owner-only stavki | Iste 4 stavke kao Owner, bez "Zaposlenici"/"Postavke"/"Uskoro". |
| Aktivna stavka za `inventories.date` i `inventory.show` | `bg-primary-subtle text-primary` + "Historija inventura" u oba slučaja (stvoren pravi `Inventory` zapis, posjećena stvarna `/inventory/{id}` ruta). |
| Super Admin zasebna navigacija | "Super Admin"/"Administracija" vidljivi; "Artikli"/"Nova inventura"/"Historija inventura"/"Zaposlenici"/"Postavke"/bilo kakav "Promijeni objekat"/"Kreiraj objekat" tekst **odsutan**. |
| Dijeljena profil stranica za sve tri uloge | `/user/profile` vraća shell (`<aside`, "inventura") za Owner, Employee i Super Admin pojedinačno. |
| Očuvanje postojeće autorizacije | Owner i Employee i dalje dobijaju `assertForbidden()` (403) na `/admin` kroz novi shell — ista `access-platform` Gate logika. |
| Gost i dalje preusmjeren | Svih 6 shell-wrapped ruta (`/inventory`, `/products`, `/inventories/create`, `/inventories/date`, `/admin`, `/user/profile`) i dalje `assertRedirect(route('login'))` za neautentifikovan zahtjev. |

### 8.2. Kompletan test paket

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**185 passed, 0 failed, 6 skipped, 808 assertions** (169/747 prije ove faze + 16 novih testova/61 assertion). Identičnih 6 skip-ova kao u svim prethodnim fazama (namjerna feature-isključenja — API tokens, email verifikacija — ne sigurnosni testovi).

### 8.3. Frontend build

```
npm run build
```

Uspješan. `app-*.css` 82.90kB/gzip 13.77kB (porast sa 81.91kB usljed novih Tailwind klasa u shell/partials — `w-sidebar`, `h-header`, `lg:pl-sidebar`, itd.), `app-*.js` 37.17kB (nepromijenjen, nijedan JS fajl diran). Informativna (ne error) poruka o `/fonts/inter/InterVariable.woff2` putanji — nepromijenjeno ponašanje iz Foundation Finalization, objašnjeno tamo.

### 8.4. `git diff --check` / `git status`

`git diff --check`: čisto (exit 0), bez whitespace grešaka.

`git status`: 9 izmijenjenih fajlova (`app/View/Components/AppLayout.php`, `docs/{DECISION_LOG,PROJECT_ROADMAP,PROJECT_STATUS}.md`, `resources/css/app.css`, `resources/views/layouts/admin.blade.php`, `resources/views/platform/home.blade.php`, `routes/web.php`, `tailwind.config.js`), plus untracked fajlovi iz ove i prethodnih podfaza (`resources/views/layouts/partials/`, `tests/Feature/Layout/`, i već poznati iz Foundation Finalization). Nema izmjena u `package.json`/`package-lock.json`/`composer.json`/`composer.lock` — potvrđeno, nijedan nov dependency.

## 9. Poznati nedostaci

- **Kozmetički preklop naslova na 3 postojeće stranice.** `resources/views/livewire/products/index.blade.php`, `inventory/create.blade.php` i `inventory/show.blade.php` već sadrže svoj vlastiti inline `<h1>` (stari stil, npr. "Artikli"/"Nova inventura"/"Inventura DD.MM.YYYY"). Novi header iznad njih sada **takođe** prikazuje naslov stranice (iz `$__pageMeta` mape) — rezultat je da se naziv stranice privremeno vidi dvaput na tim ekranima. Isto važi za `/admin` (stub tekst "Administracija platforme" se pojavljuje i u headeru i u sadržaju). Ovo je **namjerno prihvaćeno**, ne previd: zadatak eksplicitno zabranjuje redizajn sadržaja ekrana u ovoj fazi ("U ovoj fazi mijenjamo application shell, ne redizajniramo kompletan sadržaj ekrana... pripada Phase 01.8.8"), pa uklanjanje starih inline naslova nije učinjeno. Phase 01.8.8 bi trebala ukloniti te stare inline naslove kad redizajnira sadržaj tih ekrana.
- **Fokus na mobilnom sidebaru kad je zatvoren.** Kad je `sidebarOpen=false` na uskom ekranu, `<aside>` ostaje u DOM-u (vizuelno van ekrana via `-translate-x-full`), pa su njegovi linkovi/dugmad tehnički i dalje u tab-redoslijedu (nevidljiv fokus prije prvog otvaranja drawera). `x-trap.inert.noscroll` rješava fokus/scroll **dok je drawer otvoren** (ispravno), ali ne postavlja `inert` na sam sidebar dok je zatvoren na mobilnom. Ispravka bi zahtijevala JS media-query detekciju (`:inert="!sidebarOpen && window.innerWidth < 1024"` ili slično) — namjerno izostavljeno radi izbjegavanja dodatne JS logike bez mogućnosti provjere u stvarnom browseru u ovoj sesiji; preporučeno za ručnu provjeru i eventualnu doradu u 01.8.8/01.8.9 ako se pokaže problematičnim.
- **Naziv fajla `layouts/admin.blade.php`** više ne odražava njegovu stvarnu ulogu (shared shell za sve tri uloge, ne samo "admin") — namjerno zadržan radi izbjegavanja diranja 5 Livewire fajlova (vidi `DECISION_LOG.md` D-023). Čisto kozmetički/čitljivosni nedostatak.
- **Nema automatizovane provjere stvarnog CSS layouta/tranzicija/JS interakcije u browseru** — Pest/HTTP testovi potvrđuju prisustvo ispravnog markup-a (§8.1), ne i njegovo stvarno vizuelno ponašanje (otvaranje/zatvaranje drawera, tranzicije, stvarni responsive prelom na 1024px). Vidi §10 za tačan postupak ručne provjere.
- **`resources/views/layouts/app.blade.php` postaje neiskorišten (orphaned)** nakon repointovanja `AppLayout`. Nije obrisan (brisanje nije bilo potrebno niti eksplicitno zatraženo) — ostaje u repozitoriju kao mrtav kod dok se ne odluči drugačije.

## 10. Instrukcije za ručnu browser provjeru

1. Pokrenuti lokalni dev server (`php artisan serve` ili ekvivalent) i `npm run build` (već urađeno u ovoj sesiji — pokrenuti ponovo samo ako se nešto izmijeni).
2. **Owner:** prijaviti se kao vlasnik postojećeg objekta → `/inventory`. Provjeriti: sidebar prikazuje wordmark, naziv objekta, bedž "Vlasnik", 6 stavki (4 aktivne + 2 "Uskoro"). Kliknuti kroz Pregled/Artikli/Nova inventura/Historija inventura — aktivna stavka se mijenja ispravno. Header prikazuje breadcrumb+naslov+avatar. Otvoriti account dropdown (klik na avatar) → "Moj profil"/"Odjava".
3. **Employee:** prijaviti se kao zaposlenik → provjeriti da sidebar NEMA "Zaposlenici"/"Postavke".
4. **Super Admin:** prijaviti se → `/admin` → provjeriti da sidebar prikazuje samo "Administracija", bedž "Super Admin", bez ikakvih tenant stavki ili naziva objekta.
5. **Mobilni prikaz:** smanjiti prozor browsera (ili DevTools device mode) ispod 1024px širine. Sidebar treba nestati, hamburger dugme (lijevo u headeru) treba se pojaviti. Kliknuti ga → sidebar klizi sa lijeve strane, pojavljuje se tamni overlay iza njega, pozadina se ne scrolla. Pritisnuti Escape → sidebar se zatvara. Ponovo otvoriti, kliknuti izvan sidebara (na overlay) → zatvara se. Ponovo otvoriti, kliknuti na stavku navigacije → sidebar se zatvara I stranica navigira.
6. **Širi prozor nazad preko 1024px** → sidebar se vraća stalno vidljiv, hamburger nestaje.
7. **`/user/profile`** (bilo koja uloga) → provjeriti da i ta stranica sada ima isti sidebar/header.
8. **`/_dev/ui-preview`** (Super Admin, lokalno) → provjeriti da i dalje radi nezavisno (zaseban layout, vidi §5) — modal/confirmation dialog/loading demo dugmad i dalje interaktivna.

Nakon vizuelnog pregleda, javiti povratnu informaciju o rasporedu/izgledu prije nastavka na Phase 01.8.8.
