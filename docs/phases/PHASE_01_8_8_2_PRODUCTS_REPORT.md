# Inventura App – Phase 01.8.8.2 – Products Page Redesign

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, autentifikaciju, korisničke uloge, šemu baze, model artikla, poslovnu logiku niti pravila vidljivosti finansijskih podataka — potvrđeno u §4 i §8.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md) §4.3, §4.4, [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.8.2, Phase 04), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-031 (i D-023/D-030 na koje se nadovezuje), [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §12, [PHASE_01_8_8_1_DASHBOARD_REPORT.md](PHASE_01_8_8_1_DASHBOARD_REPORT.md), [analiza.md](../analiza.md) F-06/F-09/F-16. Figma referenca (vizuelna, ne implementaciona): https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298.

## 0. Sažetak

`/products` je redizajniran na isti "Clean SaaS" standard kao Dashboard (Phase 01.8.8.1), koristeći isključivo postojeće `ui/*` komponente i tokene. **`app/Livewire/Products/Index.php` nije promijenjen ni u jednom retku** — ista `wire:model` svojstva, validacija, `save()`, autorizacija i upiti; redizajniran je isključivo `resources/views/livewire/products/index.blade.php`. Forma za dodavanje artikla je vizuelno grupisana u četiri cjeline koje prate stvarna postojeća polja modela, bez uvođenja modala (forma ga nikad nije koristila). Tabela kataloga koristi `ui.data.badge` za jedinicu mjere i dosljedno desno poravnanje numeričkih kolona, bez ijednog izmišljenog statusa. Dodano je 17 novih automatizovanih testova; svih 5 postojećih testova u `ProductAccessTest.php` prolazi bez izmjene (221/0/6/927 ukupno, bez regresije). Otvorena pitanja o modelu artikla su dokumentovana za Phase 04/05 (§7), ne rješavana. Nema novih dependency-ja, migracija, izmjena baze ili `.env`.

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| `app/Livewire/Products/Index.php` | Svojstva: `unit_type` (default `'piece'`), `package_volume`, `dose_size`, `doses_per_package`, `name`, `purchase_price`, `sell_price`, `category`, `search`. `save()` validira samo `name` kao `required`, računa `doses_per_package = floor(package_volume / dose_size)` kad su oba prisutna, autorizuje `create` prije upisa. `render()` autorizuje `viewAny`, bira kolone po `canViewPurchasePrice = isOwner()`, paginira 20/stranica, pretraga `where('name', 'like', ...)`. |
| Stara forma | Uvijek inline vidljiva Owneru (`@if($canManageProducts)`), **bez modala** — potvrđeno čitanjem postojećeg view-a prije izmjene, pa zadatak #3 ("koristi odgovarajuće overlay komponente, ako forma već koristi modal") ovdje ne primjenjuje — nijedan overlay nije uveden. |
| `Product` model | `team_id, name, unit_type, package_volume, dose_size, doses_per_package, purchase_price, sell_price, category` — nema `active`/`archived_at`/predefinisane liste kategorija. Potvrđeno prije pisanja koda (migracije pregledane) da nijedno od ovoga ne postoji — osnova za §7 i za izbjegavanje izmišljenih statusa. |
| `ProductPolicy` | `viewAny` (Owner+Employee sa validnim assignment-om), `view`, `create`/`update`/`viewPurchasePrice` (Owner-only). Nedirnuto ovom fazom. |
| `PROJECT_SPECIFICATION.md` §4.3/§4.4 | "Konobar pregleda artikle i prodajne cijene... Nema pristup nabavnim cijenama." — potvrđeno prije dizajna tabele (prodajna cijena vidljiva objema ulogama, nabavna samo Owneru, nepromijenjeno). |
| `docs/analiza.md` F-06/F-09/F-16 | Nedostaje serverska validacija vrijednosti (F-06), obračun litara zanemaruje zapreminu/dozu kao jedinstvenu formulu (F-09), nema uređivanja/arhiviranja (F-16) — svi već poznati, dodijeljeni Phase 04, potvrđeno da i dalje važe nakon ove faze (§7). |
| Postojeći testovi (`ProductAccessTest.php`) | 5 testova: Owner view+create+tenant-scoping, Employee view+blocked-create, purchase_price sakrivena od Employee (HTML+snapshot), purchase_price vidljiva Owneru, Policy abilities direktno, search tenant-scoped. Provjereni prije izmjene da bi se znalo tačno šta ne smije pući. |

## 2. Implementirane izmjene — pregled fajlova

```
resources/views/livewire/products/index.blade.php   IZMIJENJEN — kompletno redizajniran
tests/Feature/Products/ProductsRedesignTest.php      NOV — 17 testova
docs/phases/PHASE_01_8_8_2_PRODUCTS_REPORT.md         NOV — ovaj izvještaj
```

`app/Livewire/Products/Index.php`, `app/Models/Product.php`, `app/Policies/ProductPolicy.php`, sve migracije — **nedirnuto**, potvrđeno `git diff --stat` (§8.4).

## 3. Page Layout i Page Header

- Isti vizuelni standard kao Dashboard: `font-ui`/Inter, semantički tokeni (`bg-surface`, `border-line`, `text-muted`/`text-ink`), `x-ui.layout.page-header`, bez nove `max-width` vrijednosti (sadržaj koristi puni prostor shell-a, isto kao Dashboard).
- Naslov "Artikli", kratak opis ("Katalog artikala vašeg objekta — jedinice mjere, pakovanja i cijene.").
- Postojeća akcija dodavanja artikla, vidljiva **samo kad je dozvoljena** (`$canManageProducts`, nepromijenjen izvor istine) — `<x-ui.button variant="primary" href="#dodaj-artikal">`. Pošto forma nikad nije bila modal, dugme je anchor-skok do iste, uvijek-vidljive forme ispod — ne nov toggle/modal (vidi `DECISION_LOG.md` D-031).
- Uklonjeno: `font-oswald` (nije postojao na ovoj stranici — potvrđeno), proizvoljne boje (`bg-green-600`), stare sjene, `max-w-4xl` wrapper.

## 4. Products Table

| Stara kolona | Nova prezentacija | Napomena |
|---|---|---|
| Naziv | `ui.data.table-cell` (font-medium) | Nepromijenjen izvor podataka. |
| Kategorija | `ui.data.table-cell` (muted), `—` ako null | Slobodan tekst, nepromijenjeno. |
| Jedinica | `ui.data.badge variant="neutral"`, "Komad"/"Litar" | **Čisto prikazna transliteracija** postojeće `unit_type` vrijednosti — forma za unos već koristi iste bosanske nazive u `<option>` (nije nov atribut, vidi D-031 tačka 3). |
| Doze | Desno poravnato (`text-right`), `—` ako null | Nepromijenjen izvor (`doses_per_package`). |
| Nabavna (samo `canViewPurchasePrice`) | Desno poravnato, `number_format(...,2).' KM'`, `—` ako null | Ista uslovna vidljivost kao prije (kolona se uopšte ne selektuje iz baze za Employee, ne samo sakriva u Blade-u — nepromijenjeno u `Index.php`). |
| Prodajna | Desno poravnato, font-medium, `number_format(...,2).' KM'`, `—` ako null | Vidljiva objema ulogama, nepromijenjeno. |

- **Nije dodat nijedan izmišljen atribut** — provjereno da su sve prikazane kolone tačno one koje `Index.php::render()` već selektuje.
- **Nije prikazan nikakav status bedž** (npr. "Aktivan") — `Product` model nema takvo polje (§1), potvrđeno testom (§8).
- **Numeričko poravnanje** dosljedno desno (Doze/Nabavna/Prodajna), tekstualne kolone lijevo — primijenjeno kroz `class="text-right"` na `ui.data.table-header`/`table-cell` parovima.
- **Paginacija i pretraga zadržane bez izmjene** — `{{ $products->links() }}` nepromijenjen poziv; pretraga i dalje `wire:model.live.debounce.300ms="search"` na istom svojstvu, restilizovana (ikona, clear dugme) ali funkcionalno identična. Nijedan nov filter nije dodan.

## 5. Existing Product Form

Vizuelno grupisano u četiri cjeline, **tačno prema stvarnim postojećim poljima** (nijedna izmišljena grupa):

| Grupa | Polja |
|---|---|
| Osnovni podaci | `name` (required), `category` |
| Jedinica mjere | `unit_type` (select: Komad/Boca-Litar) |
| Pakovanje i doziranje | `package_volume`, `dose_size` (sa help-text da se `doses_per_package` računa automatski pri spremanju) |
| Cijene | `purchase_price`, `sell_price` |

- `ui.forms.label` (sa `for=`/`required`), `ui.forms.input`/`select` (sa `id=` koji se poklapa sa `for=` — tastaturna/screen-reader navigacija, §6), `ui.forms.error` (za `name`, jedino validirano polje), `ui.forms.help-text` (za `category`, `package_volume`, `dose_size`).
- **Zadržano bez izmjene:** svi `wire:model` bindinzi (`name`, `category`, `unit_type`, `package_volume`, `dose_size`, `purchase_price`, `sell_price`), validacija (`'name' => 'required'`), `doses_per_package` auto-izračun u `save()`, "Save" akcija (`wire:click="save"`), autorizacija (`authorizeTenant('create', ...)` u `save()`, `$canManageProducts` u Blade-u), error handling (`$errors` bag, nepromijenjen mehanizam).
- **Nema conditional fields izmjene** — `package_volume`/`dose_size` su i prije bili uvijek vidljivi bez obzira na `unit_type` (provjereno, §1); ostaju tako — uvođenje uslovnog prikaza bi bila nova funkcionalnost, izvan opsega.
- **Nema overlay/modal** — forma ostaje inline, kao i prije.
- **Loading state:** "Sačuvaj" dugme dobija `wire:loading.attr="disabled" wire:target="save"` (isti obrazac kao svugdje drugo u projektu, npr. `ui.overlays.confirmation-dialog`).

## 6. Role-Based Visibility (§4 zadatka)

| Uloga | Ponašanje | Nepromijenjeno od |
|---|---|---|
| Owner | Vidi formu za dodavanje, nabavne i prodajne cijene u tabeli. | `$canManageProducts`/`$canViewPurchasePrice` iz `Index.php`, oba `isOwner()`. |
| Employee | Vidi katalog i prodajne cijene, **ne vidi** formu niti nabavnu cijenu. Pokušaj poziva `save()` direktno (zaobilazeći UI) i dalje dobija 403. | `ProductPolicy::create`/`viewPurchasePrice`, `$this->authorizeTenant('create', ...)` u `save()` — nedirnuto. |
| Super Admin | Nema pristup tenant katalogu — `EnforcesTenantAccess::bootEnforcesTenantAccess()` (`abort_unless($this->tenant?->teamId !== null, 403)`) blokira prije nego `Index` uopšte mount-uje. | Pre-postojeća provjera, ista kao za Dashboard (01.8.8.1). |

**Policies/Gates nisu mijenjani** — potvrđeno `git diff --stat app/Policies` prazno (§8.4).

### 6.1. Provjera odsustva `purchase_price` curenja (§4 zadatka, detaljno)

| Kanal | Provjera | Rezultat |
|---|---|---|
| HTML | `assertDontSee('13.37')` (test vrijednost nabavne cijene) na realnom HTTP GET za Employee | Odsutna. |
| Livewire snapshot | `json_encode($component->snapshot)` ne sadrži test vrijednost | Odsutna. |
| Hidden input | `assertDontSee('value="13.37"', false)` na sirovom HTML odgovoru | Odsutan. |
| JavaScript podaci | Nema `@json`/`wire:init` ni bilo kakvog JS bloka koji prenosi podatke o artiklima na ovoj stranici — potvrđeno pregledom novog view-a. | N/A — ne postoji takav kanal na ovoj stranici. |
| Modal sadržaj | Nema modala na ovoj stranici (§5) — nema modal kanala za curenje. | N/A. |
| Agregirane vrijednosti | Ova stranica ne računa nikakav agregat preko `purchase_price` (za razliku od Dashboard-ove "Vrijednost zaliha") — nema šta agregirati/procuriti. | N/A. |

## 7. Otvorena pitanja za Phase 04/05 (dokumentovano, NE rješavano ovom fazom)

| Oblast | Nalaz | Gdje se rješava |
|---|---|---|
| Model artikla | Nema statusa (`active`/`archived`) — svaki artikal se tretira kao trajno "aktivan"; nema arhiviranja, samo trajno postojanje. | Phase 04 (već u opsegu, "Arhiviranje artikla"). |
| Kategorije | Slobodan tekst (`category` varchar), bez predefinisane liste/tabele — korisnik može unijeti bilo šta, uključujući prazninu ili duplikate sa različitim pisanjem iste kategorije. | Phase 04 ("Kategorije artikala") — već otvoreno poslovno pitanje "da li su kategorije fiksne ili korisnički definisane" (`PROJECT_ROADMAP.md`). |
| Litraža/doziranje | `doses_per_package = floor(package_volume / dose_size)` — cjelobrojno zaokruživanje bez ostatka; dva polja su uvijek vidljiva bez obzira na `unit_type` (čak i za artikle na komad), bez validacije da li su smislena za taj tip jedinice. Audit F-09 ("Obračun litara zanemaruje zapreminu i dozu"). | Phase 04 ("Pakovanja, zapremine i doze (ispravka F-09)"). |
| Nabavne/prodajne cijene | Mogu biti `null`/prazne bez ikakve validacije (prikazano kao "—"); nema provjere da li je cijena pozitivna, da li je nabavna manja od prodajne, itd. | Phase 04 ("Nabavne i prodajne cijene — upravljanje"), Phase 05/06 (stvarni finansijski obračuni). |
| Validacija | Jedino `name` je `required` — nema validacije tipa/raspona za `package_volume`, `dose_size`, `purchase_price`, `sell_price` (mogu biti negativni, neracionalno veliki, itd., bez greške). Audit F-06. | Phase 04 ("Validacija i testiranje — ispravka F-06"). |
| Arhiviranje | Ne postoji — svaki kreiran artikal je trajan i uvijek se prikazuje u katalogu i formama inventure, zauvijek. | Phase 04. |

Nijedno od gore navedenog nije samostalno riješeno u ovoj fazi — eksplicitno zabranjeno zadatkom ("Nemoj ih samostalno rješavati u ovoj fazi"). Sve stavke su već djelimično predviđene u `PROJECT_ROADMAP.md` Phase 04 opisu; ovaj izvještaj samo potvrđuje da i dalje tačno važe nakon redizajna (nijedna nije slučajno riješena niti pogoršana).

## 8. Sigurnosna provjera i rezultati testova

### 8.1. Sigurnosna provjera

Identičan obrazac kao `PHASE_01_8_8_1_DASHBOARD_REPORT.md` §7 — nedirnuto: tenant arhitektura, Policies, Gates, middleware, autentifikacija, korisničke uloge, šema baze, model artikla, poslovna logika, historijski podaci, pravila finansijske vidljivosti. Navigacija (page-header dugme) je isključivo prikazna — ne odlučuje ništa, `save()` i dalje nezavisno autorizuje svaki upis.

### 8.2. Novi testovi (`tests/Feature/Products/ProductsRedesignTest.php`, 17 testova)

Render za Owner/Employee (stvaran HTTP GET), Super Admin blokiran, gost preusmjeren, tenant-scoping kataloga, odsustvo `purchase_price` kroz HTML/snapshot/hidden input (§6.1), vidljivost Owneru uz provjeru desnog poravnanja, očuvana `required` validacija kroz `ui.forms.error`, očuvano kreiranje artikla (uključujući `doses_per_package` izračun), očuvano blokiranje Employee kreiranja na nivou Livewire akcije, empty state (oba uloge), empty state specifičan za pretragu bez rezultata, očuvana tenant-scoped pretraga, odsustvo izmišljenog statusa ("Aktivan"/"Status").

### 8.3. Postojeći testovi

`tests/Feature/Tenancy/ProductAccessTest.php` (5 testova) — **nijedan nije mijenjan**, svih 5 prolazi bez izmjene, dokaz da redizajn nije promijenio ponašanje.

### 8.4. Kompletan test paket, build, diff

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**221 passed, 0 failed, 6 skipped, 927 assertions** (204/880 prije ove faze + 17 novih testova). Identičnih 6 skip-ova.

```
npm run build
```

Uspješan. `app-*.css` 83.32kB/gzip 13.86kB (blag porast), `app-*.js` nepromijenjen.

```
git diff --check
```

Čisto.

```
git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums app/Livewire/Products/Index.php app/Models
```

Prazan izlaz — potvrđeno, nijedna linija izmijenjena u bilo kojem od ovih fajlova.

## 9. Poznati nedostaci

- **Nema automatizovane provjere stvarnog CSS layouta u browseru** (isti strukturni limit kao prethodne faze) — posebno responsive ponašanje forme/tabele na stvarnim uređajima. Vidi §10 za ručnu provjeru.
- **Pagination kontrole** (`$products->links()`) koriste Laravel-ov podrazumijevani Tailwind paginator view, nisu zasebno restilizovane na nove tokene (zadatak nije tražio redizajn paginacije, samo da se zadrži — ispunjeno; estetski blaga neusklađenost sa ostatkom novog dizajna je prihvaćena, ne greška).
- **Dupli border efekat** (`ui.data.card` oko `ui.data.table`, oba sa vlastitim `border`) — isti, već prihvaćen obrazac iz Dashboard-a (01.8.8.1), zadržan radi vizuelne dosljednosti između stranica, ne nov problem.

## 10. Instrukcije za ručnu browser provjeru

1. **Owner, desktop:** `/products` → provjeriti page-header "Artikli" + "Dodaj artikal" dugme (klik vodi/skroluje do forme ispod). Provjeriti da forma ima 4 jasno odvojene cjeline (Osnovni podaci/Jedinica mjere/Pakovanje i doziranje/Cijene). Popuniti i sačuvati novi artikal — provjeriti da se odmah pojavljuje u tabeli ispod.
2. **Validacija:** pokušati sačuvati bez naziva — provjeriti crvenu poruku ispod polja "Naziv artikla".
3. **Employee:** `/products` → provjeriti da forma za dodavanje NIJE vidljiva, kolona "Nabavna" nije prisutna, "Prodajna" jeste.
4. **Pretraga:** otkucati dio naziva postojećeg artikla → provjeriti live filtriranje (debounce), X dugme za brisanje pretrage, i poruku "Nema rezultata" za nepostojeći pojam.
5. **Prazan katalog:** (novi/prazan objekat) → provjeriti empty state poruku i, za Ownera, dugme koje vodi na formu.
6. **Mobilni prikaz (< 1024px):** provjeriti da se tabela horizontalno scrolla UNUTAR svog okvira (ne cijela stranica), forma polja padaju u jednu kolonu, dugmad ostaju lako dodirljiva.
7. **Tastaturna navigacija:** Tab kroz formu — fokus treba ići logičnim redoslijedom kroz polja; klik na labelu treba fokusirati odgovarajuće polje (npr. klik na "Naziv artikla" fokusira input).
8. **Super Admin:** `/products` → provjeriti da i dalje vraća 403 (nepromijenjeno).

Nakon vizuelnog pregleda, javiti povratnu informaciju prije nastavka na Phase 01.8.8.3 (Nova inventura).
