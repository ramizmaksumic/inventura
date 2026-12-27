# Inventura App – Phase 01.8.8.3 – Inventory Creation Page Redesign

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, autentifikaciju, korisničke uloge, šemu baze, obračune inventure, historijske podatke niti pravila vidljivosti finansijskih podataka — potvrđeno u §9.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md), [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.8.3, Phase 05), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-032 (nadovezuje se na D-023/D-030), [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §13, [PHASE_01_8_8_1_DASHBOARD_REPORT.md](PHASE_01_8_8_1_DASHBOARD_REPORT.md), [PHASE_01_8_8_2_PRODUCTS_REPORT.md](PHASE_01_8_8_2_PRODUCTS_REPORT.md). Figma referenca (vizuelna, ne implementaciona): https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298.

## 0. Sažetak

`/inventories/create` — "primarni operativni ekran aplikacije" — je redizajniran prioritizujući brzinu unosa, mobilnu upotrebljivost i jasnu validaciju. **`app/Livewire/Inventory/Create.php` i `app/Actions/Inventory/SaveInventory.php` nisu promijenjeni ni u jednom retku** — ista `@entangle` vezivanja, validacija, `save()` workflow i autorizacija; redizajniran je isključivo `resources/views/livewire/inventory/create.blade.php`. Analiza prije izmjene je otkrila da `SaveInventory`-jeve validacijske poruke nikad nisu bile prikazivane korisniku — ispravljeno čisto vizuelno, bez izmjene ijednog pravila. Jedan responsive DOM (bez duplikata za desktop/mobile) koristi isti `@entangle` mehanizam kao prije za stepper unos količina/litraže, restilizovan na nove tokene sa većim dodirnim površinama i ispravnim `inputmode` hintovima. Dodano je 17 novih automatizovanih testova; svi postojeći testovi koji koriste `Create::class` prolaze bez izmjene (238/0/6/990 ukupno, bez regresije). Otvorena poslovna pitanja za Phase 05 su dokumentovana, ne rješavana. Nema novih dependency-ja, migracija, izmjena baze ili `.env`.

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| `app/Livewire/Inventory/Create.php` | Svojstva: `products`, `quantities`, `volumes` (ključevi = product id), `categories`, `category`. `mount()` učitava katalog (bez `purchase_price`/`sell_price` — potvrđeno, ova stranica nikad nije učitavala cijene) i inicijalizuje `quantities[id]=null`/`volumes[id]=null` po `unit_type`. `getGroupedProductsProperty()` grupiše po kategoriji — jedino korišteno u view-u. `getFilteredProductsProperty()`/`$category`/`$categories` postoje ali **nikad nisu referencirani u starom view-u** — nedovršena/neiskorištena filter funkcionalnost, potvrđeno prije pisanja koda. `increase()`/`decrease()` PHP metode postoje ali **nikad nisu pozivane** — stari view mijenja količinu čisto klijentski preko Alpine `@entangle` matematike, ne preko ovih metoda. `save()` zove `SaveInventory::execute()`, flash-uje `session('message')`, redirektuje na `inventory.dashboard`. |
| `app/Actions/Inventory/SaveInventory.php` | Transakciono kreira `Inventory` + `InventoryItem` redove; `validatedQuantity()`/`validatedVolume()` bacaju `ValidationException` sa ključevima `quantities.{id}`/`volumes.{id}` za negativne/necjelobrojne/ne-numeričke vrijednosti. **Nijedan prikaz (stari ni bilo koji drugi) nikad nije renderovao te poruke** — potvrđeno `grep` pretragom `@error`/`$errors` u starom `create.blade.php` (nema nijednog pogotka). |
| Stari `create.blade.php` | `max-w-5xl` wrapper, `font-oswald` naslov, `<table>` sa Alpine `x-data="{ open: true }"` collapsible kategorijama (tekstualni "▲"/"▼" indikator), stepper (`-`/`+` dugmad + `<input type="number">`) vezan preko `x-data="{ qty: @entangle(...) }"`, zeleno (`bg-green-600`) "Sačuvaj inventuru" dugme, `@if (session()->has('message'))` blok koji se oslanja na flash poruku koju `save()` postavlja. |
| `session('message')` doseg | `save()` radi `return redirect()->route('inventory.dashboard')` **odmah** nakon flash-ovanja poruke — Livewire redirect ne re-renderuje trenutnu komponentu prije navigacije, pa se taj specifičan prikaz nikad ne vidi na ovoj stranici. Provjereno i da ni stari ni novi (01.8.8.1) `dashboard.blade.php` ne čitaju `session('message')` — poruka je mrtav kod svuda, prije i poslije ove faze. |
| `ProductPolicy`/`InventoryPolicy` | `InventoryPolicy::create` dozvoljen i Owneru i Employee-u (potvrđeno prije dizajna — oba uloge imaju pravo kreiranja). Nedirnuto ovom fazom. |
| Postojeći testovi | `InventoryAccessTest.php` (5 testova sa `Create::class`) i `LivewireIsolationTest.php` (1 test) — svi koriste `Livewire::test(Create::class)->set(...)`, direktno na PHP svojstvima, neovisno o Blade sadržaju. Provjereni prije izmjene da bi se znalo šta ne smije pući. |

## 2. Implementirane izmjene — pregled fajlova

```
resources/views/livewire/inventory/create.blade.php   IZMIJENJEN — kompletno redizajniran
resources/views/components/ui/icon.blade.php           IZMIJENJEN — dodana 'minus' ikona (32. ukupno)
tests/Feature/InventoryCreate/InventoryCreateRedesignTest.php   NOV — 17 testova
docs/phases/PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md   NOV — ovaj izvještaj
```

`app/Livewire/Inventory/Create.php`, `app/Actions/Inventory/SaveInventory.php`, `app/Models/*`, `app/Policies/*`, sve migracije — **nedirnuto**, potvrđeno `git diff --stat` (§10.4).

## 3. Design Principles — kako su primijenjeni

| Prioritet | Primjena |
|---|---|
| Brzina unosa | Isti klijentski `@entangle` stepper (nema network round-trip-a po kliku na +/-), isti princip kao prije — samo restilizovan. |
| Jednostavnost korištenja | Jedan red po artiklu: naziv + jedinica (bedž) + stepper. Bez dodatnih koraka/modala. |
| Mobilna upotrebljivost | Jedan DOM za sve veličine ekrana (§5), `size-11` (44px) dodirne površine, `inputmode` hintovi (§3 zadatka, detaljno u §5). |
| Čitljivost | `font-ui`/Inter, semantički tokeni, jasno odvojene kategorije sa `ui.data.badge` jedinicom mjere. |
| Jasna validacija | Validacijske poruke sada stvarno vidljive (§7) — najveća sadržajna izmjena ove faze. |
| Minimalan broj nepotrebnih interakcija | Nijedna nova interakcija uvedena (isti broj klikova/koraka kao prije). |

## 4. Page Header

- Naslov: "Nova inventura" (`<x-ui.layout.page-header>`).
- Opis dinamički sastavljen od **stvarno dostupnih** podataka: broj artikala u katalogu i datum koji će biti zapisan (`now()->format('d.m.Y.')`, isti datum koji `SaveInventory::execute()` stvarno upisuje kao `inventory_date`) — npr. "Unesite trenutno stanje za 8 artikala iz kataloga. Datum inventure: 26.12.2026.".
- **Nije prikazano:** status inventure, smjena, vrijeme zaključavanja, draft status niti bilo koji drugi poslovni podatak koji `Create.php` trenutno ne izlaže — provjereno prije pisanja koda da ništa od toga ne postoji u komponenti.

## 5. Inventory Input — struktura i responsive pristup

### 5.1. Jedan DOM, ne duplikat za desktop/mobile

Svaki artikal je jedan fleksibilni red (`flex flex-wrap items-center justify-between`), ne `<table>` (koji bi na uskom ekranu zahtijevao horizontalni scroll radi kolona) niti odvojeni desktop-table + mobile-card markup. Isti HTML se reflow-uje responsive klasama na svakoj širini ekrana — **tačno jedan `@entangle('quantities.'.$id)` / `@entangle('volumes.'.$id)` po artiklu**, potvrđeno testom (§10.1) da se svaki entangle poziv pojavljuje tačno jednom u renderovanoj stranici. Ovo direktno izbjegava rizik koji je zadatak eksplicitno naveo — dupliciranje Livewire inputa za desktop/mobile bi dvostruko vezalo isto svojstvo i moglo izazvati probleme sa stanjem forme/ID atributima/fokusom.

### 5.2. Vizuelno razlikovanje (§3 zadatka)

| Element | Prikaz |
|---|---|
| Naziv artikla | `font-medium`, prvi red ćelije. |
| Jedinica mjere | `ui.data.badge variant="neutral"`, "Komad"/"Litar" (ista transliteracija kao Products, D-031). |
| Prethodno stanje | **Nije prikazano** — `Create.php` ga ne učitava niti izlaže (vidi §8). |
| Polje za trenutno stanje | Stepper (-/broj/+), `h-11` (44px), crvena ivica/ring kad polje ima validacijsku grešku. |
| Validacijske poruke | `<x-ui.forms.error>` ispod stepper-a, sada stvarno prikazano (§7). |

### 5.3. Numerička polja i `inputmode` (§3 zadatka)

- Komadni artikli: `type="number" inputmode="numeric" min="0"` — mobilna tastatura bez decimalne tačke, u skladu sa cjelobrojnom semantikom koju `SaveInventory::validatedQuantity()` zahtijeva.
- Litražni artikli: `type="number" inputmode="decimal" step="0.1" min="0"` — mobilna tastatura sa decimalnom tačkom, u skladu sa `validatedVolume()`.
- **Nijedna semantika nije mijenjana** — isti `step="0.1"` kao prije, ista `Math.max(0, qty - 1)`/`qty++`/`toFixed(1)` Alpine izračunavanja, kopirana doslovno iz starog prikaza.

### 5.4. Kategorije (collapsible)

Isti Alpine `x-data="{ open: true }"` mehanizam kao prije (po kategoriji, ne globalno) — restilizovan: `chevron-down` ikona koja rotira umjesto teksta "▲"/"▼", `bg-canvas` header red umjesto `bg-gray-100`. Prazna/null kategorija prikazana kao "Bez kategorije" (čisto prikazni fallback, isti princip kao Products `category ?? '—'`, D-031).

## 6. Desktop Experience

- Kompaktan raspored (flex redovi, ne kartice po artiklu) — bez nepotrebnih sjena (nijedan nov `shadow-*` dodan, samo postojeći `shadow-card` na vanjskoj `ui.data.card`, nasleđen).
- Numerička polja ostaju kompaktna (`w-16`/`w-20`, nepromijenjeno iz starog dizajna — "izbjegavaj nepotrebno široka polja" već je bilo zadovoljeno, nije bilo potrebe za smanjenjem).
- Tab redoslijed prati prirodan DOM redoslijed (kategorija → artikal → [-,input,+] → sljedeći artikal) — nije bilo potrebe za eksplicitnim `tabindex` override-om.

## 7. Save Action and Feedback (§6 zadatka)

- **Primary button:** `ui.button variant="primary"`, pun na mobilnom (`w-full`), auto širina na desktopu (`sm:w-auto`).
- **Sprečavanje višestrukih klikova:** `wire:loading.attr="disabled" wire:target="save"` — postojeći UI mehanizam (isti obrazac kao Dashboard/Products), **ne** zamjena za sersku idempotency zaštitu (ta ostaje Phase 05, eksplicitno nerealizovana ovdje).
- **Loading state:** tekst/spinner swap preko `wire:loading`/`wire:loading.remove` (`loader-2` ikona, `animate-spin`) — isti obrazac kao `ui-preview.blade.php`-ov demo iz Phase 01.8 Foundation Finalization.
- **Validation feedback — nalaz i ispravka:** `SaveInventory` baca `ValidationException` sa ključevima `quantities.{id}`/`volumes.{id}` otkad god negativna/necjelobrojna/ne-numerička vrijednost stigne do spremanja, ali **nijedan prikaz prije ove faze nije renderovao te poruke** — korisnik koji npr. unese "2.5" za komadni artikal nije dobijao nikakvu vidljivu povratnu informaciju. Ispravljeno dodavanjem `<x-ui.forms.error :for="...">` ispod svakog polja — **nijedno validacijsko pravilo nije mijenjano**, samo renderovanje poruke koja je oduvijek postojala u `$errors` bagu. Potvrđeno testom (§10.1).
- **Success feedback — nalaz, dokumentovan ne rješavan:** `session()->has('message')` blok je zadržan iz starog prikaza (sada na `ui.feedback.alert variant="success"`), ali je u praksi **neosvariv** — `save()` redirektuje prije nego bi ova stranica ikad mogla ponovo renderovati samu sebe sa flash-om postavljenim, a ni Dashboard (stara ni nova verzija) ne čita tu istu `session('message')` vrijednost. Vidi §8 za prijedlog rješenja (nije implementiran ovom fazom).
- **Nijedna nova poslovna akcija** (save draft/finalize/reopen/cancel/corrections) nije uvedena. **Nijedan nov confirmation korak** nije dodan — spremanje ostaje jedan klik na "Sačuvaj inventuru", identično prije.

## 8. Financial Data (§7 zadatka)

Ova stranica **nikad nije prikazivala nikakav finansijski podatak** — `Create.php::mount()` eksplicitno selektuje samo `['id', 'team_id', 'name', 'unit_type', 'category']`, bez `purchase_price`/`sell_price`, za oba uloge podjednako (za razliku od Dashboard-a/Products-a, ovdje nema uslovne `canViewPurchasePrice` grane jer nema šta uslovno prikazati). Potvrđeno testom da ni HTML ni Livewire snapshot ni za Ownera ni za Employee-a ne sadrže test vrijednosti nabavne/prodajne cijene (§10.1) — nema regresije niti novootkrivenog curenja, jer kanal za curenje nikad nije ni postojao na ovom ekranu.

**Nalaz koji zahtijeva prijedlog rješenja (§6 iznad, ponovljen ovdje po zadatku §7 "ako postojeći prikaz ima problem, dokumentuj ga i predloži rješenje"):** flash success poruka je mrtav kod. **Predloženo rješenje** (nije implementirano ovom fazom — zahtijevalo bi izmjenu Dashboard-a, van opsega ove faze koja se bavi isključivo `/inventories/create`): dodati `@if(session()->has('message'))<x-ui.feedback.alert variant="success">...</x-ui.feedback.alert>@endif` na vrh `resources/views/livewire/inventory/dashboard.blade.php`, pošto je to stranica na koju `save()` stvarno redirektuje. Čeka zasebno odobrenje prije izvođenja (dira već vizuelno odobren Dashboard iz 01.8.8.1).

## 9. Business Logic Boundaries i Security (§8/§9 zadatka)

| Stavka | Status |
|---|---|
| Prva inventura, prethodno stanje, ulaz robe, otpis, potrošnja, procijenjeni pazar, obračun litraže, draft/final, historijske cijene, korekcije, transakcije/idempotency | **Ništa od ovoga nije implementirano** — sve ostaje Phase 05, kako je eksplicitno traženo. |
| Ponašanje praznih polja/default vrijednosti/način spremanja | Nepromijenjeno — `quantities[id]`/`volumes[id]` ostaju `null` dok se ne unese vrijednost, `save()` poziva identičan `SaveInventory::execute()` poziv. |
| Tenant arhitektura / Policies / Gates / middleware / autentifikacija / korisničke uloge / šema baze / obračuni inventure / historijski podaci / pravila finansijske vidljivosti | Nedirnuto — potvrđeno `git diff --stat` (§10.4). |
| Owner/Employee pravo kreiranja inventure | Nepromijenjeno — oba i dalje mogu kreirati, ista `InventoryPolicy::create`. |
| Super Admin pristup tenant inventuri | I dalje blokiran — ista pre-postojeća `EnforcesTenantAccess::bootEnforcesTenantAccess()` provjera (`abort_unless($this->tenant?->teamId !== null, 403)`), potvrđeno testom. |

## 10. Rezultati testova i builda

### 10.1. Novi testovi (`tests/Feature/InventoryCreate/InventoryCreateRedesignTest.php`, 17 testova)

Render za Owner/Employee (stvaran HTTP GET), Super Admin blokiran, gost preusmjeren, tenant-scoping kataloga, odsustvo finansijskih podataka za oba uloge (HTML + snapshot), tačno jedan `@entangle` po artiklu (bez duplikata), `inputmode` hintovi prisutni, **sada vidljiva** validacijska greška za nevažeću količinu i volumen (prethodno nevidljiv nalaz, §7), očuvan save workflow (redirekcija, ispravni `team_id`/`created_by`/`quantity`), empty state kad nema artikala, **očuvanje historijskih podataka** — kreiranje nove inventure ne mijenja prethodno kreiranu inventuru niti njene stavke (eksplicitan regresijski test).

### 10.2. Postojeći testovi

`tests/Feature/Tenancy/InventoryAccessTest.php` (5 testova sa `Create::class`) i `tests/Feature/Tenancy/LivewireIsolationTest.php` (1 test) — **nijedan nije mijenjan**, svi prolaze bez izmjene.

### 10.3. Kompletan test paket, build, diff

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**238 passed, 0 failed, 6 skipped, 990 assertions** (221/927 prije ove faze + 17 novih testova). Identičnih 6 skip-ova. Svi testni upisi (Inventory/InventoryItem/Product/User) idu kroz izolovanu SQLite `:memory:` bazu (`tests/TestCase.php`), ništa prema stvarnoj MySQL bazi.

```
npm run build
```

Uspješan. `app-*.css` 83.85kB/gzip 13.98kB (blag porast), `app-*.js` nepromijenjen.

```
git diff --check
```

Čisto.

### 10.4. Potvrda odsustva izmjena van opsega

```
git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums app/Livewire/Inventory/Create.php app/Actions app/Models
```

Prazan izlaz — potvrđeno, nijedna linija izmijenjena u bilo kojem od ovih fajlova.

## 11. Poznati nedostaci

- **Nema automatizovane provjere stvarnog CSS layouta u browseru** (isti strukturni limit kao prethodne faze) — posebno responsive reflow na stvarnim uređajima i vizuelni izgled stepper kontrola na dodirnom ekranu. Vidi §12 za ručnu provjeru.
- **Flash success poruka ostaje mrtav kod** (§7/§8) — namjerno nije rješavano ovom fazom (dira Dashboard, van opsega), predlog rješenja dokumentovan, čeka zasebno odobrenje.
- **`getFilteredProductsProperty()`/`$category`/`$categories`/`increase()`/`decrease()`** u `Create.php` ostaju neiskorišteni vestigijalni kod (bili su takvi i prije ove faze) — nisu uklonjeni niti ožičeni u UI, jer bi oboje bila izmjena van opsega (uklanjanje = izmjena PHP fajla koji je eksplicitno zabranjen dirati; ožičavanje = nova funkcionalnost/filter, eksplicitno zabranjeno zadatkom "Ne implementiraj nove filtere ili pretragu"). Čisto informativna napomena za budući rad.

## 12. Otvorena poslovna pitanja za Phase 05 (dokumentovano, NE rješavano ovom fazom)

| Pitanje | Trenutno stanje | Gdje se rješava |
|---|---|---|
| Prethodno stanje na ekranu unosa | Ne postoji — `Create.php` ga ne učitava. Korisnik unosi "trenutno stanje" bez ikakvog referentnog prethodnog broja na ekranu (iako `SaveInventory` interno zna prethodnu vrijednost radi računanja `difference`). | Phase 05 ("Početno i prethodno stanje inventure"). |
| Draft/Final status | Ne postoji — svaka inventura se kreira kao gotov, završen zapis u jednom koraku ("Sačuvaj inventuru" = i kreiranje i "finalizacija" istovremeno). | Phase 05 ("Draft inventura — F-11"). |
| Idempotency / konkurentni upisi | `wire:loading.attr="disabled"` je samo UI-nivo zaštita od dvostrukog klika u istom browseru; ne štiti od dva paralelna zahtjeva (dva taba, dva uređaja). Poznat, već dokumentovan otvoren rizik iz Phase 01.5/01.6 (`PROJECT_STATUS.md` "Otvoreni sigurnosni rizici"). | Phase 05/09 (transakcije i idempotentnost). |
| Ulaz robe / otpis | Ne postoji — jedino "trenutno stanje" se unosi, bez razlikovanja uzroka promjene. | Phase 05 ("Ulaz robe", "Otpis i druge korekcije"). |
| Litraža/doziranje na ekranu unosa | `step="0.1"` ostaje grub korak za +/- dugmad (artikal sa `dose_size=0.03` ne može se precizno "doza po doza" povećavati preko stepper dugmadi — korisnik mora ručno utipkati tačnu vrijednost). Postojeće ponašanje, nepromijenjeno. | Phase 04 (F-09, već praćeno u `PHASE_01_8_8_2_PRODUCTS_REPORT.md` §7). |

Nijedno od gore navedenog nije implementirano u ovoj fazi — eksplicitno zabranjeno zadatkom ("Ne implementiraj navedene funkcionalnosti u ovoj fazi").

## 13. Instrukcije za ručnu browser provjeru

1. **Owner, desktop:** `/inventories/create` → provjeriti page-header opis (broj artikala + datum), kategorije (klik na header sekcije sakriva/prikazuje artikle, chevron rotira), stepper dugmad (+/-) i direktan unos u polje.
2. **Validacija:** ručno utipkati necjelobrojnu vrijednost (npr. "2.5") u polje komadnog artikla i kliknuti "Sačuvaj inventuru" — provjeriti da se sada pojavljuje crvena poruka ispod tog polja (prije ove faze, ništa se nije dešavalo vizuelno).
3. **Spremanje:** unijeti nekoliko količina i sačuvati — provjeriti redirekciju na Dashboard i da je inventura zaista kreirana (vidljiva u "Posljednje inventure").
4. **Employee:** `/inventories/create` → provjeriti da i zaposlenik može unijeti i sačuvati inventuru (ista dozvola kao prije).
5. **Prazan katalog:** (objekat bez artikala) → provjeriti empty state poruku umjesto prazne tabele.
6. **Mobilni prikaz (< 1024px):** provjeriti da se cijela stranica NE scrolla horizontalno, da su +/- dugmad i polje za unos dovoljno velika za prst, da se primarno dugme za spremanje vidi bez posebnog scrollanja, i da unos radi "jednom rukom" (dugmad dovoljno velika i blizu jedno drugom).
7. **Tastaturna navigacija:** Tab kroz stepper dugmad i polja — provjeriti logičan redoslijed (artikal po artikal, lijevo-desno unutar stepper-a).
8. **Super Admin:** `/inventories/create` → provjeriti da i dalje vraća 403 (nepromijenjeno).

Nakon vizuelnog pregleda, javiti povratnu informaciju prije nastavka na Phase 01.8.8.4 (Historija i detalji inventure).
