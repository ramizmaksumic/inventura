# Phase 01.4 – Autentifikacija, status računa i kontrola pristupa

**25.12.2026. · Implementirano i provjereno u izolovanim testovima. Aktivacija na MySQL-u čeka Phase 01.6.**

## 1. Granica integracije

Samo tests/TestCase.php registruje AccessControlServiceProvider nakon provjere testne konfiguracije. Registracija određuje skup ruta i zamjenjuje RejectInactiveAccount u postojećoj web grupi. HTTP parametri, korisnik i podaci o objektu ne mogu birati režim. U razvojnoj aplikaciji ostaju tokovi iz Phase 01.3, uključujući prethodni dashboard i API. Nova zaštita tamo još nije aktivna. Ova međufaza nije spremna za produkciju.

## 2. Prijava i odredišta

Fortify zadržava postojeći pipeline, limite prijave i 2FA, CSRF, regeneraciju sesije i odjavu. Dodatna provjera koristi web provider za verifikaciju lozinke i eventualno ponovno hashiranje. Neaktivan račun dobija uobičajenu grešku prijave. Pri izazovu 2FA sesija pamti Laravelov otisak lozinke. Prije obrade koda ponovo se provjeravaju račun i otisak. Deaktivacija ili reset između koraka poništavaju izazov prije trošenja koda za oporavak.

Oba uspješna Fortify odgovora ponovo učitavaju račun. AuthenticatedRedirect odbacuje url.intended i donosi istu odluku kao /dashboard. JSON prijava vraća two_factor i nakon prijave redirect. Uspješan drugi korak vraća 204 s Location zaglavljem.

| Prioritet | Stanje | Odredište |
|---|---|---|
| 1 | Obavezna promjena | /change-password |
| 2 | Validan Super Admin | /admin, minimalna stranica uz Gate access-platform |
| 2 | Validan Owner ili Employee | /inventory |
| 2 | Nedostajuća ili konfliktna veza | /access-unavailable s odjavom |

ResolveTenant izvodi TenantContext iz svježih veza. Neaktivan vlasnik može ostati strukturno validan za aktivnog zaposlenika. Nema prebacivanja objekta, popravke veza ili automatskog kreiranja. ValidateAssignment ostaje zadužen za buduće dodjele. Ova faza ne dodjeljuje uloge.

## 3. Zaštita zahtjeva i sesija

1. U web grupi EnsureAccountAccess propušta odjavu i provjerava eventualni drugi korak. Za autentificirane zahtjeve ponovo čita korisnika, uključujući prijavu putem remember-me. Neaktivan račun gubi lokalnu sesiju uz novi CSRF token i odgovor 403.
2. Jetstream AuthenticateSession provjerava otisak sesije i remember-me kolačića. Slijedi provjera obavezne promjene, zatim validnosti konteksta. HTML se preusmjerava, JSON i Livewire pri odbijanju dobijaju 403. Landing i neutralna stranica ne zahtijevaju objekat. Dashboard sam određuje cilj.
3. Poslovne rute zahtijevaju auth i RequireTenant. Samo potvrđeni objekat postavlja se u memorijsku relaciju currentTeam. Platforma koristi zasebni Gate. API /api/user nakon auth:sanctum provjerava aktivnost, oznaku promjene i dodjelu te vraća samo ID i ime.
4. RequireTenant je persistentni Livewire middleware. Za Products i Inventory provjerava se i potpisani zapis identiteta, objekta i uloge tokom životnog ciklusa komponente. Promjena pripadnosti blokira staru formu čak i kada je novo članstvo validno. Stari snimci bez tog zapisa zahtijevaju ponovno učitavanje.

## 4. Privremena lozinka i reset

Do promjene su dostupni samo GET i POST /change-password i odjava. Forma ima CSRF zaštitu, a POST ograničenje šest pokušaja u minuti. Provjeravaju se trenutna lozinka, drugačija nova lozinka, potvrda i postojeća Fortify pravila. Transakcija zaključava korisnika, ponavlja provjere, sprema hash, uklanja oznaku, rotira remember token, opoziva Sanctum tokene i poziva logoutOtherDevices. Nakon uspjeha regeneriše se sesija i određuje novo odredište.

Ostale sesije se odbijaju pri sljedećoj provjeri otiska. Nema fizičkog brisanja svih redova sesija. Za buduću administrativnu deaktivaciju treba zajedno s promjenom statusa rotirati remember token, opozvati API tokene i ukloniti serverske sesije korisnika kako se stare sesije ne bi obnovile nakon reaktivacije.

Fortify reset ne aktivira račun i ne uklanja must_change_password. Ako oznaka ostane uključena, korisnik nakon prijave potvrđuje resetovanu lozinku i bira novu. Reset rotira remember token i događaj PasswordReset opoziva API tokene. Zahtjevi za link imaju jednaku poruku za postojeće i nepoznate adrese. Nevažeći token i nepoznata adresa pri resetu daju istu grešku.

## 5. Fajlovi ove faze

| Status | Putanje |
|---|---|
| Novo | app/Providers/AccessControlServiceProvider.php, app/Http/Controllers/AccessController.php |
| Novo | app/Http/Middleware/{EnsureAccountAccess,RequireTenant,RequireApiAccess}.php |
| Novo | app/Http/Responses/{AuthenticatedRedirect,ResetLinkResponse}.php, routes/access.php |
| Novo | resources/views/auth/{access-unavailable,change-temporary-password}.blade.php, resources/views/platform/home.blade.php |
| Novo | tests/Feature/Tenancy/{AccountAccess,CredentialFlow}Test.php i ovaj dokument |
| Izmjena | routes/web.php, routes/api.php, tests/TestCase.php |
| Izmjena | tests/Feature/{Authentication,PasswordConfirmation}Test.php, tests/Feature/Tenancy/{BlockedTeamFlows,RegistrationDisabled}Test.php |

## 6. Verifikacija

Prije pokretanja potvrđeni su testing, jedina konekcija sqlite, :memory: i prazna putanja main baze u PRAGMA database_list. Kompletan paket pokrenut je naredbom `php vendor/bin/pest --colors=never --compact`.

| Paket | Prošlo | Neuspješno | Preskočeno | Provjere |
|---|---:|---:|---:|---:|
| Phase 01.3 | 99 | 0 | 6 | 368 |
| Phase 01.4 | 126 | 0 | 6 | 568 |

Dodano je 27 slučajeva. Pokrivaju obje vrste prijave, TOTP i recovery kodove, promjenu statusa tokom sesije, zabrane po ulogama, pogrešan pokazivač objekta, gubitak i promjenu članstva, obaveznu lozinku, reset, API i očuvanje podataka pri odbijenom upisu. Postojeći testovi usklađeni su s novim odredištima, validnim vlasnikom i prekidom neaktivne sesije. Nema novih preskočenih testova. Nisu provedeni ručni testovi u browseru ni provjera zaključavanja na MySQL-u. Obje MySQL baze ostale su netaknute.

## 7. Naredni koraci

**Phase 01.5.** Uvesti Policies i ograničenje upita na potvrđeni objekat za pojedinačne artikle, inventure i stavke. Provjeravati ovlaštenje za svaku Livewire akciju i svaki dostavljeni ID. Kontrola pristupa grupi ruta sama ne pokriva ove provjere.

**Phase 01.6.** Nakon provjere backupa, odobrene migracije statusnih kolona i zasebno odobrene korekcije dvostrukog vlasništva korisnika 1 ponovo provjeriti veze i historijske podatke. U istom izdanju registrovati AccessControlServiceProvider u bootstrap/providers.php, ukloniti testnu registraciju, ostaviti samo stroge grane routes/web.php i routes/api.php te direktno koristiti EnsureAccountAccess u bootstrap/app.php umjesto stare klase i privremenog bindinga. Obnoviti cache konfiguracije i ruta, poništiti naslijeđene sesije i remember tokene te provjeriti prijavu svih uloga, 2FA, odjavu i Livewire u browseru prije otvaranja pristupa. Ne aktivirati na nekorigovanim podacima.
