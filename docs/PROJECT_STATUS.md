# Inventura App — Project Status

**Posljednje ažuriranje:** 26.12.2026. (Phase 01.7 Final Cleanup & Closure)
**Verzija projekta:** 0.1.0 (MVP u aktivnom razvoju, prema `docs/PROJECT_SPECIFICATION.md`)

Ovo je kratki operativni dokument koji se ažurira nakon svake završene podfaze. Ne sadrži kompletne verifikacijske izvještaje — za detalje vidjeti reference ispod. Status mora odražavati stvarno stanje projekta, ne planirano ili djelimično stanje predstavljeno kao završeno.

## Trenutna faza i podfaza

**Phase 01 — Tenant Architecture & Security je tehnički završena (01.1–01.7) i commitovana.** Podfaza **01.7 — Završna verifikacija i Final Cleanup & Closure** izvršena je u cijelosti 26.12.2026. i dokumentovana u `docs/phases/PHASE_01_7_VERIFICATION.md` (§1–§15 prvobitna verifikacija, §16 izvršene korekcije). Nema P0/P1 nalaza. Obje predložene P2 korekcije su izvršene uz prethodni backup i odobrenje vlasnika projekta — vidi "Otvoreni sigurnosni rizici" ispod za ono što i dalje ostaje otvoreno (nepromijenjeno, namjerno odgođeno). **Prvi stvarni Git commit za cjelokupan Phase 00/01 rad izvršen je 26.12.2026.** (`7ec04f69afcc6d4e630ca143df39d79050942f73`, 109 fajlova, lokalno na `main`, **nije pushovan**).

**Sljedeća planirana faza: Phase 01.8 — Design System & Application Layout** (umetnuta u roadmap 26.12.2026., vidi `DECISION_LOG.md` D-016) — isključivo vizuelni sloj prije Phase 02. Implementacija nije započeta.

## Posljednja završena podfaza

**01.7 — Završna verifikacija i Final Cleanup & Closure** (26.12.2026.), `docs/phases/PHASE_01_7_VERIFICATION.md`. Direktnim čitanjem koda, direktnim read-only upitima nad stvarnom MySQL bazom i izvršavanjem kompletnog Pest test suite-a potvrđeno da stvarno stanje odgovara dokumentovanom stanju iz 01.6. Nakon pregleda, korisnik je odobrio i izvršene su dvije ciljane korekcije podataka (rotacija remember-me tokena, `current_team_id` korisnika Irma) uz prethodni svjež backup i read-only poređenje punog sadržaja historijskih tabela sa backupom prije 01.6 (0 razlika u 314 redova). Prethodna podfaza: **01.6 — Legacy migracija, DB ograničenja i aktivacija stroge autorizacije** (25.12.2026.), `docs/phases/PHASE_01_6_VERIFICATION.md`.

## Sažetak implementiranih funkcionalnosti (Phase 01, kompletno)

- **Implementirano i automatizovano testirano:**
  - `AccessRole` enum, `TenantContext`, `ResolveTenant`, `ValidateAssignment` (app/Tenancy/*).
  - `ProductPolicy`, `InventoryPolicy`, `InventoryItemPolicy` + `EnforcesTenantAccess` Livewire trait.
  - `SaveInventory` akcija (transakciona, re-validira tenant/vlasništvo artikla iz pouzdanog izvora, ne iz Livewire snapshot-a).
  - Zatvoreni naslijeđeni Jetstream tokovi: registracija, pozivnice, switch tima, generičko dodavanje/uklanjanje člana, brisanje tima/korisnika.
  - Serverska projekcija nabavnih podataka — sakrivena od Employee uloge na SQL nivou, ne samo u Blade templateu.
  - DB ograničenja: `UNIQUE(teams.user_id)`, `UNIQUE(team_user.user_id)` + `NOT NULL`/`CHECK(role='employee')`, CASCADE→RESTRICT na products/inventories/inventory_items FK-ovima.
  - 157 uspješnih testova, 0 neuspjelih, 6 preskočenih, 661 assertion — potvrđeno identično u Phase 01.6 i ponovo u Phase 01.7 (prije i nakon Final Cleanup korekcija).

- **Aktivirano na stvarnoj bazi:**
  - `AccessControlServiceProvider` registrovan trajno u `bootstrap/providers.php` (ne samo za testove) — stroga autorizacija je jedino ponašanje aplikacije.
  - Sve migracije (18/18, uključujući tri iz 01.6) primijenjene na stvarnu MySQL bazu `inventura` — potvrđeno direktno u 01.7.
  - Legacy konflikt vlasništva razriješen na stvarnoj bazi (01.6).
  - **Novo u 01.7 Final Cleanup:** remember-me tokeni korisnika 1 (Ramiz) i 3 (Super Admin) poništeni; lokalna file sesija obrisana; `current_team_id` korisnika 2 (Irma) postavljen na NULL. Sve uz prethodni backup (`inventura_backup_phase017_pre_2026-12-26.sql`) i bez diranja lozinki, uloga, `is_active` statusa ili vlasničkih/članskih veza.

- **Ručno provjereno (u browseru, protiv stvarne MySQL baze, Phase 01.6):**
  - Super Admin login → prisilna promjena lozinke → `/admin` → 403 na `/products` i `/inventory`.
  - Vlasnik (Ramiz) login → ispravno vodi na `/inventory` sa stvarnim podacima (potvrdio korisnik lično).
  - Konobar uloga **nije** ručno provjerena na stvarnim podacima (nema stvarnog zaposlenika u bazi još) — samo automatizovano testirana na sintetičkim podacima. Prva stvarna provjera čeka Phase 03 (evidentirano kao odgođeno, vidi "Odgođeni zadaci" ispod).

- **Spremno za produkciju:** Ništa još — produkcijsko okruženje ne postoji, produkcijska spremnost je tek Phase 09/10. Trenutno radimo isključivo na lokalnom razvojnom okruženju.

## Posljednji rezultati testova

Pest suite (SQLite `:memory:`): **157 passed, 0 failed, 6 skipped, 661 assertions** — ponovo izvršeno i potvrđeno identično u Phase 01.7, i prije i nakon Final Cleanup korekcija realnih MySQL podataka (korekcije ne dodiruju test okruženje niti aplikacijski kod, pa je identičan rezultat očekivan, ne slučajan). `git diff --check` čist (bez whitespace grešaka).

## Stanje stvarne MySQL baze (lokalno razvojno okruženje)

Stvarna MySQL baza `inventura` (127.0.0.1:3307, MySQL 8.4.13) — jedina postojeća baza projekta, nema zasebne razvojne kopije trenutno:

| Tabela | Broj redova (nakon 01.7 Final Cleanup) |
|---|---:|
| users | 3 (Ramiz — vlasnik "Test kafe", `current_team_id=2`; Irma — bez tima, `current_team_id=NULL` od 01.7; Super Admin info@reunionagencija.com) |
| teams | 1 ("Test kafe", user_id=1) |
| team_user | 0 |
| team_invitations | 0 |
| products | 8 |
| inventories | 76 |
| inventory_items | 230 |

Poslovni podaci (products/inventories/inventory_items) nisu mijenjani nijednom od početka Phase 01 — potvrđeno u 01.7 ne samo brojem redova nego i punim read-only poređenjem sadržaja (svih kolona, svih 314 redova) protiv backupa snimljenog prije 01.6: **0 razlika**. Samo su `users`/`teams`/`team_invitations`, DB ograničenja, i (u 01.7 Final Cleanup) `users.remember_token`/`users.current_team_id` (za Irmu) mijenjani, uvijek uz prethodni backup.

**Backupi (svi van repozitorija, van Git-a):**
- `C:\Users\PC\Desktop\inventura_backup_2026-12-25.sql` (pre-Phase-01)
- `C:\Users\PC\Desktop\inventura_backup_phase016_pre_2026-12-25.sql` (neposredno prije 01.6 izmjena — korišten u 01.7 za poređenje historijskog sadržaja)
- `C:\Users\PC\Desktop\inventura_backup_phase017_pre_2026-12-26.sql` (neposredno prije 01.7 Final Cleanup korekcija)

## Neizvršene migracije

Nema — svih 18 migracija (uključujući tri iz 01.6) primijenjene su na stvarnu bazu, potvrđeno direktno (information_schema) u 01.7. Migracijski fajlovi su trenutno untracked u Gitu (nijedan commit još nije napravljen za Phase 01 rad — vidi "Git stanje" ispod).

## Poznati blokeri

Nema blokera za Git commit Phase 01. Otvorena poslovna pitanja koja blokiraju **buduće** faze navedena su u `docs/DECISION_LOG.md` (status "Otvoreno") i `docs/PROJECT_SPECIFICATION.md` §14.

## Privremene integracije

Nema. Nijedna eksterna integracija (plaćanje, email provider, itd.) nije uvedena.

## Otvoreni sigurnosni rizici

- **Konkurentno spremanje inventure nije zaključano** (poznato od Phase 01.5, potvrđeno i dalje otvoreno u 01.6 i 01.7) — DB ograničenja iz 01.6 ne adresiraju ovaj rizik. Odgođeno za Phase 05/09 (vidi "Odgođeni zadaci" ispod).
- **`CHECK(role='employee')` ponašanje pri nevalidnom upisu nije zasebno dokazano na izolovanoj MySQL bazi** — postojanje ograničenja je potvrđeno (`information_schema`), ali nijedan test nikad nije stvarno pokušao upis nevaljane neprazne uloge da potvrdi odbijanje. Ispravljeno u 01.7 (ranija tvrdnja da je NOT NULL test "dovoljan zamjenski dokaz" je bila netačna — povučena). Čeka zasebnu, eksplicitno odobrenu potrošnu MySQL bazu (Phase 09 ili ranije ako neka funkcionalnost to zatraži).
- ~~Irmin `users.current_team_id` pokazivao je na obrisan tim~~ — **Riješeno u 01.7 Final Cleanup** (26.12.2026.): postavljen na NULL, uz prethodni backup i read-only re-potvrdu nalaza prije upisa. `is_active` korisnika Irma nije mijenjan (deaktivacija zahtijeva zasebno odobrenje, nije zatražena).
- ~~Remember-me token korisnika 1 (Ramiz) nije bio rotiran nakon aktivacije stroge autorizacije u 01.6~~ — **Riješeno u 01.7 Final Cleanup**: remember-me tokeni korisnika 1 i 3 poništeni, lokalna file sesija obrisana. Lozinke, uloge i vlasničke veze nisu dirane.
- Svi P0 nalazi vezani za poslovnu logiku iz `docs/analiza.md` (F-01, F-02, F-03, F-09, F-10) **ostaju neriješeni** — namjerno, jer pripadaju Phase 05, ne Phase 01. Ne tretirati ih kao sigurnosni regres Phase 01 — Phase 01 je riješila tenant/autorizacijske nalaze (F-04, F-05 djelimično, F-07, F-08), ne finansijsku logiku.

## Odgođeni zadaci (evidentirano u 01.7 Final Cleanup, nisu implementirani)

| Zadatak | Odgođeno za |
|---|---|
| Ručna Employee verifikacija na stvarnim podacima (nema stvarnog zaposlenika još) | Phase 03 — Employee Management |
| Konkurentni upisi inventure (zaključavanje "posljednje inventure") | Phase 05 — Inventory Workflow & Business Logic |
| MySQL integracijski testovi na zasebnoj potrošnoj bazi (uključujući `CHECK(role='employee')` ponašanje) | Phase 09 — Quality Assurance & Security Audit, ili ranije ako neka funkcionalnost to konkretno zatraži |
| Poznati problemi finansijskih formula (F-01, F-02, F-03, F-09, F-10) | Phase 05 — Inventory Workflow & Business Logic |
| Čišćenje neaktivnih Blade predložaka (register/teams/switchable-team/team-invitation — fizički postoje, nijedna ruta ih ne koristi) | Tokom odgovarajućeg UI refactoringa (Phase 01.8 ili Phase 08) |

## Sljedeći konkretni zadatak

Commit je izvršen (vidi "Git stanje" ispod). Sljedeći zadatak: **Phase 01.8.1 — Vizuelni identitet i inspiracija** (vidi `PROJECT_ROADMAP.md`, `DECISION_LOG.md` D-016) — nije započet u ovoj sesiji, kako je i eksplicitno traženo.

## Reference na relevantne izvještaje

- `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` — plan cijele faze.
- `docs/phases/PHASE_01_1_VERIFICATION.md` do `PHASE_01_7_VERIFICATION.md` — verifikacije po podfazi.
- `docs/phases/PHASE_01_LEGACY_DATA_REPORT.md` — početni popis stvarnih podataka (01.1), prije rješavanja konflikta u 01.6.
- `docs/analiza.md` — izvorni tehnički i funkcionalni audit (Phase 00).

## Git stanje

**Commit izvršen 26.12.2026.**, nakon eksplicitnog odobrenja vlasnika projekta i šest pred-commit provjera (git status, git diff --check, potvrda izvršenih korekcija, potvrda 0 neuspjelih testova, potvrda PROJECT_STATUS.md/PROJECT_ROADMAP.md sadržaja, provjera da commit ne sadrži .env/kredencijale/SQL backupe/privremene skripte):

- Hash: `7ec04f69afcc6d4e630ca143df39d79050942f73`
- Poruka: "Implement tenant architecture, role-based access control and historical data protection"
- 109 fajlova (6392 insertions, 970 deletions)
- Grana `main`, lokalno ispred `origin/main` za 1 commit — **nije pushovan** (nije traženo).

Radno stablo je čisto (`nothing to commit, working tree clean`) neposredno nakon commit-a.
