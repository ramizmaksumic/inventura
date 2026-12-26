# Inventura App – Phase 01.6 – Legacy Data Resolution, DB Constraints & Strict Activation

**25.12.2026. · Izvršeno na realnoj MySQL bazi uz prethodni backup i testiranje na jednokratnoj kopiji. Phase 01.5 je pregledana i prihvaćena (158 uspješnih, 0 neuspješnih, 6 preskočenih, 676 assertions).**

Osnova su [specifikacija](../PROJECT_SPECIFICATION.md), [plan](PHASE_01_IMPLEMENTATION_PLAN.md), [pregled podataka](PHASE_01_LEGACY_DATA_REPORT.md) i sve prethodne verifikacije 01.1–01.5.

## 1. Poslovne odluke (korisnik, prije implementacije)

| Pitanje | Odluka |
|---|---|
| Objekat "Kafe Ramiz" (prazan, user_id=1) | Obrisati. Korisnik 1 zadržava samo "Test kafe". |
| Objekat "Irma's Team" (prazan, user_id=2) | Obrisati — test artefakt. |
| Prvi Super Admin | Nov, zaseban nalog: info@reunionagencija.com, lozinka zadana od korisnika, must_change_password=true. |
| Stara pozivnica na "Test kafe" (role admin) | Obrisati. |

Napomena: stara pozivnica je bila upućena na isti email (info@reunionagencija.com) koji je potom dodijeljen novom Super Admin nalogu — koincidencija bez tehničkog uticaja, zapisana radi transparentnosti.

## 2. Redoslijed izvršenja na stvarnoj bazi

Bash alat je auto-mode klasifikatorom blokiran za direktne akcije (čitanje i pisanje) nad bazom `inventura` (kategorije "Production Reads" i "Production Deploy"). Korisnik je svaku komandu pokrenuo sam putem `!` prefiksa u svojoj sesiji; izlaz se vraćao u razgovor radi verifikacije.

1. **Svjež backup** — `mysqldump` prije bilo kakve izmjene: `C:\Users\PC\Desktop\inventura_backup_phase016_pre_2026-12-25.sql` (44.500 bajtova, 16 tabela, provjeren lokalno).
2. **Re-verifikacija stanja** (read-only, lokalno iz backup fajla gdje je direktan upit bio blokiran) — potvrđeno da se stanje nije promijenilo od [Legacy Data Report](PHASE_01_LEGACY_DATA_REPORT.md): 2 users, 3 teams, 0 team_user, 1 invitation, 8 products, 76 inventories, 230 inventory_items. Iz lokalnog backupa potvrđeno da je od 15 migracija izvršeno tačno 14 (sve osim `2026_12_25_010200_add_access_flags_to_users`), pa je `php artisan migrate --force` bio bezbjedan i precizan.
3. **Migracija access-flags kolona** na pravoj bazi (`php artisan migrate --force -v`).
4. **Skripta čišćenja podataka** (`phase016_cleanup.php`, pokrenuta korisnikovim `!`) — u jednoj DB transakciji s pred-provjerom (abortuje bez izmjena ako stvarno stanje ne odgovara očekivanom):
   - Obrisana pozivnica (team_invitations id=2).
   - Obrisani timovi "Kafe Ramiz" (id=1) i "Irma's Team" (id=3) — eksplicitno preko `DB::table('teams')`, ne Eloquent-a, jer `App\Models\Team::booted()` namjerno baca `AuthorizationException` na `deleting` kroz aplikacijski kod (Phase 01.3). Ovo jednokratno administrativno čišćenje svjesno zaobilazi tu zaštitu umjesto da je ukloni.
   - Kreiran Super Admin (`users.id=3`, is_super_admin=1, is_active=1, must_change_password=1) preko `forceFill()` jer su te tri kolone namjerno izvan `$fillable` (Phase 01.2).
   - Rezultat: `users=3, teams=1 (samo "Test kafe", user_id=1), products=8, inventories=76, inventory_items=230` — poslovni podaci netaknuti.
5. **DB ograničenja** (tri nove migracije, vidi §3) — prvo testirana na jednokratnoj kopiji (`inventura_phase016_test`, napravljena od tekućeg stanja), potvrđena `SHOW CREATE TABLE` strukturom i nepromijenjenim brojem redova, zatim obrisana, pa tek onda primijenjena na `inventura`.
6. **Aktivacija stroge autorizacije** u realnoj aplikaciji (vidi §4), provjerena uživo u browseru.

## 3. Nove migracije (DB ograničenja, plan 3.3)

| Migracija | Promjena |
|---|---|
| `2026_12_25_020100_enforce_single_team_ownership.php` | `teams`: zamjena običnog indeksa sa UNIQUE(user_id), dodat FK(user_id)→users.id RESTRICT/RESTRICT. |
| `2026_12_25_020200_enforce_employee_membership.php` | `team_user`: `role` postaje NOT NULL, dodat UNIQUE(user_id) (uz postojeći UNIQUE(team_id,user_id)), FK(team_id)→teams RESTRICT, FK(user_id)→users RESTRICT, i (samo na MySQL, tabela je bila prazna pa je izmjena čisto aditivna) CHECK(role='employee'). |
| `2026_12_25_020300_protect_inventory_history.php` | `products.team_id`, `inventories.{team_id,created_by}`, `inventory_items.{inventory_id,product_id}`: CASCADE → RESTRICT (audit F-04/F-05 — brisanje korisnika/objekta/artikla/inventure više ne može povući historiju sa sobom). |

Sve tri su testirane i prošle na izolovanom SQLite-u (Pest) i na jednokratnoj MySQL kopiji prije primjene na pravu bazu. `SHOW CREATE TABLE` na pravoj bazi nakon primjene potvrdio je tačno očekivanu strukturu (UNIQUE/FK/CHECK/NOT NULL svi prisutni).

**Otkriveno tokom pisanja:** `dropForeign('ime_constrainta')` (string) nije podržan na SQLite (samo MySQL) — ispravljeno na portabilni oblik `dropForeign(['kolona'])` koji Laravel ispravno prevodi za oba drajvera.

## 4. Aktivacija stroge autorizacije

Dovršena kontrolisana integracija iz Phase 01.4/01.5:

- `AccessControlServiceProvider` registrovan u `bootstrap/providers.php` (stvarno, za sve okoline), uklonjena privremena test-only registracija iz `tests/TestCase.php`.
- Uklonjena legacy/fallback grana iz `routes/web.php`, `routes/api.php`, `app/Livewire/Concerns/EnforcesTenantAccess.php` i tri komponente koje su je koristile za projekciju finansijskih podataka (`Dashboard`, `Show`, `Products\Index`). Stroga `ResolveTenant`-bazirana autorizacija je sad **jedino** ponašanje aplikacije, i za testove i za pravu aplikaciju.
- `app/Providers/JetstreamServiceProvider.php`: zamijenjene zastarjele Jetstream uloge 'admin'/'editor' jednom ulogom 'employee' (dokumentaciona, Jetstream-ov permission sistem se nigdje ne koristi u aplikaciji — autorizacija ide isključivo kroz `App\Policies`).

## 5. Ručna provjera u browseru (prava aplikacija, prava MySQL baza)

Pokrenut `php artisan serve` protiv stvarnog `.env` (realna baza), testirano uživo:

| Scenario | Rezultat |
|---|---|
| Super Admin (info@reunionagencija.com) prijava | Ispravno preusmjeren na `/change-password` (must_change_password=true) |
| Promjena privremene lozinke | Uspješna, preusmjeren na `/admin` ("Administracija platforme") |
| Super Admin → `/products` | **403 Forbidden** |
| Super Admin → `/inventory` | **403 Forbidden** |
| Super Admin → odjava | Preusmjeren na landing stranicu |
| Vlasnik (Ramiz, ramiz.maksumic@gmail.com) prijava | Potvrdio korisnik: ispravno vodi na `/inventory`, vidljivi postojeći podaci |

Konobar nije ručno testiran na pravim podacima jer trenutno ne postoji nijedan stvaran zaposlenik (`team_user` je prazna tabela) — ta uloga je opsežno pokrivena automatizovanim testovima (Phase 01.5) na sintetičkim podacima.

**Napomena o lozinci:** Super Admin lozinka je tokom provjere promijenjena sa privremene vrijednosti na novu, poznatu samo korisniku (saopćena van ovog dokumenta).

## 6. Rezultati automatizovanih testova

| Paket | Uspješni | Neuspješni | Preskočeni | Assertions |
|---|---:|---:|---:|---:|
| Početni 01.5 | 158 | 0 | 6 | 676 |
| Nakon dodavanja DB ograničenja (prije prilagodbe starih testova) | 147 | 11 | 6 | 625 |
| Završni 01.6 | **157** | **0** | 6 | 661 |

11 neuspjelih testova nakon uvođenja ograničenja bili su **očekivani i ispravni** — stari testovi iz faza 01.1/01.2/01.4 su namjerno konstruisali scenarije (dvostruko vlasništvo, dvostruko članstvo, siroče veze, prazna uloga) kao ulaz za resolver, dokazujući da aplikacijska logika brani od loših podataka. Nova ograničenja sada brane od istih stanja već na nivou baze, pa konstrukcija tih scenarija preko Eloquent/DB poziva sama po sebi baca `QueryException` prije nego resolver uopšte dođe na red — tačno kako je plan predvidio (poglavlje 8.2: "Konfliktne slučajeve koje konačna šema zabranjuje testirati... kao ulaz resolvera").

**Prilagođeni testovi:**
- `database/factories/UserFactory.php` — uklonjen `legacyMultipleTeams()` (više ne postoji ispravan način da se konstruiše; faktorija bi sad bacila `QueryException` pri svakoj upotrebi).
- `tests/Feature/Tenancy/LegacyTopologyTest.php` — uklonjen test koji je dokumentovao dvostruko vlasništvo kao sintetičku činjenicu (sad strukturno nemoguće).
- `tests/Feature/Tenancy/BlockedTeamFlowsTest.php`, `AccountAccessTest.php` (2 testa), `ValidateAssignmentTest.php` — scenariji "dvostruko vlasništvo" zamijenjeni ekvivalentnim "vlasnik jednog objekta + član drugog" (ostaje konstruktibilno jer UNIQUE ograničenja djeluju po tabeli, ne međusobno — plan 3.3 je ovo eksplicitno predvidio: "Dva zasebna jedinstvena indeksa ne bi isključila vlasništvo i članstvo istog korisnika u različitim tabelama").
- `tests/Feature/Tenancy/ResolveTenantTest.php` — postojeći dataset-test sveden na 14 i dalje konstruktibilnih scenarija; dodan **nov** test (`'lets the database itself reject dual ownership, orphaned links and invalid roles'`) koji eksplicitno dokazuje da baza sama baca `QueryException` za svih 6 uklonjenih scenarija (dvostruko vlasništvo, dvostruko članstvo, siroče članstvo/vlasništvo, konfliktno vlasništvo, prazna uloga).

Nijedan sigurnosni test nije uklonjen bez zamjene istog ili jačeg dokaza.

## 7. Kreirani i izmijenjeni fajlovi

**Kreirano**
- `database/migrations/2026_12_25_020{1,2,3}00_*.php` (tri migracije, §3)
- `docs/phases/PHASE_01_6_VERIFICATION.md` (ovaj dokument)
- `C:\Users\PC\Desktop\inventura_backup_phase016_pre_2026-12-25.sql` (van repozitorija, lokalni backup)

**Izmijenjeno**
- `bootstrap/providers.php`, `tests/TestCase.php` — aktivacija (§4)
- `routes/web.php`, `routes/api.php`, `app/Livewire/Concerns/EnforcesTenantAccess.php`, `app/Livewire/Inventory/{Dashboard,Show}.php`, `app/Livewire/Products/Index.php` — uklonjena legacy grana (§4)
- `app/Providers/JetstreamServiceProvider.php` — uloga 'employee' (§4)
- `database/factories/UserFactory.php`, `tests/Feature/Tenancy/{LegacyTopologyTest,BlockedTeamFlowsTest,AccountAccessTest,ValidateAssignmentTest,ResolveTenantTest}.php` — prilagodba na nova ograničenja (§6)

**Izmijenjeno na pravoj MySQL bazi** (van Git-a): `users` (+3 kolone, +1 novi red), `teams` (−2 reda, +ograničenja), `team_user` (+ograničenja), `team_invitations` (−1 red), `products`/`inventories`/`inventory_items` (samo FK akcija promijenjena, 0 redova dirano).

## 8. Odstupanja od plana

- Migracija imena `enforce_single_team_ownership`/`enforce_employee_membership`/`protect_inventory_history` prate plan tačno (poglavlje 7, 01.6).
- CHECK(role='employee') primijenjen je samo na MySQL granu migracije (SQLite ne podržava `ALTER TABLE ADD CONSTRAINT CHECK` nakon kreiranja tabele) — NOT NULL na `role` je dovoljan za SQLite testove da i dalje vjerodostojno provjere odbijanje prazne uloge.
- `current_team_id` FK namjerno **nije** dodat (plan eksplicitno savjetuje da se ne dodaje preko neprovjerenih podataka) — ostaje nullable pokazivač bez ograničenja, i dalje nikad korišten kao izvor ovlaštenja.

## 9. Preostali rizici

- **Irma (`users.id=2`) ima zastarjeli `current_team_id=3`** koji pokazuje na obrisan tim. Bez funkcionalnog uticaja (ResolveTenant ne čita `current_team_id`), ali nije očišćen — nije bilo eksplicitnog zahtjeva da se to uradi. Trivijalno popraviti (`UPDATE users SET current_team_id=NULL WHERE id=2`) ako se zatraži.
- **Konkurentno spremanje inventure i dalje nije zaključano** (poznato iz Phase 01.5 §11) — DB ograničenja iz ove faze ne adresiraju taj rizik; ostaje za buduću fazu poslovne logike.
- **Konobar uloga nije ručno provjerena na pravim podacima** jer trenutan realan `team_user` nema nijedan red — pokrivena samo automatizovanim testovima. Prva stvarna provjera čeka Phase 03 (Employee Management) kad se kreira pravi zaposlenik.
- **Lokalni test server** (`php artisan serve --port=8123`) korišten za ovu verifikaciju je zaustavljen nakon provjere; nije ostavljen da radi.

## 10. Kriterij završetka Phase 01 (poglavlje 10.2 plana)

Svi stavovi iz liste su sada ispunjeni: jedna veza po aktivnom računu, DB ograničenja provjerena, historijski podaci zaštićeni RESTRICT-om, Super Admin bez tenant članstva, stroga autorizacija aktivna i potvrđena ručno i automatizovano. Preostaje formalno **Phase 01.7 — Završna verifikacija**: kompletan regresijski pregled cijele Phase 01 kao cjeline i poseban Git commit, oba tek nakon odobrenja korisnika.
