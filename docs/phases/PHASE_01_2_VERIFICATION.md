# Inventura App – Phase 01.2 – Account Status, Access Roles & TenantContext

**25.12.2026. · Implementirano i provjereno na izolovanom SQLite okruženju**

Osnova su [specifikacija](../PROJECT_SPECIFICATION.md), [plan](PHASE_01_IMPLEMENTATION_PLAN.md), [pregled podataka](PHASE_01_LEGACY_DATA_REPORT.md) i [verifikacija 01.1](PHASE_01_1_VERIFICATION.md). Novi mehanizam nije uključen na postojeće poslovne rute.

## 1. Promjene i migracija

| Fajl | Promjena |
|---|---|
| `database/migrations/2026_12_25_010200_add_access_flags_to_users.php` | Nova aditivna migracija za users. down uklanja samo tri nove kolone. |
| `app/Models/User.php` | Boolean casts i skrivanje tri oznake u serijalizaciji. Postojeći fillable ostaje ograničen na ime, email i lozinku. |
| `app/Enums/AccessRole.php` | Novi enum SuperAdmin, Owner i Employee. Nema users.role. |
| `app/Tenancy/TenantContext.php` | Novi nepromjenjivi kontekst s privatnim konstruktorom. |
| `app/Tenancy/ResolveTenant.php` | Novi resolver za provjeru identiteta, statusa, vlasništva i članstva. |
| `app/Tenancy/ValidateAssignment.php` | Nova validacija prve dodjele u transakciji, bez upisa. |
| `app/Providers/AppServiceProvider.php` | Registracija scoped resolvera i zasebnog Gatea access-platform. |
| `tests/Feature/Tenancy/ResolveTenantTest.php` | Novi testovi zastavica, konteksta, Gatea i nepromijenjenih podataka. |
| `tests/Feature/Tenancy/ValidateAssignmentTest.php` | Novi testovi dozvoljenih i konfliktnih dodjela. |
| `tests/Unit/AssignmentTransactionTest.php` | Provjera odbijanja izvan automatske transakcije Feature testova. |
| `docs/phases/PHASE_01_2_VERIFICATION.md` | Ovaj izvještaj. |

Kolone su boolean sa zadanim vrijednostima is_super_admin=false, is_active=true i must_change_password=false. Nema automatske dodjele privilegija ni mapiranja ranijih uloga. Obaveza promjene lozinke je samo podatak za narednu fazu. Postojeće migracije nisu mijenjane. Migracija je izvršena samo unutar SQLite testova.

## 2. Pravila i životni ciklus

Poziv `app(ResolveTenant::class)->resolve()` koristi identitet iz Laravel autentifikacije. Za svaki poziv ponovo učitava korisnika i provjerava veze direktno u tabelama. Upiti za vlasništvo i članstva čitaju najviše dva reda jer je drugi već konflikt. Direktno čitanje pivota zadržava vidljivost nevažećih veza. Resolver ne koristi current_team_id, Jetstream currentTeam() ili parametre zahtjeva.

| Rezultat | Uslov za postojeći aktivni račun |
|---|---|
| SuperAdmin | Globalna oznaka, bez objekata i članstava. teamId je null. |
| Owner | Bez globalne oznake, jedan teams.user_id i nijedan pivot. |
| Employee | Bez globalne oznake i vlasništva, tačno jedan pivot sa strogo jednakom ulogom employee te objekat s validnim vlasnikom. |
| null | Gost, nestali ili neaktivni korisnik, nepoznata uloga, nepostojeći roditelj ili bilo koja nevažeća kombinacija. |

Za validnog vlasnika zaposlenikovog objekta primijenjena je stroga interpretacija istih Owner pravila. Deaktiviran vlasnik, vlasnik s više objekata, članstvom ili globalnom oznakom blokira i kontekst zaposlenika. Potvrditi ovu posljedicu prije uključivanja na rute.

Resolver se veže za jedan Laravel opseg zahtjeva. Ne kešira odluke ni Eloquent modele. TenantContext čuva samo userId, teamId i enum role. Pozivalac mora odbiti null, a za poslovni pristup tražiti i važeći teamId i odgovarajuću dozvolu. Ne čuvati kontekst u sesiji, statičkom stanju ili Livewire javnim poljima. Greške infrastrukture se ne pretvaraju u uspješnu autorizaciju.

Gate access-platform provjerava korisnika kojeg Laravel proslijedi Gateu, uključujući Gate::forUser. Nema globalnog Gate::before. Ova faza ne daje administratorski pristup poslovnim podacima i ne zamjenjuje buduću provjeru poslovnih ruta.

## 3. Buduće dodjele

ValidateAssignment::assertAssignable zahtijeva već otvorenu transakciju. Owner se provjerava prije kreiranja novog objekta, SuperAdmin bez objekta, Employee uz ID postojećeg objekta. Zaključavaju se redovi korisnika prema rastućem ID-u, uključujući vlasnika kod dodjele zaposlenika. Ponovo se provjeravaju status, globalna oznaka, obje vrste veza te identitet i valjanost vlasnika. Nevažeća dodjela daje DomainException, a izostanak transakcije LogicException.

Validacija ne dodjeljuje uloge, ne mijenja članstva i ne provjerava ovlaštenje budućeg izvršioca. Svi budući pisci moraju autorizovati operaciju, koristiti isti protokol zaključavanja i izvršiti upis unutar iste transakcije. Promjene postojećeg vlasništva i automatski popravak starih veza nisu obuhvaćeni.

## 4. Verifikacija

Prije testa potvrđeni su testing, samo sqlite, :memory: i main bez datoteke. Nema keširane konfiguracije. Postojeća zaštita iz 01.1 ostala je uključena. Pokrenut je kompletan paket komandom `php vendor/bin/pest --colors=never --compact --display-skipped`.

| Paket | Uspješni | Neuspješni | Preskočeni | Assertions |
|---|---:|---:|---:|---:|
| Početni 01.1 | 45 | 0 | 7 | 103 |
| Završni 01.2 | 80 | 0 | 7 | 245 |

Svih 35 novih slučajeva je prošlo. Preskočena su tri ranija API testa, tri testa isključene email verifikacije i test zabrane registracije dok je registracija uključena.

Testovi obuhvataju validne uloge, gosta, neaktivan i nestali račun, odsutne, višestruke i miješane veze, neispravne roditelje, nepoznate, prazne i stare admin/editor uloge, pogrešan i null pokazivač, pokušaj uticaja preko requesta, svježu provjeru statusa, životni ciklus, nepromjenjivost, mass assignment, serijalizaciju i Gate. Za vlasnika i zaposlenika evidentirani su samo SELECT upiti resolvera. Kod nevažećih veza upoređeni su snimci users, teams i team_user prije i poslije. Validacija dodjele provjerena je za sve tri uloge i izvan transakcije.

## 5. Ograničenja i Phase 01.3

- Nema promjene poslovnog opsega plana. Izabrana je scoped registracija resolvera uz svježi kontekst po pozivu. Postojeće Jetstream uloge ostaju netaknute.
- SQLite ne dokazuje MySQL zaključavanje pri paralelnim upisima. Za takvu provjeru potrebna je zasebna potrošna MySQL instanca. Nije korištena nijedna MySQL baza.
- Korisnik 1 prema posljednjem pregledu još ima dva objekta. Strogi resolver bi ga odbio. Objekat 1 nije brisan. Ne aktivirati strogi pristup nad tim podacima dok se odobreni postupak ne izvrši i provjeri. Prije korištenja novih pravila potrebna je i zasebno odobrena migracija ciljne baze.
- Phase 01.3 treba zatvoriti javnu registraciju, dodatne timove, promjenu objekta, prihvat starih pozivnica i opasne Jetstream akcije uz očuvanje profila, prijave, reseta i 2FA. Middleware, redirect, poslovne Policies, Livewire zaštita i finansijski obračuni ostaju izvan 01.2.
