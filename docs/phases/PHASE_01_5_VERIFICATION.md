# Inventura App – Phase 01.5 – Business Authorization, Tenant Data Isolation & Livewire Security

**25.12.2026. · Implementirano i provjereno u izolovanom SQLite okruženju. Aktivacija na MySQL-u čeka Phase 01.6.**

Osnova su [specifikacija](../PROJECT_SPECIFICATION.md), [plan](PHASE_01_IMPLEMENTATION_PLAN.md), [pregled podataka](PHASE_01_LEGACY_DATA_REPORT.md) i provjere [01.1](PHASE_01_1_VERIFICATION.md)–[01.4](PHASE_01_4_VERIFICATION.md). Phase 01.4 je pregledana i prihvaćena (126 uspješnih, 0 neuspješnih, 6 preskočenih, 568 assertions).

## 1. Pregled prije implementacije

Pregledani su svi poslovni ekrani: `app/Livewire/Inventory/{Create,Dashboard,Date,Show}.php`, `app/Livewire/Products/Index.php`, njihovi Blade predlošci, `app/Models/{Product,Inventory,InventoryItem}.php`, `routes/web.php` i `routes/api.php`.

Nalazi:

- **Curenje nabavne cijene kroz Livewire snapshot, ne samo HTML.** `Dashboard.php` i `Show.php` drže pune `Product`/`InventoryItem` modele (uključujući `purchase_price`) kao **public** properties, koje se serijalizuju u `wire:snapshot` bez obzira na to šta Blade prikazuje. `Create.php` je isto učitavao pune `Product` modele iako `create.blade.php` uopće ne koristi cijene.
- **"Vrijednost inventure" u `show.blade.php` je zapravo vrijednost zaliha** (`količina × purchase_price`), što je po tabeli prava iz specifikacije 4.4 ovlaštenje koje Konobar **nema** ("Pregled vrijednosti zaliha": Vlasnik Da, Konobar "—"), različito od "finansijskog rezultata inventure" koji Konobar smije vidjeti (Da/Da). `Dashboard.php`-ove kartice "Vrijednost lagera" i "Manjak" su isto nabavno-cijenski bazirane (Vlasnik-only), dok je "Prodano danas" zasnovano na poznato nepouzdanoj formuli (svako smanjenje = prodaja, audit nalaz F-02).
- **Nema autorizacije po ulozi.** Bilo koji autentificirani član tima (Vlasnik ili Konobar) mogao je pozvati `Products\Index::save()` i kreirati/mijenjati artikal, suprotno specifikaciji (Konobar ne smije kreirati ni mijenjati artikle).
- **Teoretski IDOR kroz Livewire hidraciju.** Livewire-ov `EloquentCollectionSynth` rehidrira Eloquent kolekcije po ID-evima bez ponovne provjere pripadnosti timu. Manipulisan snapshot je teoretski mogao ubaciti ID proizvoda drugog objekta u `Create.php`-ov `$this->products` prije `save()`.
- **Nema serverske validacije niti transakcije** pri spremanju inventure (potvrđeno iz audita, F-05/F-06).

## 2. Granica integracije (zadržana iz Phase 01.4)

Phase 01.4 je uvela kontrolisanu granicu: `AccessControlServiceProvider` je registrovan **samo** u `tests/TestCase.php`, a `routes/web.php`/`routes/api.php` granaju ponašanje provjerom `app()->getProvider(AccessControlServiceProvider::class)`. Stvarna razvojna MySQL baza (sa poznatim konfliktom dvostrukog vlasništva korisnika 1, vidi [Legacy Data Report](PHASE_01_LEGACY_DATA_REPORT.md)) time ostaje potpuno nedotaknuta ovom i prethodnim fazama.

Phase 01.5 nastavlja isti obrazac na nivou Livewire komponenti. Novi `app/Livewire/Concerns/EnforcesTenantAccess.php` trait svaku od pet poslovnih komponenti grana na:

- **strict granu** — aktivna samo kad je `AccessControlServiceProvider` registrovan (danas isključivo u testovima): koristi `ResolveTenant`/`AccessRole`, poziva nove Policies, projektuje finansijske podatke po ulozi;
- **legacy granu** — identično ponašanje kao prije Phase 01.5, koristi postojeći `auth()->user()->currentTeam` pokazivač. Ovo je namjerno nepromijenjeno da se nova stroga autorizacija ne aktivira nad nekorigovanom MySQL bazom (korisnik 1 bi, uz strogu `ResolveTenant` provjeru, bio odbijen svuda zbog dvostrukog vlasništva).

Napomena: `User::currentTeam()` je u Phase 01.2 već predefinisan kao Eloquent relacija (ne Jetstream metoda), pa `RequireTenant::bindVenue()` preko `setRelation('currentTeam', $team)` transparentno ubrizgava provjereni tim u legacy kod kad je granica aktivna. Ovo rješava scoping sam po sebi (zato su postojeći upiti već bili ispravno skopirani u testovima i prije ove faze), ali **ne rješava** autorizaciju po ulozi ni curenje finansijskih podataka — to je fokus ove faze.

## 3. Implementirane Policies

| Policy | Abilities | Pravilo |
|---|---|---|
| `ProductPolicy` | `viewAny`, `view`, `create`, `update`, `viewPurchasePrice` | `viewAny`/`view`: Vlasnik i Konobar istog objekta. `create`/`update`/`viewPurchasePrice`: isključivo Vlasnik istog objekta. |
| `InventoryPolicy` | `viewAny`, `view`, `create`, `viewStockValuation` | `viewAny`/`view`/`create`: Vlasnik i Konobar istog objekta (oba smiju kreirati i pregledati). `viewStockValuation`: isključivo Vlasnik ("Pregled vrijednosti zaliha" iz specifikacije 4.4). |
| `InventoryItemPolicy` | `view`, `createFor` | `view`: viewer pripada istom objektu **i** stavka, proizvod i inventura dijele isti `team_id`. `createFor($inventoryTeamId, $productTeamId)`: proizvod i inventura moraju biti istog objekta kao viewer — dokumentovana/testirana direktno, nije ožičena u pisanje jer je `SaveInventory` namjerno tenancy-agnostic (vidi §6). |

Sva tri koriste identičan obrazac kao postojeći `TeamPolicy` (`app(ResolveTenant::class)->assignmentFor($user)`), uz jednu ispravku otkrivenu tokom izrade: naivni `assignment() !== null` bi propustio samostalnog Super Admina (čiji `assignmentFor()` vraća **ne-null** niz sa `teamId: null`), pa je helper eksplicitno isključio taj slučaj (`$assignment['teamId'] !== null`). Super Admin tako nikad ne dobija `viewAny`/`create`/`view` ni na jednoj od tri Policy, u skladu sa zahtjevom da nema automatski pristup poslovnim podacima.

**Matrica korisničkih prava realizovana u ovoj fazi:**

| Operacija | Vlasnik | Konobar | Super Admin |
|---|---|---|---|
| Pregled artikala i prodajnih cijena | Da | Da | Ne |
| Pregled nabavnih cijena | Da | **Ne** | Ne |
| Kreiranje/izmjena artikala | Da | **Ne** | Ne |
| Kreiranje inventure, unos, završavanje | Da | Da | Ne |
| Pregled historije inventura | Da | Da | Ne |
| Pregled vrijednosti zaliha | Da | **Ne** | Ne |
| Pregled finansijskog rezultata inventure | Da | Djelimično (vidi §5) | Ne |

## 4. Izolacija Eloquent upita

Svi upiti u sve četiri Inventory komponente i Products\Index koriste `$this->tenantTeamId()` (strict: `ResolveTenant`-ovu `TenantContext::teamId`; legacy: `currentTeam->id`) — nikad `team_id` iz requesta ili Livewire javnog polja. `team_id` pri kreiranju proizvoda/inventure dolazi isključivo iz `tenantTeamId()`, `created_by` isključivo iz `auth()->id()`/`$user->id`.

`App\Actions\Inventory\SaveInventory` (novo) ponovo učitava proizvode iz baze filtrirane po povjerenom `team_id` **unutar transakcije**, umjesto da vjeruje hidriranoj Livewire kolekciji — tako ID proizvoda drugog objekta ubačen u `quantities`/`volumes` niz jednostavno nikad ne uđe u `$products` i ne proizvodi nijedan red (testirano, §8).

`Show.php` razlikuje:

- **404** kad `inventory->team_id` ne odgovara potvrđenom objektu (tuđi zapis, bez otkrivanja postojanja);
- **403** rezervisan za nedozvoljenu operaciju unutar vlastitog objekta (trenutno se u praksi ne pojavljuje za `view`, jer oba korisnika smiju pregledati historiju; mehanizam je spreman za buduće uže sposobnosti).

Dodatna odbrambena provjera u `Show.php`: nakon učitavanja stavki, svaka čiji povezani `product->team_id` ne odgovara `inventory->team_id` se izbaci iz prikaza (štiti od korumpiranog/unakrsnog reda, ne samo od autorizacije na nivou zahtjeva).

Namjerno **nije** uveden globalni Eloquent scope (npr. `TeamScope`) — svaki upit eksplicitno filtrira po povjerenom `team_id`, kako buduće administrativne operacije, migracije ili artisan komande ne bi bile neprimjetno pogođene skrivenim globalnim filterom.

## 5. Zaštita finansijskih podataka

Za sve tri komponente koje su ranije izlagale nabavnu cijenu (`Dashboard`, `Show`, `Products\Index`), projekcija je sada eksplicitna na nivou SQL `select()` kolona — ne samo Blade uslov:

- `Create.php` više uopće ne učitava `purchase_price`/`sell_price` (nepotrebno za ovaj ekran, važi za obje uloge).
- `Dashboard.php` ima `$canViewFinancials` (strict: samo Vlasnik; legacy: uvijek `true`, nepromijenjeno). Kad je `false`: `$this->products` se učitava bez `purchase_price`/`sell_price` kolona, `stockValue`/`todayShortage` se ne računaju (ostaju `0`), `totalValue` je `null`, a `todaySales` (iako zasnovan na `sell_price`, ne na nabavnoj cijeni) je **svejedno sakriven** jer je njegova osnovna formula poznato nepouzdana (audit F-02: svako smanjenje stanja se tumači kao prodaja) i zadatak eksplicitno traži da se Konobaru ne prikazuje nepouzdan obračun kao prodajni rezultat.
- `Show.php` ima `$canViewStockValuation` (ista logika). Kad je `false`: `product` relacija se učitava bez `purchase_price`, "Vrijednost inventure" i kolona "Vrijednost" se ne prikazuju, zamijenjene napomenom da rezultat čeka Phase 05 metodologiju.
- `Products\Index.php` ima `$canViewPurchasePrice`/`$canManageProducts` (ista logika); kolona "Nabavna" i forma "Dodaj artikal" se renderuju samo za Vlasnika.

**Odstupanje od doslovnog teksta specifikacije (dokumentovano, u skladu sa uputstvom zadatka §5):** tabela 4.4 kaže Konobar smije vidjeti "finansijski rezultat inventure". Trenutni kod nema pouzdan, zaseban obračun tog rezultata — jedino što postoji je nabavno-cijenska valorizacija zaliha (eksplicitno Vlasnik-only po istoj tabeli) i formula prodaje/manjka sa poznatim greškama (F-01, F-02, F-09). Prikazivanje bilo kojeg od njih Konobaru kao "finansijski rezultat" bilo bi i kršenje prava pristupa nabavnim podacima i širenje poznato netačnog broja. Konobar zato privremeno vidi samo sigurne operativne podatke (naziv, prethodno/trenutno stanje, razlika) uz eksplicitnu napomenu da finansijski rezultat čeka Phase 05. Ovo nije promjena formule niti nova procjena — isključivo suzbijanje prikaza nepouzdanog/zabranjenog broja.

Verifikovano i automatizovanim testovima (ne samo vizuelno): `json_encode($component->snapshot)` ne sadrži ni sirovu vrijednost nabavne cijene ni ključ `purchase_price` kad je uloga Konobar.

## 6. Sigurnost upisa inventure — `SaveInventory`

`app/Actions/Inventory/SaveInventory.php` je namjerno **tenancy-agnostic** — ne poziva `ResolveTenant` ni `Gate` sam po sebi, nego vjeruje `team_id`-u koji je pozivalac (Livewire komponenta) već dokazao kroz `tenantTeamId()`. Uloga-autorizacija (smije li ovaj korisnik uopće kreirati inventuru) ostaje na komponenti kroz `authorizeTenant('create', Inventory::class)`, koja je strict-only. Ovo razdvajanje je svjesna odluka: da je `SaveInventory` sam pozivao `ResolveTenant`/`Gate::authorize`, isti bi kod pao za stvarnog korisnika 1 na nekorigovanoj MySQL bazi (dvostruko vlasništvo → `ResolveTenant` vraća `null` → odbijanje), što bi prekršilo zahtjev iz §9 da se nova stroga autorizacija ne aktivira nad nekorigovanim podacima.

Unutar `DB::transaction()`:

1. Proizvodi se ponovo učitavaju filtrirani po `team_id` (ne po onome što je stiglo u `quantities`/`volumes`).
2. Svaki red se gradi i **validira prije ijednog upisa** (`validatedQuantity`/`validatedVolume`): necjelobrojne ili negativne količine, ne-numeričke ili negativne zapremine bacaju `ValidationException` — Livewire-ov ugrađeni `SupportValidation` hook hvata ovaj izuzetak isto kao da je došao iz `$this->validate()`, postavlja error bag i **zaustavlja upis prije nego što bilo šta dotakne bazu** (red se gradi u PHP nizu, ne upisuje se dok petlja ne prođe kroz sve proizvode).
3. Tek nakon što su svi redovi validirani, kreiraju se `Inventory` pa `InventoryItem` redovi. Bilo koji izuzetak (validacijski ili drugi) unutar `DB::transaction()` poništava cijelu operaciju — nijedan djelomičan dokument ne ostaje.
4. Defanzivna provjera `$product->team_id !== $teamId` (nikad se ne bi trebala desiti jer je upit već filtriran, ali čuva namjeru ako se upit ikad promijeni).

Formule razlika (`previous - current`), tumačenje praznog polja (preuzima prethodno stanje) i volumetrijski obračun su **nepromijenjeni** — identični izvornom `Create.php::save()`. Jedino odstupanje: `volume_difference` se sada eksplicitno zaokružuje na 3 decimale (`round(..., 3)`) radi usklađenosti sa `DECIMAL(10,3)` kolonom i da se izbjegne plutajući zapis bez decimalne preciznosti; matematička vrijednost je identična.

**Preostali rizik konkurentnosti:** `SaveInventory` ne zaključava red "posljednje inventure" niti sprečava da dva paralelna zahtjeva za isti objekat istovremeno pročitaju istu "prethodnu" inventuru i naprave dvije nezavisne nove. SQLite ne dokazuje MySQL zaključavanje; ovo ostaje otvoreno za Phase 01.6/buduću fazu (razmotriti `lockForUpdate()` na posljednjoj inventuri objekta ili jedinstveno ograničenje po objektu+datumu).

## 7. Zaštita Livewire komponenti

`EnforcesTenantAccess::bootEnforcesTenantAccess()` je imenovan po Livewire-ovoj konvenciji `boot{TraitBasename}` (`SupportLifecycleHooks::callTraitHook`), što znači da se **automatski poziva na svakom mount-u i svakom naknadnom hydrate-u** (ne samo pri prvom učitavanju) — bez ikakve izmjene u samim komponentama osim `use EnforcesTenantAccess;`. U strict grani ponovo poziva `ResolveTenant::resolve()` iz baze (ne iz keša), odbija ako `teamId` nije prisutan.

Ovo se nadovezuje na, ne zamjenjuje, postojeći `RequireTenant::protectLivewire()` iz Phase 01.4 (globalni `Livewire::listen('mount'/'dehydrate'/'hydrate', ...)` za `App\Livewire\Inventory\*` i `App\Livewire\Products\*`), koji već upoređuje `[userId, teamId, role]` memo između dehydrate i hydrate i odbija zastarjelu formu kad se bilo šta promijeni (uklonjeno članstvo, promjena objekta, deaktivacija, obavezna promjena lozinke). Phase 01.5 dodaje sloj koji taj mehanizam nije pokrivao: **autorizaciju po konkretnoj akciji/sposobnosti** (`authorizeTenant()` poziva Policy prije svakog upisa i prije renderovanja osjetljivih podataka), ne samo konzistentnost identiteta.

Testirano (vidi §8): naknadni zahtjev nakon uklanjanja članstva, promjene objekta, deaktivacije ili postavljanja obavezne promjene lozinke vraća 403 i ne upisuje ništa — za `Products\Index` (već pokriveno u 01.4) **i sad dodatno za `Inventory\Create` i `Inventory\Dashboard`**.

## 8. Kreirani i izmijenjeni fajlovi

**Kreirano**

- `app/Policies/{ProductPolicy,InventoryPolicy,InventoryItemPolicy}.php`
- `app/Livewire/Concerns/EnforcesTenantAccess.php`
- `app/Actions/Inventory/SaveInventory.php`
- `tests/Feature/Tenancy/{ProductAccessTest,InventoryAccessTest,LivewireIsolationTest}.php`
- `docs/phases/PHASE_01_5_VERIFICATION.md` (ovaj dokument)

**Izmijenjeno**

- `app/Livewire/Inventory/{Create,Dashboard,Date,Show}.php`, `app/Livewire/Products/Index.php`
- `resources/views/livewire/inventory/{dashboard,show}.blade.php`, `resources/views/livewire/products/index.blade.php`

Nijedna migracija, model (`Product`/`Inventory`/`InventoryItem`), ruta, Provider ni `.env` nije mijenjan u ovoj fazi.

## 9. Rezultati automatizovanih testova

Prije testova potvrđeni su `testing`, isključivo `sqlite`, `:memory:` i `main` bez datoteke (ista zaštita iz 01.1, nepromijenjena). Pokrenut je kompletan paket `php vendor/bin/pest --colors=never --compact --display-skipped`.

| Paket | Uspješni | Neuspješni | Preskočeni | Assertions |
|---|---:|---:|---:|---:|
| Početni 01.4 | 126 | 0 | 6 | 568 |
| Završni 01.5 | 158 | 0 | 6 | 676 |

Dodano je 32 novih slučajeva kroz tri nove datoteke, pokrivajući sve kategorije iz plana testiranja:

- **Tenant isolation**: Owner/Employee objekta A ne vide podatke B (produkti, dashboard, historija), direktan URL tuđe inventure → 404, ubačen ID tuđeg proizvoda u formu inventure ne proizvodi nijedan red, prethodna inventura je skopirana na isti objekat, korumpiran unakrsni red (proizvod prebačen u drugi objekat) se ne prikazuje.
- **Role authorization**: Vlasnik kreira artikle, Konobar ne može (403, baza nepromijenjena), `ProductPolicy`/`InventoryPolicy` direktno testirane za sve tri uloge uključujući samostalnog Super Admina, obje uloge kreiraju inventuru i pregledaju historiju.
- **Sensitive data**: nabavna cijena odsutna iz HTML-a i iz `wire:snapshot`-a za Konobara na sve tri dotične komponente; i dalje prisutna za Vlasnika.
- **Write security**: necjelobrojne/negativne količine i negativni volumeni se odbijaju bez upisa, jedan nevažeći proizvod u seriji poništava cijeli dokument (nula redova, ne djelimičan upis), zastarjela forma (uklonjeno članstvo, promjena objekta, deaktivacija, obavezna promjena lozinke) se odbija i za `Create` i za `Dashboard`.

Dva propusta otkrivena tokom pisanja testova bila su greške u samim testovima, ne u implementaciji: (1) `Show.blade.php` nikad ne ispisuje sirovu `purchase_price`, samo izračunatu vrijednost — test je ispravljen da provjerava izračunati iznos; (2) `Products\Index` ima vlastito prazno `purchase_price` polje za formu "Dodaj artikal", pa provjera da ključ `purchase_price` nikad ne postoji u snapshotu nije smislena na toj komponenti — provjerava se samo stvarna tajna vrijednost.

Ručni testovi u browseru i MySQL konkurentnost nisu provedeni (izvan opsega ove faze, vidi §6 i §11).

## 10. Odstupanja od plana

- `InventoryItemPolicy::createFor` je implementirana i direktno testirana (Policy-level), ali **nije ožičena** u `SaveInventory` — namjerna odluka opisana u §6 da bi se izbjegla zavisnost pisanja inventure od `ResolveTenant`-a na nekorigovanoj bazi. Isti integritet (proizvod i inventura dijele objekat) postiže se strukturno, kroz filtriranje po `team_id` prije upisa.
- `volume_difference` se sada eksplicitno zaokružuje na 3 decimale (vidi §6) — kozmetička/preciznosna izmjena, ne promjena formule.
- `Date.php` dobija `->with('user')` eager load (uklanja postojeći N+1 iz audita, poglavlje 16.2) kao sporedan, sigurnosno-neutralan dodatak dok je fajl već dotican radi autorizacije; nije traženo direktno u zadatku ali je trivijalno i bez rizika.
- 404-vs-403 razlika za `Inventory\Show` implementirana je i za strict i za legacy granu (sama provjera podudaranja `team_id` ne zavisi od `ResolveTenant`-a, pa je bezbjedno primijeniti je univerzalno) — jedino ovdje legacy ponašanje nije ostalo bit-za-bit identično (ranije je vraćalo 403 za tuđu inventuru, sada 404). Procijenjeno je da ova promjena ne krši granicu integracije iz §9 jer ne uvodi nikakvu novu zavisnost od `ResolveTenant`-a niti mijenja KOJI pristup je dozvoljen — mijenja samo HTTP status kôd kojim se odbijanje javlja, u skladu sa eksplicitnim zahtjevom zadatka ("Pristup zapisu drugog objekta treba vratiti 404").

## 11. Preostali rizici

- **Konkurentno spremanje inventure nije zaključano** (vidi §6) — dva paralelna zahtjeva za isti objekat mogu nezavisno pročitati istu "prethodnu" inventuru. Nije testirano na MySQL-u (SQLite ne dokazuje zaključavanje).
- **Finansijski rezultat inventure za Konobara je privremeno nedostupan**, ne implementiran prema konačnoj metodologiji — čeka Phase 05 (vidi §5). Ovo je svjesno suženje prikaza, ne rješenje osnovnog pitanja.
- **Legacy grana svih pet komponenti ostaje bez stroge autorizacije** sve dok se `AccessControlServiceProvider` stvarno ne registruje (Phase 01.6) — do tada, na stvarnoj razvojnoj MySQL bazi, bilo koji autentificirani član tima i dalje može kreirati/mijenjati artikle i inventure bez provjere uloge (identično ponašanju prije ove faze; namjerno, vidi §2).
- **`InventoryItemPolicy::createFor` nije iskorištena u produkcijskom kodu**, samo testirana direktno — ako buduća faza doda drugi put pisanja stavki (npr. ispravke/korekcije), tu Policy treba eksplicitno pozvati ili ponovo validirati ekvivalentnu provjeru.

## 12. Funkcionalnosti odgođene za kasnije faze

Arhiviranje artikala, Draft/Final životni ciklus, ulazi/otpisi, korekcije zaključenih inventura, Super Admin panel, upravljanje zaposlenicima, pretplate i konačna metodologija finansijskog obračuna — sve ostaje van opsega ove faze, kako je i traženo.

## 13. Precizni preduvjeti za Phase 01.6

1. Odobriti i provesti postupak za dvostruko vlasništvo korisnika 1 (objekat "Kafe Ramiz" vs "Test kafe") prema [Legacy Data Report](PHASE_01_LEGACY_DATA_REPORT.md) §6, uz prethodno potvrđen backup i probni oporavak.
2. Tek nakon toga primijeniti `database/migrations/2026_12_25_010200_add_access_flags_to_users.php` na stvarnoj bazi i postaviti `UNIQUE(teams.user_id)`/ostala ograničenja iz plana poglavlja 3.3 i 7 (01.6).
3. Registrovati `AccessControlServiceProvider` u `bootstrap/providers.php` (stvarno, ne samo u `tests/TestCase.php`), ukloniti `else`-granu u `routes/web.php`/`routes/api.php` koja danas pokriva neregistrovan provider, i ukloniti legacy granu iz `EnforcesTenantAccess` i svih pet komponenti — sve nakon što je prethodna tačka potvrđena na čistim podacima.
4. Obnoviti cache konfiguracije i ruta, poništiti naslijeđene sesije i remember tokene.
5. Ručno provjeriti prijavu, 2FA, odjavu i sva tri poslovna ekrana (Dashboard, Products, Create, Date, Show) u browseru za Vlasnika i Konobara prije otvaranja pristupa na nekorigovanim podacima.
6. Razmotriti zaključavanje "posljednje inventure" u `SaveInventory` (vidi §11) prije produkcijskog opterećenja sa konkurentnim korisnicima.
