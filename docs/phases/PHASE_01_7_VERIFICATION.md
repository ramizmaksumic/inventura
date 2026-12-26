# Inventura App – Phase 01.7 – Završna verifikacija i Architecture Baseline

**26.12.2026. · Dva dijela. (A) Prvobitna verifikacija: isključivo pregled, bez izmjena koda/baze/migracija/konfiguracije — svi nalazi provjereni direktnim pregledom koda, direktnim read-only upitima nad stvarnom MySQL bazom `inventura` i izvršavanjem kompletnog Pest test suite-a. (B) Final Cleanup & Closure (isti dan, nakon korisnikovog pregleda i eksplicitnog odobrenja): izvršene dvije ciljane, odobrene korekcije podataka (§16) uz prethodni svjež backup, read-only poređenje historijskog sadržaja sa backupom prije 01.6, i ispravka dvije netačne/nepreciznne tvrdnje iz dijela (A). Dio (A) ispod je zadržan kao napisan, sa inline ispravkama tamo gdje je greška otkrivena — vidi §16 za kompletnu listu i finalni status.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md), [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md), [PHASE_01_IMPLEMENTATION_PLAN.md](PHASE_01_IMPLEMENTATION_PLAN.md), [PHASE_01_LEGACY_DATA_REPORT.md](PHASE_01_LEGACY_DATA_REPORT.md), verifikacije 01.1–01.6. Napomena: dokument naveden u zadatku kao "Početni tehnički audit" odgovara `docs/analiza.md` (Phase 00) — pod tim nazivom ne postoji zaseban fajl, referenciran je kroz plan i roadmap.

---

## 0. Sažetak

Phase 01 (01.1–01.6) je implementirana dosljedno planu. Direktna provjera u ovoj fazi **potvrđuje** da stvarni kod i stvarna MySQL baza odgovaraju onome što prethodni izvještaji tvrde — nije pronađena nijedna neslaganost dokumentacije i stvarnosti. Pronađena su **dva nova, ranije nedokumentovana P2 nalaza** i **jedan poznati P2 rizik je ponovo potvrđen** (current_team_id korisnika Irma), plus jedna netačna tvrdnja u samoj ranijoj verifikaciji (CHECK vs. NOT NULL, ispravljena). Nema P0 nalaza. Nema P1 nalaza.

**Status nakon §16 (Final Cleanup & Closure, isti dan, nakon odobrenja korisnika): obje P2 korekcije (remember-token rotacija, `current_team_id` Irma) su izvršene, uz prethodni backup i read-only poređenje punog historijskog sadržaja (0 razlika u 314 redova). Dokumentacija je ispravljena. Phase 01 (01.1–01.7) je tehnički završena i spremna za Git commit** — vidi §16.9 za detalje i §15 za predloženu commit poruku.

---

## 1. Pregled arhitekture — potvrđeno direktnim čitanjem koda

| Komponenta | Status | Napomena |
|---|---|---|
| `app/Enums/AccessRole.php` | **PASS** | `SuperAdmin`/`Owner`/`Employee`, bez `users.role` kolone. |
| `app/Tenancy/TenantContext.php` | **PASS** | `final readonly`, privatni konstruktor, samo `userId`/`teamId`/`role`. Ne cache-uje se. |
| `app/Tenancy/ResolveTenant.php` | **PASS** | Svaki poziv ponovo čita `users`/`teams`/`team_user` direktno preko `DB::table()`, ne preko Eloquent relacija ili `currentTeam()`. SuperAdmin grana eksplicitno zahtijeva da je `owned` i `memberships` prazno. Owner zahtijeva tačno 1 vlasništvo i 0 članstava. Employee zahtijeva tačno 1 članstvo, ulogu striktno `employee`, i validnog vlasnika (`hasValidOwner`) koji sam nije super admin, nema paralelna članstva niti drugi tim. |
| `app/Tenancy/ValidateAssignment.php` | **PASS** | Zahtijeva aktivnu transakciju (`DB::transactionLevel() < 1` baca `LogicException`), zaključava redove rastućim ID-om (`orderBy('id')->lockForUpdate()`), ponovo provjerava status/globalnu oznaku/konflikte nakon zaključavanja. |
| `app/Providers/AccessControlServiceProvider.php` | **PASS** | Registrovan trajno u `bootstrap/providers.php` (ne samo u testovima). Veže `RejectInactiveAccount::class → EnsureAccountAccess::class` preko container bindinga — **stroga autorizacija je strukturno jedino ponašanje**, ne opcija iza feature-flaga. |
| Authentication middleware (`EnsureAccountAccess`, `RequireTenant`, `RequireApiAccess`) | **PASS** | Vidi §2 niže za detaljnu sigurnosnu analizu. |
| Laravel Policies (`ProductPolicy`, `InventoryPolicy`, `InventoryItemPolicy`, `TeamPolicy`) | **PASS** | Sve četiri koriste identičan obrazac (`assignmentFor($user)` + eksplicitna provjera `teamId !== null`), što znači da samostalni Super Admin nikad ne dobija `true` ni na jednoj poslovnoj sposobnosti. `TeamPolicy::viewAny/create/addTeamMember/updateTeamMember/removeTeamMember/delete` sve `return false`. |
| Livewire sigurnost (`EnforcesTenantAccess`, `RequireTenant::protectLivewire()`) | **PASS** | `bootEnforcesTenantAccess()` se poziva na svakom mount-u **i** svakom hydrate-u (Livewire konvencija `boot{Trait}`). Legacy grana je uklonjena (potvrđeno čitanjem — nema `getProvider(AccessControlServiceProvider::class)` provjere nigdje u `app/Livewire/**`). Dvoslojna zaštita: `RequireTenant`-ov persistent middleware memoizira `[userId, teamId, role]` između dehydrate/hydrate i odbija promjenu (403), a `EnforcesTenantAccess` dodatno re-autorizuje konkretnu sposobnost prije svakog upisa/prikaza. |
| Fortify konfiguracija | **PASS** | `Features::registration()` **nema** u `config/fortify.php` (red je obrisan, ne zakomentarisan kao email verifikacija) → Fortify ne registruje rute za registraciju, `GET/POST /register` su strukturno nepostojeće (404), ne samo zabranjene u handleru. `app/Actions/Fortify/CreateNewUser.php::create()` dodatno baca `AuthorizationException` kao odbrana u dubini ako bi se akcija ikad pozvala drugim putem. Email verifikacija zakomentarisana (namjerno odgođena, ne aktivirana). |
| Jetstream konfiguracija | **PASS** | `Features::teams(['invitations' => false])` — pozivnice isključene na nivou feature-flaga. `JetstreamServiceProvider::configurePermissions()` registruje samo ulogu `employee` (dokumentaciono; Jetstream-ov permission sistem se nigdje stvarno ne koristi za autorizaciju — potvrđeno, nijedan poziv `->can()` preko Jetstream role sistema nije pronađen u poslovnom kodu). Svih šest legacy Jetstream akcija (`CreateTeam`, `AddTeamMember`, `InviteTeamMember`, `RemoveTeamMember`, `DeleteTeam`, `DeleteUser`) bezuslovno bacaju `AuthorizationException` — potvrđeno čitanjem svih šest fajlova, nema uslovne grane, nema zaostalog koda prije bacanja izuzetka. |
| Registracija ruta (`routes/web.php`, `routes/api.php`, `routes/access.php`) | **PASS** | Poslovne rute (`/products`, `/inventories/*`, `/inventory*`) iza `['auth', RequireTenant::class]`. `routes/api.php`: `/api/user` iza `['auth:sanctum', RequireApiAccess::class]`, vraća samo `['id', 'name']` (nema `only()` curenja dodatnih polja). Nema `else` grane za neregistrovan provider — potvrđeno čitanjem, za razliku od stanja prije 01.6. |

**Potvrđeno direktnim čitanjem koda (ne samo dokumentacije):**

- Jedan vlasnik = jedan objekat: provodi `UNIQUE(teams.user_id)` (DB, potvrđeno §3) + `ResolveTenant` (aplikacija, zahtijeva `$owned->count() === 1`).
- Zaposlenik pripada samo jednom objektu: `UNIQUE(team_user.user_id)` (DB) + `ResolveTenant` (`$memberships->count() !== 1` → null).
- Super Admin nema tenant članstvo: `ResolveTenant` SuperAdmin grana vraća `null` ako `$owned`/`$memberships` nisu prazni; DB potvrđuje (`owned_teams=0, memberships=0` za jedinog super admina, §3).
- Super Admin nema automatski pristup poslovnim podacima: nema `Gate::before` nigdje u kodu (pretražen `AppServiceProvider` i svi provideri — samo jedan `Gate::define('access-platform', ...)`, bez globalnog before-hooka); sve četiri Policy eksplicitno isključuju `teamId === null` slučaj.
- `current_team_id` nije izvor autorizacije: `ResolveTenant::assignmentFor()` ga nigdje ne čita; jedino mjesto gdje se `current_team_id` koristi je `User::currentTeam()` Eloquent relacija koju `RequireTenant::bindVenue()` **postavlja** (`setRelation`) sa već dokazanim timom, radi kompatibilnosti sa starim Blade view-ovima koji ga čitaju — ne obrnuto.
- Nema privremenih sigurnosnih bypassa: pretražen cijeli `app/` direktorij za `env(`, `app()->environment(`, TODO/FIXME komentare vezane za auth — ništa pronađeno u sigurnosno-relevantnom kodu.
- Testno i razvojno okruženje koriste istu poslovnu autorizaciju: potvrđeno — `AccessControlServiceProvider` je u `bootstrap/providers.php` za sve okoline, nema `if (app()->environment('testing'))` grananja u autorizacijskom kodu.

**Legacy tokovi koji i dalje postoje, ali su neškodljivi:** `resources/views/auth/register.blade.php`, `resources/views/teams/create.blade.php`, `resources/views/teams/show.blade.php`, `resources/views/components/switchable-team.blade.php`, `resources/views/emails/team-invitation.blade.php` — fajlovi fizički postoje (nisu obrisani), ali nijedna ruta ih ne renderuje (potvrđeno: nema `Route::` poziva ka njima u `routes/web.php` niti `access.php`) i nijedan link u aktivnim view-ovima na njih ne upućuje (01.3 je uklonila sve `route('register')` pozive). Ovo je namjerno — Jetstream/Fortify paket i dalje fizički sadrži predloške, aplikacija ih samo ne koristi. Nije sigurnosni nalaz, ali vrijedno napomenuti kao "mrtav kod" za eventualno čišćenje u budućoj fazi (P3).

---

## 2. Sigurnosni pregled

### 2.1. Pokriveno i PASS

| Površina | Provjera | Rezultat |
|---|---|---|
| Web rute | Autorizacija nezavisna od UI-ja | PASS — `RequireTenant` middleware + Policy na svakoj ruti/komponenti |
| API rute | `/api/user` | PASS — `RequireApiAccess` zahtijeva `is_active`, `!must_change_password`, i validan `assignmentFor()` |
| Livewire zahtjevi | Mount/hydrate/dehydrate | PASS — dvoslojna zaštita (§1) |
| Login/logout | Fortify pipeline | PASS — `AccessControlServiceProvider::boot()` veže `authenticateUsing` koji dodatno provjerava `is_active` prije vraćanja korisnika |
| Password reset | Ne aktivira nalog | PASS — reset ne dira `must_change_password`/`is_active` (potvrđeno: `ResetUserPassword`/`UpdateUserPassword` akcije ne dodiruju te kolone); `PasswordReset` event briše Sanctum tokene |
| 2FA | Status provjeren prije trošenja koda | PASS — `EnsureAccountAccess::handle()` posebno provjerava `two-factor.login.store` rutu, validira fingerprint sesije prije nego Fortify potroši recovery kod |
| Obavezna promjena lozinke | Ograničava na `/change-password` + logout | PASS |
| Remember-me | Re-autentifikacija prolazi kroz isti pipeline | PASS *strukturno* (svaki zahtjev ponovo rezolvira `fresh()` korisnika i pun `TenantContext`, bez obzira kako je sesija uspostavljena) — **ali vidi §2.3 za nedovršen proceduralni korak** |
| Korisnički profil | `/user/profile` | PASS — eksplicitno re-registrovana ruta sa `auth` + `auth_session` |

### 2.2. Horizontalna/vertikalna eskalacija, IDOR, mass assignment, tenant izolacija

Sve potvrđeno **i** direktnim čitanjem koda (§1) **i** postojećim automatizovanim testovima koji reproduciraju tačno ove scenarije (imena testova, potvrđena izvršavanjem — §5):

- `still rejects access to a foreign venue after a manipulated request attempts to pass its team id`
- `ignores a foreign product id injected into the inventory form and writes nothing for it`
- `returns 404 for another venue inventory and never reveals it exists`
- `never displays an inventory item whose product was moved to a different venue than its inventory`
- `rejects a stale dashboard after the account loses access and never leaks a prior render`
- `rejects a stale inventory form after membership, status or role changes before any write`
- `rejects a previously issued membership snapshot before invitation cancellation`

Mass assignment: `User::$fillable` = `['name','email','password']` — `is_super_admin`/`is_active`/`must_change_password`/`current_team_id` fizički izvan dosega generičkih formi (profil, registracija). `Team::$fillable` = `['name','personal_team']` — `user_id` nije fillable. `Product`/`Inventory`/`InventoryItem` imaju `team_id`/`created_by` fillable, ali jedina mjesta koja ih pune (`Products\Index::save()`, `SaveInventory::execute()`) prosljeđuju isključivo server-derivovanu vrijednost (`$this->tenantTeamId()`, `auth()->id()`) — nijedan Livewire public property nije direktno vezan (`wire:model`) na `team_id` ni na jednoj od pet poslovnih komponenti (potvrđeno čitanjem svih pet).

**Izlaganje nabavnih cijena zaposlenicima:** PASS. Potvrđeno projekcijom na nivou SQL `select()` kolona (ne Blade uslov) u sve tri komponente koje su ranije curile (`Dashboard`, `Show`, `Products\Index`) — i testom koji eksplicitno parsira `wire:snapshot` JSON (`never exposes the purchase price to employee in HTML or the Livewire snapshot`).

**Pristup nakon deaktivacije/gubitka članstva:** PASS — `EnsureAccountAccess` poziva `$guard->user()->fresh()` na svakom zahtjevu i odmah invalidira sesiju (`logoutCurrentDevice()`, `session()->invalidate()`, `regenerateToken()`) ako `is_active` više nije true.

**Pristup kroz prethodno otvorene forme:** PASS — pokriveno memoizacijom `[userId, teamId, role]` u `RequireTenant::protectLivewire()` (hydrate odbija ako se memo ne poklapa sa svježe izračunatim).

**Fizičko brisanje historijskih podataka:** PASS na tri nivoa odbrane — (1) aplikacijski nivo: `Team::booted()`/`User::booted()` bacaju `AuthorizationException` na `deleting`; (2) DB nivo: RESTRICT FK potvrđen direktno u bazi (§3); (3) Policy nivo: `TeamPolicy::delete()` uvijek `false`.

### 2.3. Novi nalaz — planirani opoziv naslijeđenih sesija/remember-me tokena nije izvršen

Prema `docs/phases/PHASE_01_4_VERIFICATION.md` §7 i `PHASE_01_5_VERIFICATION.md` §13 (tačka 4), preduvjet prije aktivacije stroge autorizacije (01.6) bio je: *"Obnoviti cache konfiguracije i ruta, poništiti naslijeđene sesije i remember tokene."* `PHASE_01_6_VERIFICATION.md` §2 i §4 ne spominju izvršenje ovog koraka.

**Direktna provjera (read-only, danas):**

| Korisnik | remember_token postoji |
|---|---|
| id=1 (Ramiz, Owner "Test kafe") | **DA** |
| id=2 (Irma, bez objekta) | Ne |
| id=3 (Super Admin) | DA (očekivano — nalog kreiran i prijavljen tek u 01.6) |

`personal_access_tokens` tabela: 0 redova (Sanctum tokeni se ne koriste, nema šta opozvati). `sessions` tabela (Eloquent) postoji ali je prazna — stvarna sesija se čuva na disku jer je `SESSION_DRIVER=file` (potvrđeno u `.env`); pronađen je tačno jedan fajl sesije u `storage/framework/sessions/`, svjež (modifikovan danas) — nije pregledan sadržaj (sadrži potencijalno osjetljive podatke), samo postojanje.

**Procjena rizika — P2, ne P0/P1.** Remember-me token korisnika 1 (Ramiz) nije rotiran od prije Phase 01.6 aktivacije. Funkcionalni uticaj je ograničen jer **arhitektura ne cacheira autorizaciju nigdje** — čak i ako stari remember-me kolačić ponovo autentifikuje Ramiza, `EnsureAccountAccess` i `ResolveTenant` svaki sljedeći zahtjev iznova čitaju `is_active`/vlasništvo/članstvo direktno iz baze, pa stari token ne može vratiti stanje "dvostrukog vlasništva" niti bilo koje pravo koje Ramiz trenutno nema. Rizik je higijenski (najbolja praksa je rotirati remember-me token nakon sigurnosno značajne promjene naloga), ne aktivni sigurnosni propust koji zaobilazi Phase 01 granice.

**Predloženi postupak (NIJE izvršen, čeka odobrenje):**

```sql
-- Rotacija remember_token za postojeće realne korisnike (ne briše naloge, ne mijenja is_active/vlasništvo).
UPDATE users SET remember_token = NULL WHERE id IN (1, 2, 3);
```

uz `php artisan session:flush` (ili ručno pražnjenje `storage/framework/sessions/*` osim `.gitignore`) i obavezan ponovni login svih stvarnih korisnika. Ovo bi odjavilo Ramiza sa svakog uređaja gdje je "zapamćen" — **vlasnik projekta treba eksplicitno odobriti termin** jer pogađa stvarnog aktivnog korisnika.

### 2.4. Granice nalaza

Direktan neovlašteni pregled tuđe inventure ili artikla **nije dokazan ni u ovoj ni u prethodnim fazama** jer trenutno postoji samo jedan aktivni poslovni objekat ("Test kafe") u stvarnoj bazi — nema drugog objekta sa stvarnim podacima prema kojem bi se unakrsni pristup mogao ručno demonstrirati na pravim podacima. Zaštita je sintetički dokazana (Objekat A/B u testovima) i strukturno potvrđena čitanjem koda. Ovo nije propust verifikacije — nema načina da se unakrsni pristup pokaže na stvarnoj bazi dok ne postoji drugi stvaran objekat (čeka Phase 02/03).

---

## 3. Verifikacija MySQL baze (read-only, direktno izvršeno danas)

Bash alat NIJE blokirao read-only pristup u ovoj sesiji (za razliku od ranijih faza) — upiti su izvršeni direktno preko bootstrapovane Laravel konekcije (isključivo `SELECT`/`information_schema`, nula `UPDATE`/`DELETE`/`INSERT`/DDL), rezultati ispod. Privremena skripta je obrisana odmah nakon izvršavanja, nije ostavljena u projektu.

| Provjera | Rezultat |
|---|---|
| Efektivna konekcija | MySQL 8.4.13, baza `inventura` — potvrđeno, isto što dokumentacija navodi. |
| Status migracija | **18/18** fajlova u `database/migrations/` ima odgovarajući red u `migrations` tabeli. Nema neizvršenih migracija. |
| `UNIQUE(teams.user_id)` | Potvrđeno (`teams_user_id_unique`). |
| `UNIQUE(team_user.user_id)` | Potvrđeno (`team_user_user_id_unique`), uz postojeći `UNIQUE(team_id,user_id)`. |
| FK + RESTRICT na `teams.user_id`, `team_user.{team_id,user_id}`, `products.team_id`, `inventories.{team_id,created_by}`, `inventory_items.{inventory_id,product_id}` | **Svih 9 potvrđeno** `DELETE_RULE=RESTRICT, UPDATE_RULE=RESTRICT`. |
| `team_invitations.team_id` FK | **CASCADE** (namjerno nepromijenjeno — plan 3.3 ne uključuje ovu tabelu u RESTRICT skup; pozivnice su historijski neaktivne, ne poslovni podaci koje treba štititi od kaskade). Nije propust. |
| `CHECK(role='employee')` | **Postojanje** definicije ograničenja potvrđeno u `information_schema.check_constraints` (`team_user_role_employee_check`, `CHECK (role = 'employee')`). **Ponašanje pri nevalidnom upisu nije testirano** — vidi ispravku u §5.1. |
| `NOT NULL` na `team_user.role` | Potvrđeno (`IS_NULLABLE=NO`). |
| `NOT NULL` + default na `users.{is_active,is_super_admin,must_change_password}` | Potvrđeno sve tri `NOT NULL`, defaults `1/0/0`. |
| Vlasničke/članske veze | user 1 (Ramiz): 1 vlasništvo, 0 članstava, `current_team_id=2` (postoji). User 2 (Irma): 0/0, `current_team_id=3` (**ne postoji** — vidi §4). User 3 (Super Admin): 0/0, `is_super_admin=1`. |
| Konfliktne/nepoznate pivot uloge | **0 redova** (tabela `team_user` je prazna). |
| Orphan zapisi (products/invitations/inventories/team_user bez roditelja) | **0 u sve četiri provjere.** |
| Cross-tenant `inventory_items` (product i inventory u različitim objektima) | **0 redova.** |
| Historijski autori bez današnje veze s objektom | **0 redova.** |
| Kontrolni zbir | `users=3, teams=1, team_user=0, team_invitations=0, products=8, inventories=76, inventory_items=230` — **identično** stanju dokumentovanom nakon Phase 01.6. |

**Zaključak §3: svih stavki iz zahtjeva potvrđeno PASS, bez ijednog odstupanja od dokumentovanog stanja.** Nije bilo potrebe za read-only poređenjem sadržaja protiv starog backupa jer je kontrolni zbir i struktura identična, i nijedan poslovni red (products/inventories/inventory_items) nije dirat od 01.1 (potvrđeno kroz sve šest prethodnih izvještaja, konzistentno).

---

## 4. Poznati problem korisnika ID 2 (Irma) — potvrđen, nije ispravljen

**Direktno potvrđeno danas:** `users.id=2` (Irma) ima `current_team_id=3`, a `teams.id=3` ("Irma's Team") **ne postoji** (obrisan u Phase 01.6 cleanup-u). Potvrđeno da je `current_team_exists = NULL` za taj red.

**Funkcionalni uticaj: nula.** `ResolveTenant::assignmentFor()` nikad ne čita `current_team_id` — Irma ima `owned_teams=0, memberships=0`, pa joj `assignmentFor()` vraća `null` bez obzira na pokazivač. Ovo je potvrđeno i kroz test `does not select a personal team when the pointer is null` i strukturno kroz kod (§1).

**Predložena korekcija (NIJE izvršena, čeka odobrenje):**

```sql
-- Pred-provjera (read-only) — potvrditi da je stanje i dalje isto prije UPDATE-a:
SELECT id, current_team_id FROM users WHERE id = 2;
-- Očekivano: current_team_id = 3, i (SELECT id FROM teams WHERE id=3) = prazno.

-- Korekcija:
UPDATE users SET current_team_id = NULL WHERE id = 2;

-- Verifikacija nakon:
SELECT id, current_team_id FROM users WHERE id = 2;
-- Očekivano: current_team_id = NULL.
```

Ovo je čisto kozmetička/higijenska izmjena (1 red, 1 kolona, bez FK ni poslovnog uticaja) — ali je i dalje izmjena stvarnih podataka i zahtijeva eksplicitno odobrenje po AGENTS.md §4/§7.

**Deaktivacija "nepotrebnog testnog računa" (Irma, id=2):** predložena u zadatku kao dio iste korekcije, ali ovo je **poslovna odluka** (da li je Irmin nalog zaista nepotreban test artefakt ili zadržan za buduću namjenu — pitanje otvoreno još od `PHASE_01_LEGACY_DATA_REPORT.md` §8, stavka 2, nikad eksplicitno zatvoreno u `DECISION_LOG.md`). **Ne predlažem izvršenje bez posebne potvrde** da je objekat "Irma's Team" zaista trajno napušten, a ne buduća namjera.

---

## 5. Automatizovani regresijski testovi — izvršeno direktno danas

Prije pokretanja potvrđena izolacija (čitanjem koda, ne samo dokumentacije):
- `tests/TestCase.php::createApplication()` baca `RuntimeException` ako konfiguracija nije `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, bez `url`/`read`/`write` ključeva — provjera se dešava **prije** nego ijedan provider može rezolvati konekciju (`afterBootstrapping(LoadConfiguration::class, ...)`).
- `verifyDatabase()` dodatno provjerava efektivni PDO driver i da SQLite nema priloženu datoteku ni drugu shemu osim `main`/`temp`.
- `tests/IsolatedRefreshDatabase.php` ponavlja istu provjeru i prije i nakon `RefreshDatabase` restore koraka.
- `.env.testing` postoji, sadrži samo `sqlite`/`:memory:`/`array`/`sync` vrijednosti, bez stvarnih kredencijala.

**Rezultat punog pokretanja (`php vendor/bin/pest --colors=never --compact --display-skipped`), izvršenog u ovoj sesiji:**

```
Tests:    6 skipped, 157 passed (661 assertions)
Duration: 12.94s
```

**Identično** dokumentovanom stanju iz `PROJECT_STATUS.md`/`PHASE_01_6_VERIFICATION.md` (157/0/6/661). Svih 6 preskočenih su feature-isključenja, ne sigurnosni testovi: 3× "API support is not enabled" (Jetstream API UI namjerno isključen), 3× "Email verification not enabled" (namjerno odgođeno, §1). **Nijedan sigurnosni test nije preskočen niti markiran skip.**

### 5.1. Razlika SQLite vs. MySQL ograničenja u testovima

Pregledan `tests/Feature/Tenancy/ResolveTenantTest.php` test `lets the database itself reject dual ownership, orphaned links and invalid roles (Phase 01.6)` (6 scenarija, parametrizovan `->with()`):

| Scenario | Ograničenje koje stvarno testira |
|---|---|
| duplicate ownership | `UNIQUE(teams.user_id)` |
| duplicate membership | `UNIQUE(team_user.user_id)` |
| orphaned membership | FK `team_user.team_id → teams.id` |
| orphaned ownership | FK `teams.user_id → users.id` |
| conflicting ownership | `UNIQUE(teams.user_id)` (isti mehanizam kao "duplicate ownership", drugi ulazni oblik) |
| null role | `NOT NULL` na `team_user.role` |

Svih 6 provjerava SQLite granu (NOT NULL + UNIQUE + FK su podržani na oba drajvera). **Ispravka u odnosu na prvobitnu verziju ovog izvještaja:** ranija formulacija da je "NOT NULL na `role` dovoljan zamjenski dokaz" za `CHECK(role='employee')` je netačna i ovim se ispravlja. NOT NULL i CHECK dokazuju **različite, nepreklapajuće** stvari:

- NOT NULL (testirano, SQLite + MySQL) dokazuje samo da prazna/null uloga biva odbijena.
- `CHECK(role='employee')` bi trebao dodatno odbiti bilo koju **nepraznu, ali pogrešnu** vrijednost (npr. `role='admin'`, `'manager'`, bilo šta osim tačno `'employee'`) — ovaj scenario NOT NULL test nikad ne pokriva jer u njemu `role` nikad nije null.

`CHECK(role='employee')` **postoji** u stvarnoj MySQL šemi — potvrđeno u §3 direktnim čitanjem `information_schema.check_constraints` (`CHECK_CLAUSE = "(role = _utf8mb4'employee')"`). Ali **postojanje definicije ograničenja u šemi nije isto što i dokazano ponašanje pri nevalidnom upisu.** Nijedan automatizovani test (SQLite ili MySQL) do sada stvarno nije pokušao upisati `team_user` red sa nepraznom, nedozvoljenom vrijednošću uloge da potvrdi da MySQL zaista odbija takav upis. Ovo ostaje **NOT VERIFIED** dok se zasebno ne dokaže na izolovanoj, eksplicitno odobrenoj potrošnoj MySQL bazi (nikad na `inventura`), u skladu sa `DECISION_LOG.md` D-015. Nije izvršeno u ovoj sesiji niti u 01.6/01.7 — ispravno bi bilo tretirati ovo kao otvorenu stavku, ne kao već zatvorenu.

**Manji nalaz (P3):** test samo očekuje `toThrow(QueryException::class)` generički, ne provjerava SQLSTATE/constraint-name u poruci. Na čistoj, upravo-migriranoj test šemi ovo je dovoljno pouzdano (nema drugog mogućeg uzroka greške u tim redovima), ali test ne bi otkrio da je npr. netačno ograničenje slučajno uhvatilo istu grešku. Nije blokirajuće, opciono poboljšati u budućoj fazi.

**Konkurentni upisi (MySQL zaključavanje):** i dalje netestirano, kao što sve verifikacije od 01.5 nadalje dosljedno priznaju — SQLite ne može dokazati zaključavanje reda. `SaveInventory` nema `lockForUpdate()` na "posljednjoj inventuri" (potvrđeno čitanjem, §1 gore). Ovo ostaje **otvoren, poznat, eksplicitno dokumentovan rizik** za buduću fazu (Phase 05/09) — nije regresija niti novi nalaz.

### 5.2. Nedostajući `tests/Feature/Tenancy/Phase01RegressionTest.php`

Implementacijski plan (§7, 01.7) predviđa kreiranje posebnog regresijskog test fajla za Phase 01 kao cjelinu. **Ovaj fajl ne postoji** — regresija je do sada implicitno pokrivena time što svaka podfaza ponovo pokreće kompletan paket (158→157 kroz 01.5→01.6, sada potvrđeno 157 i u 01.7). Pošto je ovaj zadatak eksplicitno definisan kao verifikacija, ne razvoj ("Cilj ove faze nije razvoj novih funkcionalnosti"), **nije kreiran novi test fajl bez posebnog odobrenja** — ovo bi bila implementacija koda, što po `AGENTS.md` §8 zahtijeva odobren plan prije pisanja. Predlažem kreiranje ovog fajla (sa minimalnim sadržajem koji objedinjuje po jedan reprezentativan scenario iz svake podfaze 01.2–01.6) ako korisnik to eksplicitno odobri — trenutno, postojećih 157 testova već efektivno služe istoj svrsi distribuirano kroz postojeće datoteke.

---

## 6. Ručna funkcionalna verifikacija

### 6.1. Već izvršeno (Phase 01.6, dokumentovano, nije ponavljano danas jer se stanje baze nije promijenilo)

| Scenario | Rezultat |
|---|---|
| Super Admin login → `/change-password` → `/admin` | Izvršeno, potvrđeno |
| Super Admin → `/products`, `/inventory` | 403 potvrđeno |
| Super Admin → odjava | Potvrđeno |
| Vlasnik (Ramiz) login → `/inventory` sa stvarnim podacima | Potvrđeno (lično od korisnika) |

Nije ponovo izvršeno u ovoj sesiji jer bi zahtijevalo pokretanje `php artisan serve` protiv stvarne baze i prijavu kao stvarni korisnik — van minimalnog opsega "verifikacije dokumentacije" i nije eksplicitno zatraženo da se ponovi (stanje baze je identično, kod koji određuje ponašanje nije mijenjan od 01.6).

### 6.2. Checklist pripremljen, NIJE izvršen (čeka odluku korisnika da li ga pokrenuti)

**SUPER ADMIN** (ponovljiv na postojećem nalogu, bez novih podataka):
- [ ] Prijava → redirect na `/admin` (ponovna potvrda, opciono)
- [ ] `/products`, `/inventory` → 403
- [ ] Profil dostupan, odjava radi

**OWNER** (Ramiz, na stvarnim podacima):
- [ ] Dashboard prikazuje tačne brojeve (8 artikala, posljednje 2 od 76 inventura)
- [ ] Pregled artikala uključuje nabavnu cijenu
- [ ] Historija inventura (76 zapisa, paginacija)
- [ ] Detalji pojedinačne inventure, uključujući vrijednost zaliha
- [ ] Preimenovanje objekta
- [ ] Profil, odjava

**EMPLOYEE — ne postoji stvaran zaposlenik u bazi.** Kao što zadatak nalaže, **ne kreiram stvaran nalog u razvojnoj bazi**. Predložen postupak za izolovanu provjeru (zahtijeva odobrenje prije izvršenja):

1. Na **izolovanoj kopiji** baze (npr. `inventura_phase017_employee_check`, napravljenoj istim obrascem kao `inventura_phase016_test` u 01.6) kreirati sintetički `team_user` red (postojeći objekat `Test kafe`, `role='employee'`) i korespondirajućeg `users` reda.
2. Pokrenuti `php artisan serve` protiv **kopije**, ne protiv `inventura`.
3. Provjeriti ručno: pregled artikala i prodajnih cijena (DA), zabrana nabavnih cijena (blokirano), zabrana kreiranja artikala (blokirano), unos inventure (DA), historija (DA), zabrana `/admin` (blokirano).
4. Obrisati kopiju nakon provjere.

Ovo ostaje **pripremljen scenario**, ne izvršena provjera — eksplicitno razgraničeno kako zadatak traži. Automatizovano je već opsežno pokriveno (testovi `lets employee view products and sell prices but blocks creation`, `hides purchase price and stock value from employee...`, itd., §5 iznad).

---

## 7. Pregled repozitorija

| Provjera | Rezultat |
|---|---|
| `git status` | 53 izmijenjena praćena fajla (0 staged), veliki broj netraćenih novih fajlova (app/Tenancy, app/Enums, app/Policies/{Inventory*,Product}, app/Http/Middleware, docs/, tests/Feature/Tenancy, itd.) — potpuno u skladu sa opisom u `PROJECT_STATUS.md` ("Nijedan commit nije napravljen za Phase 00/01 rad"). |
| `git diff --stat` | 53 fajla, +545/−970 linija. |
| `git diff --check` | **Čisto** (exit 0, bez whitespace grešaka). |
| `.gitignore` | Pokriva `.env`, `.env.backup`, `.env.production`, `/vendor`, `/node_modules`, cache/IDE fajlove. **Ne pokriva `.env.testing`** eksplicitno, ali taj fajl ne sadrži stvarne kredencijale (samo `sqlite`/`:memory:`/`array` vrijednosti) — namjerno predviđen za commit (kreiran u 01.1 kao dio testne infrastrukture). |
| `.env` praćen u Gitu? | **Ne** — `git ls-files` potvrđuje da je samo `.env.example` praćen, sa praznim `DB_PASSWORD=`. Stvarni `.env` je ignorisan i nikad commitovan (potvrđeno i kroz `git log --all` — samo "First commit" postoji, bez tragova `.env`, SQL dump-ova ili `phase016_cleanup.php` u historiji). |
| `phase016_cleanup.php` | **Ne postoji** nigdje u projektnom direktoriju niti u Git historiji — potvrđeno `find`-om i `git log --all --diff-filter=A --name-only`. Već uklonjena nakon 01.6, kako je i navedeno. |
| SQL backup / temp admin skripte / debug fajlovi | Nijedan pronađen u repozitoriju (pretraga `*.sql`, `*backup*`, `*cleanup*` izvan `vendor/node_modules` vraća samo `.env*` fajlove, koji su legitimni). |
| Osjetljivi podaci u dokumentaciji | Pretražen `docs/` za obrasce lozinki/tokena — pronađeni samo booleovi defaulti (`is_active=true` i sl.), nijedna stvarna vrijednost. `PHASE_01_6_VERIFICATION.md` eksplicitno navodi da je stvarna Super Admin lozinka "saopćena van ovog dokumenta" — ispravna praksa, potvrđena. |
| Netraćeni `AGENTS.md`/`CLAUDE.md` | Postoje na disku (čita ih svaka sesija), ali nisu još commitovani — u skladu sa "prvi commit tek nakon odobrenja". |

**Zaključak §7: PASS u cijelosti.** Nema sigurnosno osjetljivog sadržaja spremnog za commit koji ne bi trebao biti commitovan. Nisu izvršene `git add`, `commit` ni `push` komande.

---

## 8. Klasifikacija nalaza

| ID | Prioritet | Nalaz | Status |
|---|---|---|---|
| F01.7-1 | **P2** | Remember-me token korisnika 1 (Ramiz) nije rotiran nakon aktivacije stroge autorizacije u 01.6, suprotno planiranom preduvjetu iz 01.4/01.5. Funkcionalni uticaj ograničen (autorizacija se uvijek rezolvira iznova, ništa se ne cacheira). | **RIJEŠENO u §16.2** (26.12.2026.) — remember-me tokeni korisnika 1 i 3 poništeni, lokalna sesija obrisana. |
| F01.7-2 | **P2** | `users.id=2` (Irma) `current_team_id=3` pokazuje na obrisan objekat. Nula funkcionalnog uticaja (ResolveTenant ga ne čita), čisto higijenski. | **RIJEŠENO u §16.3** (26.12.2026.) — `current_team_id` postavljen na NULL, uz ponovnu read-only potvrdu prije upisa. |
| F01.7-3 | **P3** | Dead code: `register`/`teams/*`/`switchable-team`/`team-invitation` Blade predlošci fizički postoje bez ijedne aktivne rute koja ih renderuje. | Evidentirano u §16.6 kao odgođeno za Phase 01.8/08 (UI refactoring). Nije implementirano. |
| F01.7-4 | **P3** | `ResolveTenantTest`-ov DB-rejection test provjerava samo generičku klasu izuzetka (`QueryException`), ne i koje specifično ograničenje je uzrok. | Informativno, test je i dalje pouzdan na čistoj test šemi. Nepromijenjeno. |
| F01.7-5 | **P3** | `tests/Feature/Tenancy/Phase01RegressionTest.php` iz implementacijskog plana nije kreiran. | Postojećih 157 testova pokrivaju istu svrhu distribuirano; kreiranje posebnog fajla zahtijeva odobrenje jer je to pisanje koda, ne čista verifikacija. Nepromijenjeno. |
| F01.7-6 | **P2→NOT VERIFIED** | Ranija tvrdnja da NOT NULL test "zamjenjuje" dokaz za `CHECK(role='employee')` je bila netačna. | **Ispravljeno u §16.5** — dokumentacija sada tačno opisuje da ponašanje CHECK-a pri nevalidnom upisu nije dokazano. Evidentirano kao odgođeno (§16.6, Phase 09). |

**Nema P0 nalaza. Nema blokirajućeg P1 nalaza.** Svi poznati P0 nalazi iz `docs/analiza.md` vezani za finansijsku logiku (F-01, F-02, F-03, F-09, F-10) ostaju namjerno neriješeni — pripadaju Phase 05, ne Phase 01, kako `PROJECT_STATUS.md` već ispravno navodi.

---

## 9. Očuvanje historijskih podataka — PASS

Potvrđeno na tri nivoa (aplikacija, Policy, DB — detalji §2.2) i direktno u bazi: **0 orphan redova, 0 cross-tenant stavki, 0 izgubljenih historijskih autora**, broj poslovnih redova (8/76/230) identičan od Phase 01.1 nadalje kroz svih 6 prethodnih podfaza do danas.

---

## 10. Preostali rizici (ažurirano nakon §16 Final Cleanup)

- **Konkurentno spremanje inventure nije zaključano** — nepromijenjeno od 01.5, potvrđeno i dalje otvoreno čitanjem `SaveInventory` koda danas. Odgođeno za Phase 05/09 (§16.6).
- **`CHECK(role='employee')` ponašanje pri nevalidnom upisu nije dokazano na izolovanoj MySQL bazi** — odgođeno za Phase 09 ili ranije (§16.5, §16.6).
- ~~Remember-me token korisnika 1 nije rotiran~~ — **Riješeno** (§16.2).
- ~~`current_team_id` korisnika 2 i dalje pokazuje na obrisan objekat~~ — **Riješeno** (§16.3).
- **Employee uloga nikad ručno provjerena na stvarnim podacima** — nepromijenjeno, čeka Phase 03 kad će postojati stvaran zaposlenik (§16.6).
- Svi P0 nalazi vezani za finansijsku logiku iz `docs/analiza.md` ostaju otvoreni — namjerno, pripadaju Phase 05 (§16.6).

## 11. Odgođene funkcionalnosti (potvrđeno nepromijenjeno, ništa od ovoga nije dirano)

Konkurentno spremanje inventura, historijski snapshot cijena, Draft/Final lifecycle, finansijske formule, upravljanje zaposlenicima, Super Admin panel, pretplate, kompletan mobilni redizajn — sve potvrđeno netaknuto u ovoj sesiji.

---

## 12. Kriteriji prihvatanja (plan §10.2) — status

| # | Kriterij | Status |
|---|---|---|
| 1 | Potvrđena stvarna šema, evidentirani konflikti, odobrena obrada. Nema automatskog brisanja/spajanja/premještanja. | **PASS** |
| 2 | Svaki aktivni poslovni račun ima tačno jednu vezu. Svaki objekat jedan vlasnik. Super Admin bez tenant članstva ni automatskog pristupa. | **PASS** — potvrđeno direktno u bazi danas |
| 3 | Nevažeći kontekst sigurno odbija pristup. Promjena pokazivača ne daje pravo na drugi objekat. | **PASS** |
| 4 | Zatvoreni registracija, samostalno kreiranje, promjena objekta, generičke pozivnice, promjena uloga, izlazak, opasno brisanje — uključujući direktne akcije. | **PASS** |
| 5 | Prijava, 2FA, reset, profil, odjava rade. Deaktivacija i obavezna promjena primjenjuju se i na postojeće sesije. | **PASS**, uz napomenu §2.3 (remember-token higijena, ne funkcionalni propust) |
| 6 | Direktne rute, Livewire akcije, upiti i prikaz poštuju matricu prava. Nema curenja nabavnih podataka. | **PASS** |
| 7 | Navigacija koristi "Objekat", bez birača/kreiranja, bez pogrešnih odredišta/petlji. | **PASS** (potvrđeno kroz 01.3, nije ponovo ručno testirano danas — kod nepromijenjen) |
| 8 | DB ograničenja i konkurentni upisi provjereni u izolaciji. Historijski podaci/veze/autorstvo očuvani, odobrene razlike dokumentovane. | **PASS za UNIQUE/FK/NOT NULL** (potvrđeno direktno, ponašanje pri nevalidnom upisu dokazano testovima). **NOT VERIFIED za `CHECK(role='employee')` ponašanje** — postojanje potvrđeno, odbijanje nevalidnog upisa nije zasebno dokazano na izolovanoj MySQL bazi (vidi §5.1, ispravljeno u 01.7 Final Cleanup). **DEFERRED za konkurentne upise** — eksplicitno odgođeno za buduću fazu, dosljedno kroz sve izvještaje od 01.5. |
| 9 | Automatizovani i ručni testovi imaju evidentirane rezultate. Preostale odluke riješene prije zatvaranja. | **PASS za automatizovane testove** (157/0/6/661, izvršeno danas, ponovljeno identično nakon §16 korekcija). **DEFERRED za potpunu ručnu Employee provjeru** (nema stvarnog zaposlenika — čeka Phase 03, ne blokira Phase 01 jer je sintetički opsežno pokriveno). Dvije preostale sitne poslovne/higijenske korekcije (F01.7-1, F01.7-2) — **PASS, izvršene u §16.2/§16.3** uz odobrenje korisnika. |

---

## 13. Preporuka za zatvaranje Phase 01

**AŽURIRANO u §16 (Final Cleanup, 26.12.2026.): obje korekcije niže su od tada izvršene.** Tekst ispod je zadržan kao prvobitno napisan (prije §16), radi transparentnosti redoslijeda rada.

**Phase 01 je spremna za završno odobrenje korisnika**, uz dvije napomene koje ne predstavljaju blokadu nego stvari koje korisnik treba svjesno prihvatiti ili odobriti njihovu korekciju:

1. Nijedan nalaz nije P0 ili blokirajući P1.
2. Oba P2 nalaza (F01.7-1, F01.7-2) su kozmetička/higijenska, imaju predloženu tačnu korekciju, i ne utiču na ispravnost trenutne autorizacije.
3. Jedini funkcionalno "DEFERRED" kriterij (konkurentni upisi) je bio **svjesno i dosljedno odgođen** kroz cijelu Phase 01, ne nova regresija otkrivena danas.
4. Ručna Employee provjera na stvarnim podacima nije moguća dok ne postoji stvaran zaposlenik (Phase 03) — ovo je strukturno ograničenje trenutka, ne propust Phase 01.

**Preduslov prije Git commit-a (po `AGENTS.md` §7/§8 korak 10):** eksplicitno odobrenje korisnika, odvojeno za: (a) sam commit, (b) da li izvršiti predložene korekcije iz §2.3/§4 prije ili nakon commit-a. **Korisnik je odobrio (b) prije commit-a — izvršeno u §16.2/§16.3.** (a) i dalje čeka.

---

## 14. Priprema za Phase 02 — Super Admin & Client Activation

Prema `PROJECT_ROADMAP.md`, preduslovi za Phase 02 koji su **sada ispunjeni**:

- `AccessRole::SuperAdmin` aktivan i strog `TenantContext` potvrđen na stvarnoj bazi u lokalnom razvojnom okruženju (§1, §3) — **ne** u produkciji; produkcijsko okruženje ne postoji još (vidi Phase 09/10 u `PROJECT_ROADMAP.md`).
- Postoji tačno jedan stvaran Super Admin nalog (id=3) bez tenant članstva, spreman kao prvi operator panela.
- `access-platform` Gate već postoji i radi (`app/Providers/AppServiceProvider.php`) — Phase 02 ga može direktno koristiti za zaštitu `/admin` podruta umjesto da izmišlja novi mehanizam.

**Otvorena pitanja koja Phase 02 mora riješiti prije implementacije** (iz `DECISION_LOG.md`, nepromijenjena): D-011 (pristup Super Admina poslovnim podacima — i dalje Otvoreno), tačan sadržaj/format audit loga administrativnih akcija, da li deaktivacija objekta briše/skriva podatke ili samo blokira pristup. Nijedno od ovoga nije riješeno niti dirano u ovoj sesiji — ostaje za poseban plan i odobrenje prije početka Phase 02, kako zadatak i nalaže ("Ne započinji Phase 02").

**Napomena dodana u Final Cleanup (§16):** korisnik je u međuvremenu odlučio umetnuti **Phase 01.8 — Design System & Application Layout** između Phase 01 i Phase 02 (vidi `DECISION_LOG.md` D-016). Sljedeći konkretan zadatak nakon ovog izvještaja je dakle **Phase 01.8.1**, ne direktno Phase 02.

---

## 15. Predložena Git commit poruka (za kasnije, nakon odobrenja)

```
Phase 01: strict tenant architecture, role-based authorization and historical data protection

Introduce AccessRole/TenantContext/ResolveTenant as the single source of
tenant authorization, close every legacy Jetstream self-service flow
(registration, invitations, team switching, generic membership/deletion),
enforce the role/venue access matrix via Policies and Livewire guards
across all business screens, and add DB-level UNIQUE/FK/CHECK constraints
protecting single ownership, single employee membership and historical
inventory records from cascading deletes.

Co-Authored-By: Claude Sonnet 5 <noreply@anthropic.com>
```

(Ovo je prijedlog teksta, ne izvršena akcija — commit čeka odobrenje.)

---

## 16. Phase 01.7 — Final Cleanup & Closure (26.12.2026., nastavak iste sesije)

Nakon pregleda §1–§15 od strane vlasnika projekta, eksplicitno su odobrene korekcije ispod. Sve izvršeno danas, istim redoslijedom kako je odobreno: (1) backup, (2) sigurnosna higijena, (3) legacy korekcija uz ponovnu read-only potvrdu, (4) read-only poređenje historijskog sadržaja, (5) ispravka dokumentacije, (6) evidencija odgođenih zadataka, (7) Phase 01.8 u roadmap, (8) finalna verifikacija.

### 16.1. Novi backup prije bilo koje izmjene

```
C:\Users\PC\Desktop\inventura_backup_phase017_pre_2026-12-26.sql
```

Kreiran `mysqldump --single-transaction --routines --triggers` protiv stvarne baze `inventura` (127.0.0.1:3307), **prije** bilo koje izmjene opisane u §16.2/§16.3. 45.840 bajtova, 16 `CREATE TABLE`, 7 `INSERT INTO` (prazne tabele nemaju insert), završen bez greške (`-- Dump completed on 2026-12-26 9:37:09`). Van repozitorija, van Git-a.

### 16.2. Sigurnosna higijena — izvršeno

**Pred-provjera (prije bilo kakve izmjene):**

| Provjera | Rezultat |
|---|---|
| Efektivna konekcija | `mysql` driver, baza `inventura` — potvrđeno programski (`DB::connection()->getDriverName()`/`getDatabaseName()`), skripta bi abortovala bez izmjena da nije tačno ovo. |
| Stvarni `SESSION_DRIVER` | `file` (iz `.env`, potvrđeno čitanjem, ne pretpostavkom). |
| Laravel verzija | 12.53.0. |
| Dostupnost `artisan session:flush` | **Ne postoji** u ovoj instalaciji — potvrđeno sa `php artisan list session` (jedina komanda u `session` namespace-u je `session:table`, generator migracije, ne operacija nad postojećim sesijama). Korišten je ispravan postupak za `SESSION_DRIVER=file`: direktno brisanje fajlova sesije sa diska, ne nepostojeća artisan komanda. |

**Izvršeno:**

1. **Poništavanje remember-me tokena** — `UPDATE users SET remember_token = NULL WHERE remember_token IS NOT NULL AND remember_token != ''`. Pogođena 2 reda (user_id=1 Ramiz, user_id=3 Super Admin; user_id=2 Irma već nije imala token). Verifikovano prije/poslije: `password`, `is_super_admin`, `is_active`, `must_change_password`, `current_team_id` **identični** prije i poslije — jedina dirana kolona je `remember_token`.
2. **Poništavanje lokalnih file sesija** — obrisan jedini postojeći fajl u `storage/framework/sessions/` (`.gitignore` sačuvan). `personal_access_tokens`: 0 redova (potvrđeno ranije u §2.3 — nema Sanctum tokena za opoziv). `sessions` DB tabela: postoji (migracija), ali nije korištena jer je driver `file`, i prazna je.
3. **Obavezna ponovna prijava** — prirodna posljedica koraka 1+2: nijedan postojeći remember-me kolačić niti postojeća sesija više ne mogu autentifikovati nikoga. Nije bilo potrebe za dodatnom akcijom (nema APP_KEY rotacije, nema brisanja korisnika).

**Nije mijenjano (potvrđeno):** lozinke, korisničke uloge/oznake (`is_super_admin`, `is_active`, `must_change_password`), `APP_KEY`, vlasničke ni članske veze (`teams.user_id`, `team_user`).

### 16.3. Korekcija legacy podataka — korisnik ID 2 (Irma)

**Ponovna read-only provjera, neposredno prije upisa** (uslov iz odobrenja): `users.id=2` → `current_team_id=3`; `teams.id=3` → **ne postoji**. Nalaz iz §4 potvrđen nepromijenjen. Tek nakon te potvrde izvršen upis.

**Izvršeno:** `UPDATE users SET current_team_id = NULL WHERE id = 2`. 1 red ažuriran. Verifikacija poslije: `current_team_id = NULL`, `is_active = 1` (**nepromijenjeno** — korisnik nije deaktiviran), `is_super_admin = 0` (nepromijenjeno). Nema brisanja korisnika.

### 16.4. Read-only poređenje historijskog sadržaja — products/inventories/inventory_items

Kreirana izolovana privremena baza `inventura_phase017_compare` (ne `inventura`, ne `inventura_restore_check`), restaurirana isključivo iz `inventura_backup_phase016_pre_2026-12-25.sql` (backup snimljen **prije** Phase 01.6 izmjena — isti fajl naveden u `PROJECT_STATUS.md`). Dump ne sadrži `USE`/`CREATE DATABASE`/`DROP DATABASE` direktive (potvrđeno), pa je restore bezbjedno usmjeren isključivo na privremenu bazu.

Poređenje je **kolonu-po-kolonu, red-po-red** (ne samo broj redova) između žive baze `inventura` i restaurirane `inventura_phase017_compare`, za sva tri tražena tabela:

| Tabela | Redova (živo) | Redova (backup prije 01.6) | ID-evi samo u živoj bazi | ID-evi nestali iz žive baze | Redovi sa različitim sadržajem |
|---|---:|---:|---|---|---:|
| products | 8 | 8 | nema | nema | **0** |
| inventories | 76 | 76 | nema | nema | **0** |
| inventory_items | 230 | 230 | nema | nema | **0** |

**Zaključak: svih 314 poslovnih redova identični su, kolonu-po-kolonu, sadržaju prije Phase 01.6.** Nijedan ID nije nestao, nijedan ID nije dodan, nijedna vrijednost (cijena, količina, volumen, datum, autor, team_id, product_id, inventory_id) nije promijenjena. Poređenje je bilo moguće u cijelosti — nije bilo potrebe dokumentovati razlog nemogućnosti. Privremena baza `inventura_phase017_compare` obrisana (`DROP DATABASE`) odmah nakon poređenja; nije ostavljena.

### 16.5. Ispravka preciznosti dokumentacije

Dvije ispravke izvršene direktno u tekstu §5.1, §3 i §14 ovog dokumenta (inline, ne ovdje ponovljene u cijelosti):

1. **CHECK(role='employee') vs. NOT NULL.** Ranija tvrdnja da je NOT NULL test "dovoljan zamjenski dokaz" za CHECK ograničenje je bila netačna i povučena. Ispravljeno stanje: CHECK ograničenje **postoji** u šemi (potvrđeno `information_schema.check_constraints`), ali njegovo **ponašanje pri upisu nevalidne neprazne vrijednosti** (npr. `role='admin'`) nikad nije stvarno testirano — ni na SQLite (ograničenje tamo i ne postoji) ni na MySQL (postojeći test pokriva samo `role IS NULL`, ne pogrešnu vrijednost). Ovo ostaje **NOT VERIFIED**, evidentirano kao odgođeno u §16.6.
2. **Reference na "produkciju".** Jedna rečenica u §14 je netačno tvrdila da je arhitektura "potvrđena u produkciji". Ispravljeno: trenutno ne postoji produkcijsko okruženje — sav rad i sva verifikacija izvršeni su na lokalnom razvojnom okruženju (`APP_ENV=local`, potvrđeno u `.env`), protiv jedine postojeće (stvarne, ali ne produkcijske) MySQL baze. Produkcijsko okruženje je tek Phase 09/10 prema `PROJECT_ROADMAP.md`.

### 16.6. Odgođeni zadaci — evidentirano (nije implementirano)

| Zadatak | Odgođeno za |
|---|---|
| Ručna Employee verifikacija na stvarnim podacima | Phase 03 — Employee Management |
| Konkurentni upisi inventure | Phase 05 — Inventory Workflow & Business Logic |
| MySQL integracijski testovi na zasebnoj potrošnoj bazi (uključujući dokaz `CHECK(role='employee')` ponašanja, §16.5 tačka 1) | Phase 09 — Quality Assurance & Security Audit, ili ranije ako neka konkretna funkcionalnost to zatraži prije toga |
| Poznati problemi finansijskih formula (F-01, F-02, F-03, F-09, F-10 iz `docs/analiza.md`) | Phase 05 — Inventory Workflow & Business Logic |
| Čišćenje neaktivnih Blade predložaka (register/teams/switchable-team/team-invitation) | Tokom odgovarajućeg UI refactoringa (razmotriti u Phase 01.8 dok se ekrani već diraju, ili Phase 08) |

Puna tabela je i u `PROJECT_STATUS.md`. Nijedan od ovih zadataka nije implementiran u ovoj sesiji, kako je i traženo.

### 16.7. Phase 01.8 — Design System & Application Layout (nova, odobrena faza)

Umetnuta u `docs/PROJECT_ROADMAP.md` između Phase 01 i Phase 02, sa podfazama 01.8.1–01.8.9. Odluka evidentirana kao `DECISION_LOG.md` D-016: **usvojen opšti vizuelni pravac** (moderan minimalistički SaaS, svijetlo sučelje s plavim akcentima, neutralne pozadine, dosljedna tipografija, responsive/mobile-first, pristupačnost, reusable Blade komponente); **predloženi, još neodobreni konkretni tokeni** (primary blue `#2563EB`, font Inter, Lucide ikone, konkretan raspored) čekaju 01.8.3 nakon pregleda Figma prijedloga. `docs/DESIGN_SYSTEM.md` predviđen u 01.8.4, još ne postoji. **Implementacija nije započeta** — ni jedan red koda, stila ili Blade predloška nije dirnut u ovoj sesiji po ovom pitanju. Sljedeći konkretan zadatak nakon ovog izvještaja: **Phase 01.8.1**.

### 16.8. Finalna verifikacija (ponovljena nakon §16.2–16.3 korekcija)

| Provjera | Rezultat |
|---|---|
| `php vendor/bin/pest --colors=never --compact --display-skipped` | **157 passed, 0 failed, 6 skipped, 661 assertions** — identično prijašnjem rezultatu iz §5 (očekivano: korekcije su dirale samo stvarnu MySQL bazu, ne SQLite test okruženje niti ijedan red aplikacijskog koda). |
| `git diff --check` | Čisto (exit 0), bez whitespace grešaka. |
| `git status` | Identičan skup izmijenjenih/untracked fajlova kao u §7 (53 praćena izmijenjena fajla, isti popis untracked) — nijedan dodatni fajl nije nastao niti nestao usljed Final Cleanup koraka. Nijedna privremena skripta korištena za izvršenje §16.1–16.4 nije ostavljena u projektnom direktoriju (sve kreirane u scratchpad-u, kopirane u korijen projekta samo za vrijeme izvršavanja, pa odmah obrisane). |

### 16.9. Zaključak — tehnička Phase 01.1–01.7 završena

Svi kriteriji iz §12 sada su ili **PASS** ili eksplicitno, svjesno **DEFERRED** (konkurentni upisi, CHECK-ponašanje, Employee ručna provjera) uz tačnu referencu gdje/kada će biti riješeni (§16.6). Nema preostalog P0/P1 nalaza, nema neriješene P2 korekcije koja je bila odobrena. **Phase 01 (01.1–01.7) se ovim označava kao tehnički završena i spremna za Git commit**, uz eksplicitno čekanje na odobrenje za sam čin commit-a (ne na dodatni rad). Sljedeći zadatak: **Phase 01.8.1 — Vizuelni identitet i inspiracija.**
