# Inventura App – Phase 01.8.8.1 – Dashboard Redesign & Application Shell Refinement

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, autentifikaciju, korisničke uloge, šemu baze, obračune inventure, historijske podatke niti pravila vidljivosti finansijskih podataka — potvrđeno u §7.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md) §4.4, §9, [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.8.1), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-026 do D-030, [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §9–§11, [PHASE_01_8_7_LAYOUT_REPORT.md](PHASE_01_8_7_LAYOUT_REPORT.md), [analiza.md](../analiza.md) F-01/F-02/F-09/F-10/§12. Figma referenca (vizuelna, ne poslovna specifikacija): https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298.

## 0. Sažetak

Dashboard (`/inventory`) je redizajniran prema odobrenom Figma identitetu, isključivo na postojećim `ui/*` komponentama i tokenima. Najvažniji dio ove podfaze nije vizuelni, nego sadržajni: poređenjem postojećeg dashboarda sa `PROJECT_SPECIFICATION.md` §9 i audit nalazima `docs/analiza.md` F-01/F-02/F-10, utvrđeno je da tri od pet starih kartica ("Prodano danas", "Manjak", "Vrijednost artikala") prikazuju nepouzdane ili besmislene brojeve — one su **trajno uklonjene, ne sakrivene**, uz potpuno dokumentovan nalaz (§4). Preostala legitimna metrika ("Vrijednost zaliha") je zadržana i njen postojeći bug (F-10, pogrešna nula na prvoj inventuri objekta) ispravljen. Stara per-artikal tabela je uklonjena nakon eksplicitne analize (§5) koja pokazuje da njenu operativnu funkciju već pokriva postojeća `inventory.show` stranica. Paralelno su riješena četiri poznata nedostatka application shell-a iz Phase 01.8.7 (duplirani naslov u headeru, nepotrebno ponavljanje breadcrumb teksta, nedostatak dropdown indikatora, i pristupačnost zatvorenog mobile drawera). Dodano je 19 novih automatizovanih testova i 3 postojeća testa ažurirana da odražavaju novi Dashboard API (204/0/6/880 ukupno, bez regresije). Nema novih dependency-ja, migracija, izmjena baze ili `.env`.

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| Stari `Dashboard.php` | 5 kartica ("Ukupno artikala", "Vrijednost lagera", "Prodano danas", "Manjak", "Vrijednost artikala"), per-artikal tabela ("Prethodno/Trenutno stanje/Razlika/Cijena/Vrijednost"), `font-oswald`, zeleno `bg-green-600` dugme, pastelne `bg-{boja}-100` kartice, `max-w-6xl` wrapper, stare `<table>` bez `ui.data.*`. |
| Poznati nedostaci iz 01.8.7 | `PHASE_01_8_7_LAYOUT_REPORT.md` §9 eksplicitno evidentirala: (a) 3 postojeće stranice + `/admin` privremeno prikazuju naslov dvaput (header `<h1>` + sadržajni inline naslov); (b) zatvoreni mobile drawer ostaje u tab-redoslijedu. Obje stavke su ušle u opseg ovog zadatka. |
| `PROJECT_SPECIFICATION.md` §9 | "Razlika između dvije inventure ne predstavlja automatski ostvareni promet ili manjak. Procijenjeni pazar treba razlikovati od ostvarenog prometa." — provjereno prije pisanja koda, direktno protivrječi staroj logici "Prodano danas"/"Manjak". |
| `PROJECT_SPECIFICATION.md` §4.4 | "Pregled vrijednosti zaliha": Vlasnik Da, Konobar "—" — provjereno prije odluke da "Vrijednost zaliha" ostaje Owner-only kartica. |
| `docs/analiza.md` F-01/F-02 | "Rast zaliha pogrešno se obračunava kao manjak" / "Svako smanjenje zaliha smatra se prodajom" — potvrđuje da je stara "Prodano danas"/"Manjak" logika poznat, dokumentovan P0 nalaz, ne nova opservacija. |
| `docs/analiza.md` F-10 + §12.2/§12.5 | "Prva inventura daje pogrešnu vrijednost lagera na dashboardu" (stvarni primjer: 415 KM stvarna vrijednost, dashboard prikazuje 0 KM) i eksplicitna preporuka da se "Vrijednost artikala" (suma `sell_price` bez količina) zamijeni pokazateljem sa jasnom poslovnom svrhom — direktno predviđa kartice koje su na kraju i odabrane ("broj aktivnih artikala", "nabavna vrijednost lagera", "posljednja zaključena inventura"). |
| `docs/analiza.md` §9.2 | Dodatna potvrda nepouzdanosti: `Create.php` čuva razliku kao prethodno−trenutno, `Dashboard.php` je računao trenutno−prethodno — suprotni predznaci za isti događaj, dodatan dokaz da ta logika nikad nije bila jedinstveno definisana. |
| `InventoryPolicy`/`ProductPolicy` | `viewAny` dozvoljen i Owner i Employee za oba resursa; `viewStockValuation`/`viewPurchasePrice` Owner-only — provjereno prije pisanja nove `Dashboard.php` logike, ništa od ovoga nije mijenjano. |
| `inventory.show` (`Show.php`/`show.blade.php`) | Već prikazuje per-artikal "prethodno/trenutno/razlika/vrijednost" tabelu, ali iz trajno sačuvanih `InventoryItem.previous_quantity/quantity/difference` kolona za jednu konkretnu inventuru — provjereno prije odluke da stara dashboard tabela postaje suvišna, ne prije brisanja. |

## 2. Implementirane izmjene — pregled fajlova

```
app/Livewire/Inventory/Dashboard.php                 IZMIJENJEN — kompletno pojednostavljen
resources/views/livewire/inventory/dashboard.blade.php   IZMIJENJEN — redizajniran na ui/* komponente
resources/views/components/ui/button.blade.php       IZMIJENJEN — nov opcioni `href` prop (D-030)
resources/views/layouts/admin.blade.php               IZMIJENJEN — isDesktop/init() breakpoint-reset Alpine
resources/views/layouts/partials/header.blade.php     IZMIJENJEN — uklonjen <h1>, dodan chevron-down
resources/views/layouts/partials/sidebar.blade.php    IZMIJENJEN — dodan :inert pristupačnost binding
tests/Feature/Tenancy/InventoryAccessTest.php          IZMIJENJEN — 3 testa ažurirana za novi Dashboard API
tests/Feature/Tenancy/LivewireIsolationTest.php        IZMIJENJEN — 1 test adaptiran ($refresh umjesto uklonjene metode)
tests/Feature/Dashboard/DashboardRedesignTest.php      NOV — 15 testova
tests/Feature/Layout/ApplicationShellRefinementTest.php NOV — 4 testa
docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md         NOV — ovaj izvještaj
```

Nijedna Policy, Gate, middleware, migracija, `app/Enums/AccessRole.php`, `app/Tenancy/*` fajl nije diran.

## 3. Application Shell Refinement

### 3.1. Header — uklonjena duplikacija

`layouts/partials/header.blade.php` je imao `<h1>{{ $__meta['title'] }}</h1>` odmah ispod breadcrumb-a. Na jednoslojnim stranicama (npr. "Pregled") breadcrumb-ov jedini element i taj `<h1>` su prikazivali **istu riječ dvaput**, vertikalno jedno ispod drugog — to je bila tačna "duplicirana naslov"/"ponovljen breadcrumb tekst" primjedba. Ispravka: `<h1>` je uklonjen, header sada prikazuje isključivo breadcrumb. Stvaran, istaknut naslov stranice sada živi u sadržaju svake stranice (npr. novi Dashboard `<x-ui.layout.page-header title="Pregled poslovanja">`). `$__meta['title']` i dalje puni `<title>` tag u `<head>`, nepromijenjeno.

Kao direktna posljedica, ovo ujedno rješava i preklop koji je `PHASE_01_8_7_LAYOUT_REPORT.md` §9 evidentirala za Products/Create/Show/`/admin` (njihov stari inline `<h1>` više se ne ponavlja sa header-om) — iako sadržaj tih stranica nije dirana ova podfaza, ispravka u zajedničkom shell-u je automatski otklonila i taj preklop.

### 3.2. Dropdown indikator

Account dropdown trigger (avatar + ime u headeru) prije nije imao nikakav vizuelni znak da je klikabilan. Dodan `chevron-down` ikona (iz postojećeg registry-a, D-020) odmah pored imena.

### 3.3. Mobile drawer — pristupačnost zatvorenog stanja

**Problem:** `x-trap.inert.noscroll="sidebarOpen"` (postojeći mehanizam, identičan `<x-modal>`) trapuje fokus **unutar** `<aside>` i čini **ostatak stranice** `inert` dok je drawer otvoren — ali nikad nije činio sam `<aside>` netababilnim dok je zatvoren. Rezultat: na mobilnom, dok je drawer vizuelno van ekrana (`-translate-x-full`), njegovi linkovi/dugmad su i dalje bili u Tab-redoslijedu.

**Ispravka:**
- `<aside :inert="!isDesktop && !sidebarOpen">` — `inert` je aktivan **samo** kad je uređaj mobilni (`!isDesktop`) **i** drawer zatvoren (`!sidebarOpen`). Na desktopu (`isDesktop` tačno) izraz je uvijek netačan, bez obzira na `sidebarOpen` — desktop sidebar nikad nije `inert`, uvijek dostupan.
- `isDesktop` i `init()` dodani na `<body x-data>` u `admin.blade.php`: `isDesktop: window.matchMedia('(min-width: 1024px)').matches`, plus `change` listener na taj isti media query koji ažurira `isDesktop` i, ako postaje desktop, forsira `sidebarOpen = false`.
- Pošto su overlay (`x-show="sidebarOpen"`), `x-trap.inert.noscroll="sidebarOpen"` i `:inert="...!sidebarOpen"` svi vezani za **isti** `sidebarOpen` boolean, resetovanje te jedne vrijednosti na `false` pri prelasku na desktop automatski resetuje overlay, focus trap **i** scroll-lock u istom trenutku — nije trebalo zasebne logike za svaki od ta tri efekta.
- Povratak fokusa na trigger dugme nakon zatvaranja drawera dolazi besplatno iz postojećeg `x-trap` ponašanja (Alpine-ov "focus" plugin vraća fokus na element koji ga je imao prije nego je trap aktiviran) — identičan mehanizam koji `<x-modal>` već koristi, nije pisan nov kod za to.

Sve četiri ispravke koriste isključivo postojeći Alpine.js (uključujući Alpine-ov "focus" plugin, već korišten od `<x-modal>`) — nijedna nova JS biblioteka, potvrđeno (`git diff --stat package.json package-lock.json` prazno).

## 4. Dashboard — finansijski pokazatelji: nalaz i odluka (VAŽNO §4 zadatka)

### 4.1. Pet starih kartica, analizirano pojedinačno

| Kartica | Formula (stara) | Nalaz | Odluka |
|---|---|---|---|
| "Ukupno artikala" | `Product::count()` | Pouzdano, prost count. | **Zadržano**, nepromijenjeno. |
| "Vrijednost lagera" | `Σ(današnja_količina × purchase_price)`, ali **samo ako postoji i prethodna inventura** | Sama formula je legitimna (direktna qty×cijena, ne poređenje dvije inventure) — ali je bila pogrešno uslovljena postojanjem prethodne inventure, pa je na **prvoj ikad napravljenoj inventuri objekta** netačno prikazivala 0 KM umjesto stvarne vrijednosti (`docs/analiza.md` F-10, konkretan primjer: 415 KM stvarno, 0 KM prikazano). | **Zadržano kao "Vrijednost zaliha", F-10 bug ispravljen** — vidi §4.2. |
| "Prodano danas" | `Σ(abs(današnja−prethodna) × sell_price)` kad je razlika negativna | Egzaktno ta "razlika između dvije inventure = promet" kalkulacija koju `PROJECT_SPECIFICATION.md` §9 eksplicitno zabranjuje ("ne predstavlja automatski ostvareni promet"), i koju `docs/analiza.md` F-02 već označava kao P0 ("Svako smanjenje zaliha smatra se prodajom" — ne razlikuje prodaju od otpisa/kvara/greške u brojanju). | **Uklonjeno u potpunosti.** |
| "Manjak" | `Σ((današnja−prethodna) × purchase_price)` kad je razlika pozitivna | Isti problem kao gore, F-01 ("Rast zaliha pogrešno se obračunava kao manjak" — rast može biti ulaz robe, ne manjak). | **Uklonjeno u potpunosti.** |
| "Vrijednost artikala" | `Σ(sell_price)` preko svih artikala, **bez količina** | Matematički besmislena metrika — sabiranje jediničnih cijena bez količina ne predstavlja "vrijednost" ničega stvarnog. `docs/analiza.md` §12.5 eksplicitno preporučuje zamjenu. | **Uklonjeno u potpunosti**, zamijenjeno sa "Ukupno inventura" (§4.3). |

### 4.2. F-10 ispravka — "minimalna izmjena read-only upita", ne nova formula

Stara `calculateDashboardStats()` je vraćala (`return`) prije bilo kakvog izračuna ako `!$this->previousInventory` — što znači da je "Vrijednost zaliha" dijelila sudbinu "Prodano danas"/"Manjak" (sve tri su bile iza istog "potrebne su dvije inventure" uslova), iako vrijednost zaliha **ne zavisi** od postojanja prethodne inventure. Nova `Dashboard::currentStockValue()` računa direktno iz **samo** najnovije inventure (`Inventory::where('team_id', ...)->orderByDesc('inventory_date')->orderByDesc('id')->value('id')`), nezavisno od toga da li prethodna inventura postoji. Formula sama (količina × trenutna nabavna cijena) je **identična** staroj formuli — promijenjen je samo uslov pod kojim se izvršava, što spada u "minimalne izmjene read-only dashboard upita radi prikaza postojećih podataka" koje zadatak eksplicitno dozvoljava, ne u novu finansijsku formulu.

### 4.3. Nove kartice (Figma: Aktivni artikli / Vrijednost zaliha / Ukupno inventura)

- **"Ukupno artikala"** — zadatak eksplicitno: "Ako aplikacija još nema status aktivnog artikla, koristi naziv 'Ukupno artikala'." Provjereno (`app/Models/Product.php`, migracije): nema `active`/`archived_at` kolone (arhiviranje je Phase 04, nije započeto) — naziv "Ukupno artikala" korišten, ne "Aktivni artikli".
- **"Vrijednost zaliha"** — Owner-only (vidi §4.2), nikad populisana za Employee (ostaje `null`, ne samo sakrivena u Blade-u — potvrđeno testom, §8).
- **"Ukupno inventura"** — nov, prost `Inventory::where('team_id', $teamId)->count()` — nema finansijskog sadržaja, oba uloge.

### 4.4. Šta ostaje otvoreno (odgođeno do Phase 05/06, D-014 nepromijenjena)

Stvarna metodologija obračuna potrošnje, procijenjenog pazara, ulaza robe i otpisa **nije** riješena ovom podfazom — namjerno. `DECISION_LOG.md` D-014 ostaje "Otvoreno". Ova podfaza je isključivo uklonila **pogrešno predstavljanje** te još-nepostojeće metodologije kao da je gotova; nije ponudila zamjensku formulu niti nagovijestila kako će buduća metodologija izgledati.

## 5. Stara per-artikal tabela — analiza prije uklanjanja (§5 zadatka)

**Namjena stare tabele:** po artiklu, uporedi "Prethodno stanje"/"Trenutno stanje" između **dvije proizvoljno uzete "najnovije"** inventure (`Inventory::latest()->take(2)`, bez provjere da li su stvarno uzastopne poslovne cjeline istog perioda — `docs/analiza.md` §12.4 P1 nalaz), uz "Razlika" i (Owner) "Cijena"/"Vrijednost" (ista zabranjena razlika-metodologija kao §4.1).

**Zašto nije jednostavno uklonjena bez zamjene:** mogla je imati stvarnu operativnu svrhu — brz pregled "šta se promijenilo od zadnjeg brojanja" bez otvaranja pojedinačne inventure.

**Zašto je ipak uklonjena, ne zadržana:** `app/Livewire/Inventory/Show.php` + `resources/views/livewire/inventory/show.blade.php` (ruta `inventory.show`, **nepromijenjena ovom fazom**) već prikazuje **identičnu** "prethodno/trenutno/razlika" tabelu — ali za **jednu imenovanu, konkretnu inventuru**, iz **trajno sačuvanih** `InventoryItem.previous_quantity/quantity/difference` kolona (upisanih jednom, u trenutku kad je ta inventura spremljena), umjesto uživo preračunate iz dvije proizvoljno izabrane "najnovije" inventure na svakom učitavanju dashboarda. Nova "Posljednje inventure" lista (§6) vodi direktno na `inventory.show` za svaku stavku jednim klikom ("Detalji") — ista operativna potreba je zadovoljena, na pouzdanijem putu.

**Preporuka za budućnost:** ako se u Phase 05/06 (kad metodologija poređenja inventura bude formalno definisana) pokaže potreba za brzim "šta se promijenilo" widgetom direktno na dashboardu, to treba biti svjesna, nova odluka tog trenutka — ne vraćanje ove uklonjene tabele u njenom sadašnjem (dokazano nepouzdanom) obliku.

## 6. "Posljednje inventure"

- Zadnjih 5 inventura tekućeg objekta, `orderByDesc('inventory_date')->orderByDesc('id')` — deterministički poredak čak i kad više inventura dijeli isti datum (`id` tie-break), potvrđeno testom (§8).
- Kolone: **ID** (`#{{ $inventory->id }}`), **Datum** (`d.m.Y.`), **Evidentirao** (`$inventory->user->name`, eager-loaded `with('user:id,name')` — jedna dodatna query bez obzira na broj redova, potvrđeno testom bez N+1, §8), **Akcija "Detalji"** (`route('inventory.show', $inventory)`).
- Finansijske kolone **nisu** dodane — ni ID ni datum ni ime evidentiranog nisu finansijski podaci, a dodavanje bilo kakve vrijednosti u ovu listu bi ponovo otvorilo pitanje "koja metodologija" (§4.4) — van opsega.
- "Sve inventure" link → `route('inventories.date')` (postojeća, nepromijenjena ruta).
- Empty state (`ui.feedback.empty-state`) kad venue nema nijednu inventuru — sa "Nova inventura" akcijom, respektuje `@can('create', Inventory::class)`.
- Nijedan Figma demonstracijski podatak korišten — sve vrijednosti dolaze iz stvarnih, tenant-scoped upita.

## 7. Sigurnosna provjera (§7 zadatka)

| Provjera | Rezultat |
|---|---|
| Tenant arhitektura / Policies / Gates / middleware / autentifikacija / korisničke uloge / šema baze / historijski podaci | Nedirnuto — potvrđeno `git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums` prazno (§9.2 ispod). |
| Obračuni inventure | Nedirnuto — `app/Actions/Inventory/SaveInventory.php`, `Create.php`, `Show.php`, `Date.php`, `Index.php` bez izmjena; `InventoryItem.previous_quantity/quantity/difference` upis nepromijenjen. |
| Owner/Employee vidljivost | `canViewStockValue = $this->isOwner()` (identična logika kao stara `canViewFinancials`); `$stockValue` ostaje `null` za Employee — provjereno direktno u `mount()`, nikad populisano, ne samo sakriveno u Blade-u. |
| `purchase_price` kroz HTML/snapshot/agregate | Employee nikad ne dobija `purchase_price` niti `stockValue` (agregat izveden iz nje) — testovi potvrđuju i HTML (`assertDontSee`) i sirov Livewire snapshot JSON (`not->toContain('purchase_price')`). |
| Super Admin pristup tenant dashboardu | Nedirnuto i i dalje blokirano — `EnforcesTenantAccess::bootEnforcesTenantAccess()` (`abort_unless($this->tenant?->teamId !== null, 403)`) je pre-postojeća provjera, pogađa Super Admina (čiji je `teamId` uvijek `null`) prije nego `Dashboard::mount()` uopšte počne. Potvrđeno testom. |
| Navigacija kao (ne)sigurnosni mehanizam | Sidebar/header izmjene su isključivo prikazne (§3) — ništa od toga ne odlučuje ko smije šta; to i dalje rade Policy/Gate/middleware nezavisno. |
| Vraćanje prethodno skrivenih finansijskih pokazatelja | Nijedan prethodno sakriven podatak (purchase_price, stock valuation za Employee) nije "otkriven" ovom izmjenom — suprotno, opseg sakrivenih/uklonjenih podataka je **proširen** (tri dodatna pokazatelja trajno uklonjena za sve uloge, §4). |

### 7.1. Potvrda odsustva izmjena van opsega

```
git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums
```

Prazan izlaz — potvrđeno, nijedna linija izmijenjena.

## 8. Rezultati testova i builda

### 8.1. Novi/izmijenjeni testovi

- **`tests/Feature/Dashboard/DashboardRedesignTest.php`** (15 testova, stvaran HTTP GET gdje god je to smisleno, po istom obrazloženju kao `PHASE_01_8_FOUNDATION_REPORT.md` §12 i `PHASE_01_8_7_LAYOUT_REPORT.md` §8.1): render za Owner i Employee, Super Admin blokiran, gost preusmjeren, odsustvo "Prodano danas"/"Manjak"/"Vrijednost artikala"/"Prethodno stanje"/"Trenutno stanje"/"Razlika" za obje uloge, tenant-scoped brojevi, deterministički poredak 5 najnovijih (uključujući tie-break po `id` kad dvije inventure dijele datum), eager-loaded autor bez N+1 (mjeren brojem SQL upita: identičan broj za 1 i za 5 inventura), ispravan `route('inventory.show', ...)` link, empty state, odsustvo `purchase_price` u snapshotu, očuvano pravo kreiranja inventure za oba uloge.
- **`tests/Feature/Layout/ApplicationShellRefinementTest.php`** (4 testa): odsustvo duplikata header naslova, prisustvo `chevron-down`, prisustvo `:inert="!isDesktop && !sidebarOpen"`, prisustvo `matchMedia`/`change`-listener/`sidebarOpen = false` reset koda u isporučenom HTML-u.
- **`tests/Feature/Tenancy/InventoryAccessTest.php`** — 3 testa ažurirana (ne obrisana): "scopes the dashboard..." sada provjerava `productsCount`/`inventoriesCount`/`recentInventories` umjesto nestale per-artikal tabele; "hides..."/"still shows..." testovi preimenovani i ažurirani na nova imena svojstava (`canViewStockValue`, `stockValue`), uz dodatu provjeru F-10 ispravke (vrijednost zaliha na **prvoj** inventuri objekta).
- **`tests/Feature/Tenancy/LivewireIsolationTest.php`** — 1 test ažuriran: poziva Livewire-ov ugrađeni `'$refresh'` umjesto uklonjene `calculateDashboardStats()` metode, da bi i dalje provjeravao da stale (deaktivirani) nalog dobija 403 na sljedećem hydrate ciklusu — isti sigurnosni dokaz, bez zavisnosti o konkretnoj app-specifičnoj metodi.

### 8.2. Kompletan test paket

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**204 passed, 0 failed, 6 skipped, 880 assertions** (185/808 prije ove faze + 19 novih testova). Identičnih 6 skip-ova kao u svim prethodnim fazama.

### 8.3. Frontend build

```
npm run build
```

Uspješan. `app-*.css` 83.30kB/gzip 13.86kB (blag porast, nove utility klase u redizajniranom dashboardu), `app-*.js` 37.17kB (nepromijenjen).

### 8.4. `git diff --check` / `git status`

Oboje čisto — vidi §7.1 i §9.2.

## 9. Poznati nedostaci

- **Nema automatizovane provjere stvarnog CSS layouta/tranzicija/JS ponašanja u browseru** (isti strukturni limit kao prethodne faze) — posebno breakpoint-crossing reset (§3.3) je JS logika koju Pest ne može izvršiti; testovi potvrđuju samo da je markup/kod prisutan u isporučenom HTML-u. Vidi §10 za ručnu provjeru.
- **Stat card grid za Employee ima 2 kartice, za Owner 3** — namjerna posljedica D-027 (treća kartica "Vrijednost zaliha" se jednostavno izostavlja za Employee, ne zamjenjuje izmišljenom metrikom). Vizuelno asimetrično u odnosu na Figma referencu (koja prikazuje 3 kartice bez razlikovanja po ulozi), ali namjerno — Figma je vizuelna referenca, ne specifikacija poslovnih obračuna (zadatak §4 "VAŽNO").
- **`layouts/app.blade.php` ostaje orphaned** (iz 01.8.7, nepromijenjeno ovom fazom).
- **Dvostruki info o "Nova inventura" na `/admin` stubu** iz 01.8.7 (logout dugme) nije relevantno za Dashboard, nepromijenjeno.

## 10. Instrukcije za ručnu browser provjeru

1. **Owner, desktop:** `/inventory` → provjeriti 3 kartice ("Ukupno artikala", "Vrijednost zaliha", "Ukupno inventura"), "Posljednje inventure" tabelu (ili empty state ako nema podataka), "+ Nova inventura" dugme gore desno vodi na `/inventories/create`.
2. **Employee, desktop:** `/inventory` → provjeriti samo 2 kartice (bez "Vrijednost zaliha"), ostatak isto.
3. **Header:** potvrditi da se naslov stranice VIŠE NE pojavljuje dvaput — samo mali breadcrumb trag, bez velikog podebljanog naslova odmah ispod njega. Kliknuti na avatar/ime u headeru — provjeriti da strelica (chevron) jasno označava da je dropdown.
4. **Mobilni prikaz (< 1024px):** otvoriti hamburger meni, pa dok je otvoren pritisnuti Tab više puta — fokus treba ostati unutar sidebara (postojeće ponašanje). Zatvoriti (Escape ili klik izvan) — fokus se vraća na hamburger dugme. Sa ZATVORENIM drawerom, pritisnuti Tab iz headera prema dolje — fokus NE SMIJE ući u sidebar linkove (nova ispravka, provjeriti da se preskaču).
5. **Promjena veličine prozora preko 1024px granice** dok je mobile drawer otvoren (npr. desktop browser, smanjiti pa proširiti prozor) — drawer/overlay trebaju nestati automatski kad prozor postane dovoljno širok, bez potrebe da se ručno zatvori.
6. **Responsive kartice:** na tablet širini provjeriti da se kartice lijepo poslažu u red (2 ili 3 po redu), na mobilnoj širini da padnu u jednu kolonu bez horizontalnog scrolla cijele stranice.
7. **Posljednje inventure tabela na mobilnom:** provjeriti da se tabela scrolla horizontalno UNUTAR svog okvira (ne cijela stranica) ako je preuska za ekran.
8. **"Detalji" dugme** iz "Posljednje inventure" liste → provjeriti da vodi na ispravnu `inventory.show` stranicu za taj konkretan zapis.
9. **Super Admin:** `/inventory` → provjeriti da i dalje vraća 403 (nepromijenjeno).

Nakon vizuelnog pregleda, javiti povratnu informaciju prije nastavka na Phase 01.8.8.2 (Artikli).
