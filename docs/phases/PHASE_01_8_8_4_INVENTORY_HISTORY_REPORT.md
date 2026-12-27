# Inventura App – Phase 01.8.8.4 – Inventory History & Details Redesign

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, autentifikaciju, korisničke uloge, šemu baze, obračune inventure, historijske podatke niti pravila vidljivosti finansijskih podataka — potvrđeno u §9.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md) §9, [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.8.4, Phase 04, Phase 05, Phase 08), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-033/D-034 (nadovezuje se na D-026/D-027), [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §14, [PHASE_01_8_8_1_DASHBOARD_REPORT.md](PHASE_01_8_8_1_DASHBOARD_REPORT.md), [PHASE_01_8_8_2_PRODUCTS_REPORT.md](PHASE_01_8_8_2_PRODUCTS_REPORT.md), [PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md](PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md).

## 0. Sažetak

`/inventories/date` (Historija inventura) i `/inventory/{inventory}` (Detalji inventure) su redizajnirani na isti standard kao prethodne tri 01.8.8.x podfaze. **`app/Livewire/Inventory/Date.php` nije promijenjen ni u jednom retku.** `app/Livewire/Inventory/Show.php` ima tačno jednu dodatu liniju — minimalan read-only eager load korisnika koji je evidentirao inventuru, radi prikaza na novom ekranu bez lazy-loading upita. Sve ostalo (tenant/404 provjere, autorizacija, `$items` upit, cross-tenant defence-in-depth filter) je nedirnuto.

Najznačajniji nalaz ove faze je finansijske prirode: stari Details ekran je prikazivao "Vrijednost inventure" (količina × nabavna cijena) isključivo Owneru, ali je tu vrijednost računao koristeći **današnju** `purchase_price` artikla, a ne cijenu koja je vrijedila na dan evidentiranja — što je direktno kršenje `PROJECT_SPECIFICATION.md` §9 ("Promjena cijene artikla ne smije retroaktivno mijenjati historijske finansijske rezultate"). Figura je uklonjena za **obje** uloge (D-033), zamijenjena neutralnim info-obavještenjem koje objašnjava zašto vrijednost nije prikazana i da čeka Phase 05 (historijski price snapshot). Dodatno je uklonjeno implicitno "manjak/višak" bojenje (crveno/plavo) razlike količine, zamijenjeno neutralnim `+`/`-` prikazom broja koji već postoji u bazi.

Dodano je 19 novih automatizovanih testova (nova direktorija `tests/Feature/InventoryHistory/`) i izmijenjen je 1 postojeći test koji je direktno provjeravao sada-uklonjenu figuru. Puni test paket: **257 passed, 0 failed, 6 skipped, 1046 assertions** (238/990 prije ove faze). Evidentirane su (bez implementacije, kako je eksplicitno traženo) preporuke za Phase 01.8.9/04/05/08 — vidi §5 i D-034. Nema novih dependency-ja, migracija, izmjena baze ili `.env`. Nije pokrenuta Phase 01.8.8.5.

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| `app/Livewire/Inventory/Date.php` | `$search` svojstvo, `updatingSearch()` resetuje paginaciju, `render()` poziva `authorizeTenant('viewAny', Inventory::class)`, upit: `Inventory::where('team_id', $this->tenantTeamId())->when($this->search, ...)->with('user')->latest()->paginate(10)`. Već eager-loada `user` relaciju (puni model, ne samo `id`/`name`) — nepromijenjeno, nije bilo potrebe za izmjenom. |
| `app/Livewire/Inventory/Show.php` | `mount()` dohvata `Inventory` preko route-model-bindinga (404 ako ne postoji ili je van tenant scope-a — potvrđeno `TenantScope` globalnim scope-om na modelu), zove `authorizeTenant('view', $inventory)`, postavlja `$canViewStockValuation = $this->isOwner()`, uslovno bira `$productColumns` (sa ili bez `purchase_price`), učitava `$items` sa `InventoryItem::where('inventory_id', $inventory->id)->with(['product' => fn ($q) => $q->select($productColumns)])->get()` uz dodatni cross-tenant filter na `product.team_id`. **`user` relacija nije bila eager-loadana** — stari view je nije ni koristio (nije prikazivao ko je evidentirao). |
| Stari `date.blade.php` | `max-w-6xl` wrapper, `font-oswald` naslov, sivi (`text-gray-400`) search ikona, zeleni tekstualni "+ Nova inventura" link, `<table>` sa koloname **Datum / Korisnik / Akcija** — bez ID kolone. |
| Stari `show.blade.php` | `max-w-6xl` wrapper, `font-oswald` h1 "Inventura {datum}", `@php` blok koji računa `$totalValue` sabiranjem `$item->quantity * $item->product->purchase_price` po stavci — prikazano **samo Owneru** kao kolona "Vrijednost" po redu i zbirna "Vrijednost inventure" ispod naslova. "Razlika" ćelija je imala `bg-red-100` kad je `difference > 0` i `bg-blue-100` kad je `difference < 0`. |
| Finansijski nalaz (§4 zadatka) | `$item->product->purchase_price` je **trenutna (today's)** vrijednost iz `products` tabele — u bazi ne postoji nikakav snapshot cijene u trenutku evidentiranja inventure (potvrđeno: `inventory_items` tabela nema `purchase_price_at_time` ili sličnu kolonu, `InventoryItem` model je provjeren). Posljedica: otvaranje iste, davno završene inventure prije i poslije promjene nabavne cijene artikla bi prikazalo **različitu** "Vrijednost inventure" za isti historijski zapis. Ovo je potpuno analogan, ali tehnički drugačiji nalaz od Dashboard-ovog D-027 (koji je bio pogrešna *metodologija* poređenja dvije proizvoljne inventure; ovdje je nedostajući *historijski snapshot* za jednu konkretnu inventuru). |
| `ProductPolicy`/`InventoryPolicy` | `InventoryPolicy::view` (za `Show`) i `::viewAny` (za `Date`) nepromijenjeni, nedirnuto ovom fazom. Potvrđeno prije dizajna da Super Admin ostaje blokiran kroz `EnforcesTenantAccess::bootEnforcesTenantAccess()`. |
| Postojeći testovi | `InventoryAccessTest.php` (sadrži test koji provjerava skrivanje `purchase_price`/vrijednosti za Employee, a provjerava Ownerovu vidljivost `35.00` vrijednosti) — provjeren prije izmjene; ovaj test je morao biti ažuriran jer je namjerno promijenjeno ponašanje (§4 zadatka, §7 ovog izvještaja). |

## 2. Implementirane izmjene — pregled fajlova

```
app/Livewire/Inventory/Show.php                          IZMIJENJEN — jedna dodata linija (eager load "user")
resources/views/livewire/inventory/date.blade.php        IZMIJENJEN — kompletno redizajniran
resources/views/livewire/inventory/show.blade.php        IZMIJENJEN — kompletno redizajniran
tests/Feature/Tenancy/InventoryAccessTest.php             IZMIJENJEN — jedan test ažuriran (D-033 posljedica)
tests/Feature/InventoryHistory/InventoryHistoryRedesignTest.php   NOV — 19 testova
docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md   NOV — ovaj izvještaj
```

`app/Livewire/Inventory/Date.php`, `app/Models/*`, `app/Policies/*`, sve migracije — **nedirnuto**, potvrđeno `git diff --stat` (§10.4).

## 3. Historija inventura (`/inventories/date`) — §2 zadatka

- **Page header:** naslov "Historija inventura" (`x-ui.layout.page-header`), kratak opis "Pregled svih inventura vašeg objekta, od najnovije.", akcija "Nova inventura" (`x-ui.button variant="primary"` + `plus` ikona) prikazana samo `@can('create', Inventory::class)` — ista autorizacijska provjera kao prije, samo sad eksplicitna `@can` umjesto implicitnog linka.
- **Tabela:** kolone **ID** (`#{id}`, `text-muted`, isti stil kao Dashboard-ova "Posljednje inventure"), **Datum** (`d.m.Y.` format, nepromijenjen), **Evidentirao** (`$inventory->user->name ?? '—'`, **nova kolona** — podatak je postojao u `with('user')` relaciji i prije, ali se nije prikazivao), **Akcija** (dugme "Detalji" → `inventory.show`, vizuelni sr-only header za pristupačnost). Koristi `x-ui.data.table`/`table-header`/`table-row`/`table-cell`, `x-ui.data.card :padded="false"` — identičan obrazac kao Dashboard-ova tabela (task §2 eksplicitni zahtjev).
- **Pretraga:** nepromijenjena funkcionalnost (`wire:model.live.debounce.300ms="search"`, isti `Date.php` upit), samo restilizovana — `x-ui.forms.input` sa `search` ikonom i dugmetom za brisanje (`x`) kad je pretraga aktivna.
- **Paginacija:** `{{ $allInventories->links() }}` — nepromijenjeno, isti Laravel paginator, ista `paginate(10)` granica.
- **Empty state:** `x-ui.feedback.empty-state` sa dvije varijante — "Još nema inventura" (prazan katalog, sa CTA "Nova inventura" ako je autorizovan) i "Nema rezultata" (prazna pretraga, bez CTA jer problem nije nedostatak inventura nego neuspješna pretraga).

## 4. Detalji inventure (`/inventory/{inventory}`) — §3 zadatka

- **Page header:** link nazad "← Historija inventura" (`chevron-left` ikona) iznad naslova; naslov "Inventura — {datum}"; opis "ID #{id} · Evidentirao: {ime}" (ime se prikazuje samo ako `$inventory->user` postoji — stavljeno iza `?->` da ne puca na obrisanom korisniku, isti defanzivan pristup kao `??` fallback u History tabeli).
- **Finansijsko obavještenje:** jedan `x-ui.feedback.alert variant="info"` blok, **isti tekst i pozicija za Ownera i Employee-a** — objašnjava da vrijednost inventure nije prikazana jer zahtijeva historijsku cijenu koja nije sačuvana, i da definisanje metodologije čeka Phase 05. Ovo nije permission-gated poruka (vidljivost cijene ostaje role-based, §6 ispod) — ovo je data-reliability napomena koja vrijedi bez obzira na ulogu.
- **Items tabela:** kolone **Artikal** (naziv), **Jedinica** (`x-ui.data.badge`, "Komad"/"Litar" — ista transliteracija kao Products/Create, D-031), **Prethodno stanje** (`previous_quantity`/`previous_volume` zavisno od `unit_type`), **Evidentirano stanje** (`quantity`/`volume`), **Razlika** (`difference`/`volume_difference`, prefiksirano `+` za pozitivnu vrijednost, neutralna `text-muted` boja bez crvene/plave pozadine). Sve kolone su već postojeće, pouzdane kolone iz `InventoryItem` modela — nijedna nova kolona nije izmišljena.
- **Uklonjeno:** "Vrijednost"/"Vrijednost inventure" (§4 ispod, D-033); crveno/plavo bojenje "Razlika" ćelije po predznaku.
- **Empty state:** `x-ui.feedback.empty-state` kad inventura nema nijednu stavku (`$items->isEmpty()`).
- Numeričke vrijednosti su desno poravnate (`text-right`) na svim kolonama sa brojevima, konzistentno sa Dashboard/Products obrascem.

## 5. Finansijski podaci — detaljna analiza (§4 zadatka)

| Pitanje iz zadatka | Nalaz i odluka |
|---|---|
| Postojeći finansijski pokazatelji na History/Details | Samo Details ekran je imao finansijski pokazatelj ("Vrijednost"/"Vrijednost inventure"). History ekran nikad nije prikazivao nijedan finansijski podatak (potvrđeno i prije i poslije ove faze). |
| Poređenje sa `PROJECT_SPECIFICATION.md`/Phase 01 sigurnosnim odlukama/D-027 | Potvrđeno kršenje §9 specifikacije (vidi §1 tabela, red "Finansijski nalaz"). Analogno, ali tehnički drugačije od D-027 (Dashboard) — tamo je problem bio pogrešna metodologija poređenja; ovdje je problem nedostajući historijski snapshot cijene za jedan konkretan, već završen zapis. |
| Da li se prenosi nepouzdan pokazatelj dalje | **Ne** — figura je u potpunosti uklonjena, za obje uloge, umjesto da se samo nastavi ograničavati po ulozi (što bi i dalje bilo netačno za Ownera). |
| Nova finansijska formula | **Nije uvedena.** Umjesto zamjenske formule, prikazano je info-obavještenje koje objašnjava zašto vrijednost nedostaje i upućuje na Phase 05. |
| Izmjena historijskih zapisa | **Nijedan red u bazi nije mijenjan.** Ovo je čisto prikazna izmjena — `InventoryItem`/`Inventory` redovi ostaju identični prije i poslije (potvrđeno regresijskim testom, §10.1). |
| Prikaz današnje cijene kao historijske | **Uklonjeno upravo to ponašanje** — stari kod je to radio, novi kod to ne radi više nigdje na ovom ekranu. |
| Dokumentovanje jaza za Phase 05 | Dokumentovano u info-alertu (vidljivo korisniku) i u `DECISION_LOG.md` D-033 (vidljivo razvojnom timu) — preporuka: dodati kolonu tipa `inventory_items.purchase_price_at_time` koja se popunjava u trenutku `SaveInventory::execute()`, ne naknadno izračunava. |
| Uklanjanje operativno važnog podatka bez analize | "Vrijednost inventure" je analizirana (ovaj odjeljak) prije uklanjanja i zaključeno da je netačna, ne samo nepotrebna — uklanjanje je opravdano nalazom, ne proizvoljno. Sve ostale kolone (Prethodno stanje, Evidentirano stanje, Razlika) su zadržane jer su pouzdane, već izračunate i spremljene vrijednosti. |
| Nabavna cijena/vrijednost zaliha prema Employee-u kroz HTML/snapshot/hidden input/JS/agregat | I dalje blokirano — `$productColumns` u `Show.php` ostaje uslovno biran na `canViewStockValuation` (nepromijenjeno), potvrđeno testom da HTML odgovor za Employee-a ne sadrži test vrijednost nabavne cijene niti izračunatu vrijednost (§10.1). |

## 6. Responsive Design (§5 zadatka)

- **Desktop:** `x-ui.data.table` sa fiksnim `text-right` poravnanjem numeričkih kolona (Prethodno/Evidentirano/Razlika na Details, ID na History), konzistentna širina kartice (`x-ui.data.card`), jasna hijerarhija (naslov → opis/metapodaci → alert → tabela).
- **Mobile:** `x-ui.data.table` (naslijeđena komponenta, nepromijenjena ovom fazom) već nosi `overflow-x-auto` na svom `<table>` wrapperu iz ranijih faza — tabela se horizontalno scrolla samo unutar kartice kad je potrebno, stranica u cjelini se ne scrolla horizontalno (potvrđeno istim principom kao Dashboard/Products/Create, nije ponovo testirano automatizovano jer je to osobina dijeljene komponente, ne ove izmjene — vidi §11 za napomenu o ručnoj provjeri). Dugme "Detalji" (`!h-9 !px-3`, min. 36px visine) i "Nova inventura" (standardna `ui.button` visina 44px) zadovoljavaju dodirnu pristupačnost.
- **Jedan Livewire komponent za sve veličine ekrana** — nijedan duplikat markup-a za desktop/mobile, isti princip kao prethodne tri podfaze.

## 7. Business Logic Boundaries i Security (§6/§9 zadatka)

| Stavka | Status |
|---|---|
| Brisanje inventure, editovanje finalizovane inventure, korekcije, PDF export, draft/final workflow, novi izvještaji/analitika | **Ništa od ovoga nije implementirano** — sve ostaje van opsega ove faze, kako je eksplicitno traženo. |
| Tenant arhitektura / Policies / Gates / middleware / autentifikacija / korisničke uloge / šema baze / obračuni inventure / historijski podaci / pravila finansijske vidljivosti | Nedirnuto — potvrđeno `git diff --stat` (§10.4). |
| Owner/Employee pravo pregleda historije i detalja | Nepromijenjeno — ista `authorizeTenant('viewAny', ...)`/`authorizeTenant('view', ...)` provjera. |
| Super Admin pristup tenant inventurama | I dalje blokiran na oba ekrana — ista pre-postojeća `EnforcesTenantAccess` provjera, potvrđeno testom (403, ne redirekcija ili tiho propuštanje). |
| Cross-tenant pristup (tuđa inventura) | I dalje vraća 404 (ne 403, ne curenje postojanja zapisa) — ista pre-postojeća `TenantScope` + route-model-binding kombinacija, potvrđeno testom za oba uloge. |
| N+1 upiti | Jedini dodati upit je `loadMissing(['user' => ...])` sa eksplicitnim `select('id', 'name')` — izvršava se najviše jednom po page-load-u (`loadMissing` ne ponavlja upit ako je relacija već učitana), ne uvodi upit po redu. `Date.php`-ov `with('user')` je nepromijenjen i već je bio eager load. |

## 8. Evidentirane preporuke za buduće faze (§1 zadatka, D-034 — smjer odobren, implementacija nije)

Sljedeće je evidentirano u `DECISION_LOG.md` (D-034), `PROJECT_STATUS.md` i `PROJECT_ROADMAP.md` (na odgovarajućim fazama), **bez ikakve implementacije u ovoj sesiji**:

| Preporuka | Ciljna faza |
|---|---|
| Optimizacija širine forme za unos inventure na velikim desktop ekranima | 01.8.9 |
| Prikaz postojeće success flash poruke na dashboardu nakon spremanja inventure | 01.8.9 |
| Precizno definisanje jedinica mjere, litraže, pakovanja i doziranja | Phase 04/05 |
| Prikaz prethodnog stanja artikla na ekranu unosa | Phase 05 |
| Brza pretraga artikala tokom inventure | Phase 05 |
| Brojač evidentiranih artikala | Phase 05 |
| Razlikovanje evidentirane nule od neevidentiranog artikla | Phase 05 |
| Vizuelna oznaka evidentiranih artikala | Phase 05 |
| Stalno dostupna (sticky) akcija spremanja inventure na mobilnom | Phase 05/08 |

## 9. Rezultati testova i builda

### 9.1. Novi testovi (`tests/Feature/InventoryHistory/InventoryHistoryRedesignTest.php`, 19 testova)

History: render za Owner/Employee (stvaran HTTP GET), Super Admin blokiran (403), gost preusmjeren na login, tenant-scoping (vlastita inventura vidljiva, tuđa nije), empty state (prazan katalog i prazna pretraga — oba uloge), očuvanje paginacije (10/2 split na 12 zapisa). Details: render za Owner/Employee, Super Admin blokiran (403), cross-tenant 404 (ne 403, za oba uloge), odsustvo nabavne cijene i stare "Vrijednost" figure za oba uloge (uključujući provjeru da Owner više ne vidi `35.00`/`26.74`-tipa izračun niti tekst "Vrijednost inventure"), neutralan prikaz razlike (`+3` bez `bg-red-100`/`bg-blue-100`), empty state za inventuru bez stavki, očuvanje historijskih podataka (pregled Details/History ne mijenja `InventoryItem`/`Inventory` redove).

### 9.2. Postojeći testovi

`tests/Feature/Tenancy/InventoryAccessTest.php` — jedan test ažuriran: raniji naziv/sadržaj je provjeravao da Owner **vidi** `35.00` vrijednost (staro ponašanje), sada provjerava da **ni Owner ni Employee** ne vide `35.00` ni `17.5` (nova, namjerna posljedica D-033). Ovo je zamjena testa ekvivalentnom/jačom provjerom namjerno promijenjenog ponašanja, ne uklanjanje testa (u skladu sa AGENTS.md §6). Svi ostali testovi u ovom fajlu i `LivewireIsolationTest.php` nepromijenjeni.

### 9.3. Kompletan test paket, build, diff

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**257 passed, 0 failed, 6 skipped, 1046 assertions** (238/990 prije ove faze + 19 novih testova). Identičnih 6 skip-ova (API tokeni, email verifikacija — nepovezano, postojalo i prije). Svi testni upisi idu kroz izolovanu SQLite `:memory:` bazu (`tests/TestCase.php`), ništa prema stvarnoj MySQL bazi.

```
npm run build
```

Uspješan. `app-*.css` 83.85kB/gzip 13.98kB, `app-*.js` 37.17kB/gzip 14.87kB — oba nepromijenjena u odnosu na prethodnu fazu (nova view-ova nisu dodala nove CSS klase van postojećeg Tailwind skupa).

```
git diff --check
```

Čisto.

### 9.4. Potvrda odsustva izmjena van opsega

```
git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums app/Livewire/Inventory/Date.php app/Actions app/Models
```

Prazan izlaz — potvrđeno, nijedna linija izmijenjena u bilo kojem od ovih fajlova/direktorija.

## 10. Poznati nedostaci

- **Nema automatizovane provjere stvarnog CSS layouta u browseru** (isti strukturni limit kao prethodne faze) — posebno horizontalni scroll ponašanje tabele na uskim ekranima i vizuelni izgled info-alerta. Vidi §11 za ručnu provjeru.
- **Historijski price snapshot ne postoji** (§5 iznad, D-033) — namjerno nije implementiran ovom fazom (zahtijevao bi izmjenu šeme baze i `SaveInventory`, eksplicitno van opsega), dokumentovan kao preduslov za Phase 05.
- **D-034 preporuke** (§8 iznad) su evidentirane, ne implementirane — eksplicitno traženo zadatkom.

## 11. Otvorena pitanja za Phase 05/06 (dokumentovano, NE rješavano ovom fazom)

| Pitanje | Trenutno stanje | Gdje se rješava |
|---|---|---|
| Historijski price snapshot | Ne postoji — `InventoryItem` nema kolonu za cijenu u trenutku evidentiranja. | Phase 05 ("Historijski snapshot artikala i cijena u trenutku inventure"). |
| Metodologija vrijednosti inventure/potrošnje/procijenjenog prometa | Ne postoji nijedna odobrena formula — i stari i novi Details ekran namjerno ne nude zamjensku formulu. | Phase 05 (VAŽNO napomena u `PROJECT_ROADMAP.md`). |
| Historija inventura sa velikim brojem zapisa (performanse) | Paginacija (10/stranica) postoji i nepromijenjena je; nije posebno opterećenje-testirana ovom fazom (van opsega — čisto vizuelna faza). | Phase 06 (F-10/F-15 ispravke, već planirano). |

## 12. Instrukcije za ručnu browser provjeru

1. **Owner, desktop — History:** `/inventories/date` → provjeriti page-header, kolone ID/Datum/Evidentirao/Akcija, "Nova inventura" dugme, pretragu (upisati dio datuma, provjeriti debounce i dugme za brisanje), paginaciju ako ima >10 inventura.
2. **Owner, desktop — Details:** klik na "Detalji" iz History tabele → provjeriti link nazad, naslov sa datumom/ID-om/"Evidentirao", info-alert o vrijednosti, tabelu artikala (Prethodno/Evidentirano/Razlika), da NEMA nikakve "Vrijednost"/novčane kolone, da razlika nema crvenu/plavu pozadinu.
3. **Employee:** oba ekrana → provjeriti isti pristup kao Owner, ali bez nabavne cijene bilo gdje (Details nikad nije ni prikazivao cijenu Employee-u, nepromijenjeno).
4. **Super Admin:** `/inventories/date` i `/inventory/{id}` → provjeriti 403 na oba (nepromijenjeno).
5. **Cross-tenant:** pokušati otvoriti `/inventory/{id}` tuđeg objekta (ako je dostupno iz test podataka) → provjeriti 404, ne 403 ili redirect.
6. **Prazan katalog:** objekat bez ijedne inventure → provjeriti "Još nema inventura" empty state; pretraga bez rezultata → "Nema rezultata" empty state.
7. **Inventura bez stavki:** otvoriti Details inventure koja nema nijednu `InventoryItem` → provjeriti "Nema evidentiranih stavki" empty state.
8. **Mobilni prikaz (< 1024px):** provjeriti da se cijela stranica NE scrolla horizontalno, da se tabela (ako širinom ne staje) scrolla samo unutar kartice, da je "Detalji" dugme dovoljno veliko za prst, da info-alert ne prelama layout.
9. **Tastaturna navigacija:** Tab kroz pretragu → "Nova inventura" → redove tabele → "Detalji" dugmad — provjeriti logičan redoslijed i vidljiv fokus.

Nakon vizuelnog pregleda, javiti povratnu informaciju. **Phase 01.8.8.5 (Profil i autentifikacija) nije započeta** — čeka se vizuelno odobrenje ove podfaze prije nastavka, kako je eksplicitno traženo.
