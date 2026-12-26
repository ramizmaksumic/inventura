# Inventura App – Phase 01.1 – Provjera povrata i izolacije testova

**25.12.2026.** Probni povrat i provjera testne infrastrukture završeni su uspješno. Originalna baza nije mijenjana.

Osnova su [specifikacija](../PROJECT_SPECIFICATION.md), [plan](PHASE_01_IMPLEMENTATION_PLAN.md) i [pregled naslijeđenih podataka](PHASE_01_LEGACY_DATA_REPORT.md). Odluke ispod razrješavaju ranije otvorena pitanja o testnim objektima.

## 1. Potvrđene odluke

| Predmet | Odluka i stanje |
|---|---|
| 1 – Kafe Ramiz | Prazan testni objekat za naknadno uklanjanje. Još postoji. |
| 2 – Test kafe | Ostaje sa svim podacima. Vlasnik je korisnik 1. |
| 3 – Irma's Team | Ostaje za provjeru izolacije. Vlasnik je korisnik 2. |
| Pozivnica | Sačuvana. Prihvatanje treba naknadno onemogućiti. |
| Super Admin i zaposlenik | Super Admin bit će zaseban novi račun. Testni zaposlenik kreirat će se naknadno. Nisu dodani u MySQL. |

Predložene početne vrijednosti budućih kolona su is_super_admin=false, is_active=true i must_change_password=false. Kolone nisu uvedene. Nema izmjena korisnika, autorizacije, finansijskih obračuna ili poslovnog koda.

## 2. Backup i probni povrat

Pronađen je `C:\Users\PC\Desktop\inventura_backup_2026-12-25.sql`, veličine 43.936 bajtova. Potvrđena je lokalna instanca 127.0.0.1:3307, MySQL 8.4.13 i izvorna baza inventura. Prije kreiranja ponovo je provjereno da inventura_restore_check ne postoji.

Dump sadrži 16 definicija InnoDB tabela i osam INSERT naredbi. Nisu nađene direktive USE, CREATE DATABASE, DROP DATABASE ni kvalifikovani nazivi izvorne baze koji bi preusmjerili povrat. Dump sadrži DROP TABLE, zaključavanja i verzijske direktive. Ne pokretati cijeli fajl nad originalom.

Za probni povrat korištena je zasebna konekcija bez višestrukih naredbi. Iz dumpa su izdvojene samo provjerene definicije tabela i vrijednosti redova. Definicije su prije povrata upoređene s izvornim SHOW CREATE TABLE. Preskočene su naredbe brisanja, zaključavanja i ostale direktive dumpa. Nakon kreiranja i potvrde odredišta svi CREATE TABLE i INSERT izričito su usmjereni na inventura_restore_check. Roditelji su učitani prije zavisnih tabela, a redovi unutar transakcije. Obnovljena baza je zadržana i nije testna baza za Pest.

## 3. Poređenje podataka

| Tabela | Očekivano | inventura | inventura_restore_check | Sadržaj |
|---|---:|---:|---:|---|
| users | 2 | 2 | 2 | Jednak |
| teams | 3 | 3 | 3 | Jednak |
| team_user | 0 | 0 | 0 | Jednak |
| team_invitations | 1 | 1 | 1 | Jednak |
| products | 8 | 8 | 8 | Jednak |
| inventories | 76 | 76 | 76 | Jednak |
| inventory_items | 230 | 230 | 230 | Jednak |

Svih 16 tabela ima jednake redove. Poređenje je u memoriji obuhvatilo sve kolone i redove nezavisno od redoslijeda, uključujući ID-eve, vlasništva, autore, roditeljske veze, cijene, količine, volumene i datume. Nisu ispisivane vrijednosti osjetljivih polja. Dodatno su se podudarale četiri stavke cachea, 14 migracija i sedam praznih sistemskih tabela.

U 14 definicija SHOW CREATE TABLE obnovljena baza eksplicitno navodi CHARACTER SET utf8mb4 uz COLLATE. Nakon normalizacije te razlike sve definicije, uključujući indekse i strane ključeve, podudaraju se. Nezavisna provjera information_schema.columns potvrdila je jednake tipove, skupove znakova, kolacije, dozvoljene NULL vrijednosti, podrazumijevane vrijednosti i dodatne atribute. Poređenje je ponovljeno poslije Pest testova s istim rezultatom. Nad izvornom bazom izvršena su samo čitanja.

## 4. Izolacija i izmijenjeni fajlovi

PDO SQLite je dostupan. Nije bilo instalacije paketa. Originalni .env nije mijenjan.

| Fajl | Promjena |
|---|---|
| `phpunit.xml` | Prisilno postavlja testing, sqlite, :memory: i prazan DB_URL. |
| `.env.testing` | Odvojene testne postavke bez stvarnih pristupnih podataka. Cache, sesije i pošta koriste array, red poslova sync. |
| `tests/TestCase.php` | Učitava testno okruženje, odbija cache konfiguracije ili nedostajući testni fajl. Odmah nakon učitavanja konfiguracije, prije providera, provjerava cilj i ostavlja samo izolovani SQLite. Generiše privremeni aplikacijski ključ u memoriji. Nakon bootstrapa provjerava efektivnu konekciju, PDO driver i SQLite sheme. |
| `tests/Pest.php`, `tests/IsolatedRefreshDatabase.php` | Feature testovi koriste zaštićeni RefreshDatabase. Provjera je prva u beforeRefreshingDatabase i ponavlja se nakon vraćanja keširane PDO konekcije prije migracije ili transakcije. |
| `database/factories/TeamFactory.php`, `database/factories/UserFactory.php` | Sintetička stanja venue, owner, employeeOf, withoutTeam i legacyMultipleTeams. |
| `tests/Support/TenantFixtures.php` | Jedan ili dva nezavisna objekta s vlastitim vlasnikom i zaposlenikom. |
| `tests/Feature/Tenancy/LegacyTopologyTest.php` | Provjera sintetičkih članstava, korisnika bez objekta i dvostrukog vlasništva. |
| `tests/Feature/DatabaseIsolationTest.php` | Provjera SQLite konekcije i odbijanja pogrešnog drivera, datoteke, URL-a i dodatne konekcije. |
| `docs/phases/PHASE_01_1_VERIFICATION.md` | Ovaj izvještaj. |

Prije pokretanja testa zaseban Laravel bootstrap potvrdio je testing, jedinu konekciju sqlite, bazu :memory: i main bez datoteke. Dva negativna pokušaja s DB_URL i MySQL konfiguracijom odbijena su prije konekcije. Zaštita pokriva Laravel testnu infrastrukturu. Budućim testovima ne dodavati direktne vanjske PDO konekcije. Za testiranje MySQL ograničenja kasnije koristiti posebno izolovan proces i potrošnu bazu, nikada razvojnu ili obnovljenu.

## 5. Rezultati Pest testova

| Izvršavanje | Uspješni | Neuspješni | Preskočeni | Provjere |
|---|---:|---:|---:|---:|
| Postojeći paket prije novih testova | 37 | 0 | 7 | 69 |
| Prvi prošireni paket | 44 | 1 | 7 | 102 |
| Završni paket | 45 | 0 | 7 | 103 |

Prvi novi test pogrešno je zahtijevao samo jednu shemu nakon migracija. SQLite može otvoriti internu temp shemu. Konačna provjera dopušta samo main i opcionu temp bez datoteke. Dodatne sheme i baze na disku se odbijaju. Nije mijenjana poslovna logika.

Tri testa API tokena preskočena su zbog isključene Jetstream API podrške, tri zbog isključene verifikacije emaila i jedan jer je registracija još omogućena. Završna naredba bila je `php vendor/bin/pest --colors=never --compact --display-skipped`. Provjera git diff --check nije prijavila probleme.

## 6. Preporuka za Phase 01.2

Može se započeti razvoj statusa računa, izvedenih uloga i TenantContext na sintetičkim podacima. Testovi topologije potvrđuju odnose, ali još ne dokazuju poslovnu autorizaciju. Korisnik 1 još posjeduje dva objekta. Prije aktiviranja strogog resolvera na stvarnim podacima i UNIQUE(teams.user_id) zasebno provjeriti da je objekat 1 i dalje prazan, provjeriti backup, odobriti i izvršiti planirano uklanjanje te ponoviti provjere veza i očuvanja historije. Ne koristiti current_team_id kao dokaz ovlaštenja.
