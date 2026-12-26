# Inventura App — Tehnički i funkcionalni audit

**Datum audita** 25.12.2026.  
**Cilj** Procjena spremnosti za produkcijski multi-tenant SaaS proizvod za ugostiteljstvo.

Tokom audita pregledani su izvorni kod, konfiguracija, metapodaci instaliranih paketa i lokalno okruženje. Nisu mijenjani fajlovi, instalirani paketi, pokretani Artisan, migracije, aplikacija, browser ili automatski testovi. Baza nije otvarana niti mijenjana. Git provjera na kraju audita nije pokazala izmjene. Ovaj dokument je naknadno izrađen na zahtjev korisnika. Ne sadrži lozinke ni ključeve.

Reference su relativne u odnosu na korijen projekta i odnose se na stanje u trenutku audita. Za migracije navedene samo imenom ili vremenskom oznakom vrijedi direktorij `database/migrations/` i datum `2026_03_08_`. Za skraćene nazive inventurnih komponenti vrijedi `app/Livewire/Inventory/`, a za njihove predloške `resources/views/livewire/inventory/`.

## 1. Executive summary

**Odluka je nastaviti razvoj postojećeg projekta. Produkcija još nije preporučljiva.** Laravel 12, Livewire 3, Jetstream, Fortify i Tailwind CSS pružaju dobru osnovu. Postoje registracija, timovi, katalog, unos, historija i dashboard. Poslovni obračuni, integritet dokumenata, izolacija podataka i autorizacija zahtijevaju doradu prije rada sa stvarnim finansijskim evidencijama.

### 1.1. Procjena zrelosti

| Oblast | Spremnost | Ocjena |
|---|---:|---|
| Tehnološka osnova | 85% | Vrlo dobra |
| Autentifikacija | 75% | Dobra |
| Multi-tenant arhitektura | 45% | Djelimična |
| Upravljanje objektima | 35% | Nedovršeno |
| Upravljanje korisnicima | 60% | Djelimično |
| Upravljanje artiklima | 45% | Nedovršeno |
| Unos inventure | 50% | Osnovna implementacija |
| Poslovni obračuni | 20% | Kritično |
| Dashboard i statistika | 30% | Nepouzdano |
| Historija inventura | 45% | Djelimična |
| Izvještaji i izvoz | 0% | Nedostaje |
| Sigurnost poslovnih podataka | 35% | Nedovoljna |
| UI/UX | 45% | Potrebna dorada |
| Testovi poslovne logike | 0% | Nedostaju |
| Produkcijska infrastruktura | 20% | Nepotvrđena |

**MVP 40–45%, javna produkcija 25–30%.** Ovo su okvirne stručne procjene. Nema izvršnih mjerenja, izračuna testne pokrivenosti niti potvrde rada servera.

### 1.2. Registar najvažnijih nalaza

| ID | Prioritet | Nalaz | Poglavlje |
|---|---|---|---|
| F-01 | P0 | Rast zaliha pogrešno se obračunava kao manjak | 9 |
| F-02 | P0 | Svako smanjenje zaliha smatra se prodajom | 9 |
| F-03 | P0 | Historijske inventure koriste trenutne cijene | 13 |
| F-04 | P0 | Brisanje korisnika može obrisati njegove inventure | 15 |
| F-05 | P0 | Spremanje inventure nema DB transakciju | 11 |
| F-06 | P0 | Nedostaje serverska validacija inventurnih vrijednosti | 11 |
| F-07 | P0 | Nedostaje autorizacija poslovnih operacija | 7, 15 |
| F-08 | P0 | Rizik miješanja podataka pri promjeni tima | 15 |
| F-09 | P0 | Obračun litara zanemaruje zapreminu i dozu | 10 |
| F-10 | P0 | Prva inventura daje pogrešnu vrijednost lagera na dashboardu | 12 |
| F-11 | P1 | Nema Draft i Final statusa | 14 |
| F-12 | P1 | Nema ulaza robe i otpisa | 9 |
| F-13 | P1 | Nakon prijave otvara se Jetstream početna stranica | 6 |
| F-14 | P1 | Nedostaju testovi poslovne logike | 19 |
| F-15 | P1 | N+1 pri spremanju inventure | 16 |
| F-16 | P1 | Nema uređivanja i arhiviranja artikala | 8 |
| F-17 | P1 | Neuneseno stanje nije odvojeno od prebrojanog | 11 |

### 1.3. Preporuka

Zadržati tehnološku osnovu. Prvo zaštititi poslovne podatke i utvrditi pravila obračuna, potom dovršiti poslovne tokove, mobilni prikaz i produkcijsku infrastrukturu. Potpuno ponovno pisanje projekta nije opravdano pregledanim nalazima.

## 2. Metodologija i klasifikacija

| Status | Značenje |
|---|---|
| IMPLEMENTED | Pregledani kod sadrži zaokruženu implementaciju |
| PARTIAL | Postoji dio funkcionalnosti, ali nedostaju važne operacije |
| MISSING | Implementacija nije pronađena ili je isključena |
| BUGGY | U kodu je vidljiva greška ili poslovna nelogičnost |
| UNVERIFIED | Potrebna je provjera tokom izvršavanja ili u infrastrukturi |

IMPLEMENTED ne potvrđuje uspješan rad u stvarnom okruženju. Struktura baze izvedena je iz migracija. Primjeri obračuna izvedeni su iz formula bez pristupa korisničkim podacima.

| Prioritet | Značenje |
|---|---|
| P0 | Kritično, blokira produkciju |
| P1 | Potrebno za MVP |
| P2 | Unapređenje nakon MVP-a |
| P3 | Opcionalna buduća funkcionalnost |

## 3. Tehničko okruženje

### 3.1. Backend i lokalna kompatibilnost

Lokalni PHP CLI 8.4.25 zadovoljava zahtjev projekta ^8.2. Node.js 24.20.0 zadovoljava deklarisane zahtjeve Vitea i Laravel Vite plugina. Dostupni su PDO, pdo_mysql, pdo_sqlite, BCMath, Mbstring, OpenSSL, Curl, Fileinfo, Intl, GD, DOM, XML, ZIP i Tokenizer. BCMath može pomoći pri preciznim finansijskim obračunima. Pokretanje Laravela, web PHP okruženje, sve izvršne putanje i konekcija na MySQL ostaju UNVERIFIED.

Izvori su `composer.json:11–29`, `vendor/composer/platform_check.php:7–8` i `composer.lock:1315–1316,1378–1379,1600–1601,1725–1726,2474–2475`.

### 3.2. Composer

U `vendor/composer/installed.json` pronađeno je 137 paketa. Lock sadrži 88 produkcijskih i 49 razvojnih paketa. Poređenje naziva i verzija nije pokazalo odstupanja.

| Produkcijski paket | Instalirano | Namjena |
|---|---|---|
| doctrine/dbal | 4.4.2 | Struktura baze |
| laravel/framework | 12.53.0 | Framework |
| laravel/jetstream | 5.4.0 | Timovi, članovi, profil |
| laravel/sanctum | 4.3.1 | API autentifikacija |
| laravel/tinker | 2.11.1 | Interaktivni razvoj |
| livewire/livewire | 3.7.11 | Reaktivne komponente |
| laravel/fortify | 1.35.0 | Autentifikacija, indirektna zavisnost |

| Direktni razvojni paket | Instalirano |
|---|---|
| fakerphp/faker | 1.24.1 |
| laravel/pail | 1.2.6 |
| laravel/pint | 1.27.1 |
| laravel/sail | 1.53.0 |
| mockery/mockery | 1.6.12 |
| nunomaduro/collision | 8.9.1 |
| pestphp/pest | 3.8.5 |
| pestphp/pest-plugin-laravel | 3.2.0 |

Nisu pronađene posebne direktne zavisnosti za PDF, Excel, pretplate, napredni audit log, automatski backup ili dodatni sistem poslovnih privilegija. Neke potrebe moguće je pokriti Laravelom ili vlastitom implementacijom. Aktuelna sigurnosna upozorenja za pakete nisu provjeravana.

### 3.3. Frontend

Blade, Livewire 3, Alpine.js direktive, Tailwind CSS, PostCSS, Vite i Axios čine frontend.

| Direktni NPM paket | Verzija |
|---|---|
| @tailwindcss/forms | 0.5.11 |
| @tailwindcss/typography | 0.5.19 |
| @tailwindcss/vite | 4.2.1 |
| autoprefixer | 10.4.27 |
| axios | 1.13.6 |
| concurrently | 9.2.1 |
| laravel-vite-plugin | 2.1.0 |
| postcss | 8.5.8 |
| tailwindcss | 3.4.19 |
| vite | 7.3.1 |

U `node_modules/.package-lock.json` nalazi se 156 zapisa. Poređenje s `package-lock.json` nije pokazalo odstupanja instaliranih verzija niti nedostajuće obavezne zapise.

**P2 — Tailwind.** Instalirani su Tailwind 3.4.19 i Vite plugin za Tailwind 4.2.1. Aktivna konfiguracija koristi PostCSS, dok Vite ne učitava taj plugin. Moguće je da je ostao od pokušaja prelaska na novu verziju. Odabrati jednu konfiguraciju. Greška builda nije potvrđena. Postoje `public/build/assets/` i `public/build/manifest.json`. Njihova aktuelnost je UNVERIFIED.

Izvori su `package.json:5–19`, `vite.config.js:1–11`, `postcss.config.js:1–6` i `resources/js/app.js:1`.

### 3.4. Baza i konfiguracija

| Parametar | Lokalno stanje |
|---|---|
| Okruženje i debug | local, uključen debug |
| Baza | MySQL, port 3306, strict uključen u konfiguraciji |
| Sesije | file |
| Cache i queue | database |
| Mail | log |
| Logging | stack / single, nivo debug |
| Vremenska zona | UTC |

Izvori su `.env:2–4,18–25,30–50`, `config/database.php:19,46–61`, `config/app.php:68`, `config/logging.php:55–72` i `config/session.php:172–202`.

- **P0** Isključiti debug u produkciji.
- **P1** Osigurati stvarnu isporuku emaila, rotaciju logova i lokalni poslovni datum. UTC oko ponoći može dati pogrešan datum za objekat.
- **P2** Pripremiti zajedničke sesije za više servera i procijeniti opterećenje baze zbog cachea i reda poslova.

Verzija servera, stvarna šema, izvršene migracije, sadržaj i broj zapisa ostaju UNVERIFIED.

## 4. Arhitektura aplikacije

### 4.1. Organizacija koda

`app/Actions/Fortify` i `app/Actions/Jetstream` sadrže operacije računa i timova. `app/Http/Controllers` sadrži osnovni Controller. Poslovni ekrani su Livewire komponente Inventory/Create, Dashboard, Date, Show i Products/Index. Tu su još Models, Policies/TeamPolicy, Providers i View/Components. Blade predlošci obuhvataju autentifikaciju, profil, timove, API, landing, poslovne ekrane, zajedničke komponente i više layouta.

**P1** Poslovna pravila su rasuta po komponentama i Blade predlošcima. Nisu pronađeni izdvojeni servisi za kreiranje i zaključivanje, razlike, vrijednost zaliha, konverzije, cijene, kretanje robe i provjeru poslovnih pravila. Već postoje različite formule za isti podatak.

Izvori su `Create.php:59–132`, `Dashboard.php:92–126`, `app/Livewire/Products/Index.php:30–67`, `show.blade.php:3–16,47–55` i `dashboard.blade.php:74–85`.

### 4.2. Modeli i relacije

| Fajl u app/Models | Odgovornost i relacije |
|---|---|
| User.php:14–23,30–46,71–74 | Jetstream timovi, trenutni tim, profil, tokeni i 2FA |
| Team.php:11–47 | Jetstream vlasnik i članovi, lični tim, događaji |
| Membership.php:7–14 | Pivot članstva |
| TeamInvitation.php:9–27 | Pozivnica pripada timu |
| Product.php:7–26 | Artikal pripada timu |
| Inventory.php:8–29 | Pripada timu i autoru, ima više stavki |
| InventoryItem.php:7–30 | Pripada inventuri i artiklu |

Korisnik može biti vlasnik i član više timova. Tim ima artikle i inventure preko team_id. Stavka spaja inventuru i artikal.

**P1** Nedostaju zaseban objekat za višeposlovnički model, ulazi, otpisi, historijske cijene, evidencija zaključivanja, poslovni audit log i eksplicitni castovi finansijskih polja. **P2** Nedostaju povratne relacije Team prema artiklima i inventurama, Product prema stavkama te model smjena.

### 4.3. Migracije

Postoji 14 migracija za korisnike, sesije, cache, poslove, 2FA, tokene, timove, članstva, pozivnice, artikle, inventure i stavke. Članstva imaju jedinstven par team_id/user_id, pozivnice team_id/email. Vidjeti `083747_create_team_user_table.php:16–21` i `083748_create_team_invitations_table.php:16–21`.

| Tabela | Predviđena struktura |
|---|---|
| products | id BIGINT, team_id FK, name VARCHAR, barcode nullable, unit_type VARCHAR default piece, package_volume i dose_size DECIMAL(8,3) nullable, doses_per_package INTEGER nullable, purchase_price i sell_price DECIMAL(10,2) nullable, category VARCHAR nullable, timestamps |
| inventories | id BIGINT, team_id FK, inventory_date DATE, created_by FK users, timestamps |
| inventory_items | id BIGINT, inventory_id i product_id FK, quantity, previous_quantity i difference INTEGER nullable, volume, previous_volume i volume_difference DECIMAL(10,3) nullable, timestamps |

Relevantne migracije u `database/migrations/`:

- `2026_03_08_085343_create_products_table.php:14–26`
- `2026_03_08_112732_add_units_to_products_table.php:14–30`
- `2026_03_08_090509_create_inventories_table.php:14–24`
- `2026_03_08_090607_create_inventory_items_table.php:14–30`
- `2026_03_08_120029_add_volume_to_inventory_items.php:14–18,24–28`
- `2026_03_08_122651_update_inventory_items_nullable.php:14–22,28–31`

**P0** Stavke ne čuvaju tadašnje cijene, naziv, jedinicu, zapreminu i dozu. Nema garancije da artikal i inventura pripadaju istom timu.

**P1** Nedostaju status, vrijeme i autor zaključivanja, veza prema prethodnoj inventuri, poslovni period, napomena, broj dokumenta i verzija. Postoji datum bez pravila poslovnog perioda. Nema jedinstvenog para inventory_id/product_id, ograničenja jedinice, nenegativnih cijena i količina ili pozitivne zapremine i doze. Zadnje dvije navedene migracije imaju nezavršen down(), što otežava povratak na prethodnu šemu.

### 4.4. Rute i middleware

| Ruta | Implementacija | Zaštita |
|---|---|---|
| / | landing | Javno |
| /dashboard | Jetstream predložak | auth:sanctum, auth_session, verified |
| /products | Products/Index | auth |
| /inventories/create | Inventory/Create | auth |
| /inventory | Inventory/Dashboard | auth |
| /inventories/date | Inventory/Date | auth |
| /inventory/{inventory} | Inventory/Show | auth i provjera tima pri mount |
| /api/user | Trenutni korisnik | auth:sanctum |
| /up | Laravel health endpoint | Framework |

Izvori su `routes/web.php:10–49`, `routes/api.php:6–8`, `bootstrap/app.php:7–18`. Poslovni kontroleri nisu neophodni uz Livewire. **P1** Ujednačiti jedninu i množinu u rutama i jasno odvojiti dashboard, listu, unos i detalje.

## 5. Funkcionalni audit

| Funkcionalnost | Status | Prioritet | Nalaz |
|---|---|---|---|
| Registracija | IMPLEMENTED | — | Fortify i lični tim |
| Prijava | IMPLEMENTED | — | Fortify |
| Odjava | IMPLEMENTED | — | POST i CSRF |
| Promjena lozinke | IMPLEMENTED | — | Jetstream/Fortify |
| Reset lozinke | PARTIAL | P1 | Lokalni mail ide u log |
| Verifikacija emaila | MISSING | P1 | Isključena |
| 2FA | IMPLEMENTED | P2 | Konfiguracija i korisnički tok |
| Profil | IMPLEMENTED | — | Jetstream |
| Brisanje računa | BUGGY | P0 | Rizik gubitka dokumenata |
| Kreiranje tima | IMPLEMENTED | — | Jetstream |
| Promjena aktivnog tima | PARTIAL | P1 | Izvan poslovnog layouta |
| Upravljanje objektima | PARTIAL | P1 | Tim može predstavljati objekat |
| Više objekata jedne firme | MISSING | P1 | Nema hijerarhije |
| Pozivanje članova | PARTIAL | P1 | Potrebna isporuka emaila |
| Uklanjanje članova | IMPLEMENTED | — | Jetstream |
| Poslovne uloge | PARTIAL | P0 | Nedostaju provjere |
| Dodavanje artikala | PARTIAL | P1 | Validacija je P0 |
| Pregled artikala | IMPLEMENTED | — | Paginacija |
| Pretraga artikala | IMPLEMENTED | — | Livewire |
| Uređivanje artikala | MISSING | P1 | Nema metode ni forme |
| Arhiviranje artikala | MISSING | P1 | Nema statusa |
| Brisanje artikala kroz UI | MISSING | P2 | Potrebno očuvati historiju |
| Barkod | PARTIAL | P2 | Samo kolona |
| Kategorije | PARTIAL | P1 | Slobodni tekst |
| Komadi | PARTIAL | P1 | Osnovni unos |
| Litri | BUGGY | P0 | Nepouzdano vrednovanje |
| Zapremina boce | PARTIAL | P1 | Čuva se |
| Veličina doze | PARTIAL | P1 | Čuva se |
| Broj doza | PARTIAL | P1 | floor izračun |
| Kreiranje inventure | PARTIAL | P0 | Bez transakcije i validacije |
| Grupisanje po kategorijama | IMPLEMENTED | — | Blade i Alpine |
| Unos pomoću +/− | IMPLEMENTED | — | Alpine |
| Ručni unos | PARTIAL | P1 | Bez serverske provjere |
| Poređenje s prethodnom | BUGGY | P0 | Suprotni predznaci |
| Vrijednost zaliha | BUGGY | P0 | Prva inventura i novi artikli |
| Prodaja | BUGGY | P0 | Smanjenje tretirano kao prodaja |
| Manjak | BUGGY | P0 | Rast tretiran kao manjak |
| Ulaz robe | MISSING | P1 | Nema evidencije |
| Otpis | MISSING | P1 | Nema evidencije |
| Draft | MISSING | P1 | Nema statusa |
| Final | MISSING | P1 | Nema zaključivanja |
| Automatsko spremanje | MISSING | P1 | Nema privremenog spremanja |
| Historija | PARTIAL | P1 | Lista postoji |
| Pretraga datuma | PARTIAL | P1 | Tekstualna pretraga |
| Detalji inventure | BUGGY | P0 | Trenutne cijene |
| PDF | MISSING | P1 | Nema implementacije |
| Excel/CSV | MISSING | P2 | Nema implementacije |
| Dashboard | BUGGY | P0 | Nepouzdana statistika |
| Grafikoni | MISSING | P2 | Nema implementacije |
| Audit log | MISSING | P1 | Nema poslovne evidencije izmjena |
| SaaS pretplate | MISSING | P2 | Nema aktivacije planova i naplate |
| Landing stranica | IMPLEMENTED | — | Javna prezentacija |
| Mobilna upotrebljivost | UNVERIFIED | P1 | Potreban browser |
| Izvršavanje aplikacije | UNVERIFIED | P1 | Nije pokretana |

## 6. Autentifikacija i upravljanje korisnicima

### 6.1. Registracija i prijava — IMPLEMENTED

Fortify validira registraciju, hashira lozinku i u transakciji kreira korisnika i njegov lični tim. Forma ima CSRF zaštitu. Prijava i pokušaji 2FA ograničeni su na pet u minuti prema odgovarajućem ključu.

Izvori su `app/Actions/Fortify/CreateNewUser.php:20–51`, `resources/views/auth/register.blade.php:7–30`, `config/fortify.php:147–152` i `app/Providers/FortifyServiceProvider.php:36–45`.

**P1 — Početna stranica.** `config/fortify.php:76` postavlja home na /dashboard. `routes/web.php:19–21` vraća dashboard iz `resources/views/dashboard.blade.php:8–11`, gdje se učitava x-welcome. `resources/views/components/welcome.blade.php:5–11` prikazuje standardnu Jetstream dobrodošlicu. Poslovni dashboard je na /inventory. Novi korisnik može završiti bez jasnog ulaska u poslovni dio. Objediniti početnu stranicu i navigaciju.

### 6.2. Verifikacija emaila — MISSING

U `config/fortify.php:149` emailVerification je komentarisana, a `app/Models/User.php:5,14` ne implementira MustVerifyEmail. Middleware verified na /dashboard time ne zahtijeva verifikaciju za trenutni model. Poslovne rute koriste samo auth. **P1** Uvesti dosljednu verifikaciju i stvarnu isporuku emaila prije javne registracije.

## 7. Multi-tenant arhitektura i objekti

### 7.1. Trenutna izolacija

Jetstream Teams i zajednička baza sa team_id čine osnovu izolacije. Artikli i inventure filtriraju se prema aktivnom timu u `app/Livewire/Products/Index.php:71–79`, `Create.php:20–32`, `Dashboard.php:26–45` i `Date.php:22–32`. Izolacija svih operacija nije potvrđena.

### 7.2. Organizacija i objekti — PARTIAL

Korisnik može imati timove A, B i C, svaki kao zaseban objekat. Nema hijerarhije firme i poslovnica. Za ograničeni MVP jedan tim može predstavljati objekat. Ako se planiraju zajednički katalog, centralni pregled i naplata prema broju lokacija, preporuka je da Team predstavlja firmu, a zasebni objekti imaju svoje inventure, dostupne artikle i zaposlene. Odluku donijeti prije izmjena šeme.

### 7.3. Uloge i privilegije — P0

`app/Providers/JetstreamServiceProvider.php:48–59` definiše administratora sa create, read, update i delete te editora sa read, create i update. `app/Policies/TeamPolicy.php:24–74` daje pregled članovima i upravljanje uglavnom vlasniku. Kreiranje i promjenu tima vidi u `app/Actions/Jetstream/CreateTeam.php:22–30`, autorizaciju i slanje poziva u `app/Actions/Jetstream/InviteTeamMember.php:26–37`.

Poslovne komponente ne provjeravaju posebne dozvole za nabavne cijene, finansijske rezultate, dodavanje artikala, kreiranje inventure i historiju. Zaključivanje tek treba implementirati i zaštititi. Definisane Jetstream uloge same ne ograničavaju ove operacije.

**Predložena matrica prava**

| Operacija | Vlasnik | Menadžer | Radnik |
|---|---|---|---|
| Upravljanje objektima | Da | Ne | Ne |
| Upravljanje članovima | Da | Ograničeno | Ne |
| Pregled artikala | Da | Da | Da |
| Dodavanje artikala | Da | Da | Ne |
| Izmjena cijena | Da | Da | Ne |
| Pregled nabavnih cijena | Da | Da | Ne |
| Unos inventure | Da | Da | Da |
| Zaključivanje | Da | Da | Po ovlaštenju |
| Finansijski rezultati | Da | Da | Ne |
| Izvoz | Da | Da | Ne |
| Pretplata | Da | Ne | Ne |

## 8. Upravljanje artiklima

### 8.1. Postojeće mogućnosti

`app/Livewire/Products/Index.php:13–23,30–83` i `resources/views/livewire/products/index.blade.php:24–49,53–123,127–183` omogućavaju dodavanje, naziv, vrstu, kategoriju, zapreminu, dozu, nabavnu i prodajnu cijenu, broj doza, pretragu i paginaciju po 20 artikala.

### 8.2. P0 — Validacija

Na linijama 30–34 komponente samo name ima pravilo required. HTML type i step nisu dovoljni. Potrebna su sljedeća serverska pravila.

| Polje | Provjera |
|---|---|
| name | Obavezan string i maksimalna dužina |
| unit_type | Dozvoliti piece ili liter |
| purchase_price, sell_price | Numeričke, nenegativne, definisana preciznost i obaveznost prema obračunu |
| package_volume | Pozitivno za litarske artikle |
| dose_size | Pozitivno i najviše zapremina pakovanja |
| category | String ograničene dužine |
| doses_per_package | Pouzdan serverski izračun iz provjerenih parametara |

### 8.3. P1 — Uređivanje i arhiviranje

Komponenta dodaje i prikazuje artikle. Nema toka za ispravku naziva, promjenu cijene ili kategorije, privremeno povlačenje i prestanak prodaje. Dodati uređivanje i arhiviranje uz zaštitu historijskih dokumenata.

### 8.4. P2 — Barkod

`085343_create_products_table.php:19` sadrži barcode. Polje nije u formi, `app/Models/Product.php:9–21` niti u `app/Livewire/Products/Index.php:42–54`.

## 9. Poslovna logika

### 9.1. Komadni artikli

Ručni unos, povećanje i smanjenje za jedan i grupisanje po kategorijama postoje u `create.blade.php:26–51,68–93`. `Create.php:97–104` računa prethodno minus trenutno.

| Artikal | Prethodno | Trenutno | Sačuvana razlika |
|---|---:|---:|---:|
| Coca-Cola | 100 | 80 | 20 |
| Sprite | 50 | 60 | −10 |
| Fanta | 30 | 30 | 0 |

Razlika između brojanja pokazuje neto smanjenje. Bez kretanja robe nije moguće razdvojiti prodaju, otpis i manjak.

### 9.2. P0 — Predznak razlike

`Create.php:103,112` čuva prethodno minus trenutno, dok `Dashboard.php:107` i `dashboard.blade.php:80–84` računaju trenutno minus prethodno. Za 100 → 80 dokument pokazuje +20, a dashboard −20. Uvesti jednoznačne pokazatelje za promjenu stanja, evidentiranu prodaju, potrošnju, očekivano i stvarno stanje, manjak i višak. Svaki mora imati jednu formulu u svim pregledima.

### 9.3. P0 — Pogrešan obračun prodaje

`Dashboard.php:109–115` svako negativno odstupanje pretvara u prodaju formulom abs(razlika) × prodajna cijena.

| Primjer | Vrijednost |
|---|---:|
| Početna zaliha | 100 |
| Ulaz | 50 |
| Trenutno | 80 |
| Smanjenje prema dashboardu | 20 |
| Fizičko smanjenje uz ulaz | 70 |
| Cijena | 3 KM |
| Dashboard | 60 KM |
| Potencijalni promet ako je svih 70 prodano | 210 KM |

Razlika je 150 KM. Ni 210 KM nije potvrđena prodaja bez podataka o otpisu, prodaji i ostalim kretanjima.

### 9.4. P0 — Pogrešan obračun manjka

`Dashboard.php:117–121` pozitivan rezultat trenutno minus prethodno množi nabavnom cijenom i dodaje u todayShortage. Rast sa 50 na 70 komada po 2 KM prikazuje 40 KM manjka. To je potvrđena greška u formuli.

### 9.5. Preporučeni obračun

```text
Očekivano stanje = početno + ulaz + interni prijem
                   − evidentirana prodaja ili potrošnja − otpis − interni izlaz
Inventurna razlika = stvarno − očekivano
Manjak = max(0, −inventurna razlika)
Višak = max(0, inventurna razlika)
Vrijednost manjka = količina manjka × relevantna nabavna cijena
```

Nula znači slaganje. Bez POS integracije moguće je računati procijenjenu fizičku potrošnju kao početno + ulaz − završno − otpis ± ostala kretanja. Prikazati je odvojeno od potvrđene prodaje.

Za prvi MVP uključiti početnu inventuru, ulaze, otpis, završnu inventuru, fizičku potrošnju i procijenjenu prodajnu vrijednost potrošnje. Stvarni manjak zahtijeva nezavisno očekivano stanje. Za stvarni promet potrebna je evidencija prodaje ili POS integracija.

## 10. Litri, boce i doze

### 10.1. Broj doza — PARTIAL

`app/Livewire/Products/Index.php:36–40` koristi floor(package_volume / dose_size). Boca od 0,700 L uz dozu 0,030 L daje 23,333 doze, odnosno 23 pune i ostatak 0,010 L. Broj punih doza može biti informativan. Nije pronađena zasebna evidencija ostatka niti korištenje ovih parametara u vrednovanju.

### 10.2. P0 — Osnovica cijene

`Dashboard.php:123–124` i `show.blade.php:48–54` množe uneseni volumen nabavnom cijenom. Forma ne navodi da li je cijena po boci ili litru. Formula može biti ispravna za cijenu po litru.

| Viski, cijena po boci | Rezultat |
|---|---:|
| Zapremina boce | 0,7 L |
| Nabavna cijena | 35 KM |
| Stanje | 1,4 L odnosno 2 boce |
| Postojeći obračun 1,4 × 35 | 49 KM |
| Obračun po boci 1,4 / 0,7 × 35 | 70 KM |
| Razlika | 21 KM |

Za potrošenih 0,300 L, dozu 0,030 L i cijenu 4 KM po dozi potencijalni iznos je 10 × 4 = 40 KM. Trenutna formula iz `Dashboard.php:109–115` daje 0,300 × 4 = 1,20 KM. Precizno definisati cjenovnu osnovicu i koristiti konverziju prije množenja.

### 10.3. Preporučene jedinice

| Artikal | Interna jedinica | Nabavna osnovica | Prodajna osnovica |
|---|---|---|---|
| Sok u limenci | Komad | Komad | Komad |
| Pivo u boci | Komad | Komad | Komad |
| Žestoko piće | Mililitar | Boca | Doza |
| Točeno pivo | Mililitar | Bure ili litar | Čaša |
| Vino | Mililitar | Boca ili litar | Čaša ili boca |

Za MVP preporučuje se volumen u cijelim mililitrima, s prikazom u litrima gdje je praktično.

### 10.4. P1 — Preciznost unosa

Baza podržava DECIMAL(10,3). `create.blade.php:98–118` koristi step 0.1 i toFixed(1). Dugmad mijenjaju stanje za 100 ml. Jedna doza može biti 30 ml, pola doze 15 ml, a dvije doze 60 ml. Serverske metode u `Create.php:134–169` zaokružuju na dvije decimale. Uskladiti unos, čuvanje i prikaz. Omogućiti unos punih boca i otvorenog ostatka. Tri boce od 0,7 L i otvorenih 250 ml daju 2.350 ml.

## 11. Kreiranje i spremanje inventure

### 11.1. Tok

`Create.php:20–132` učitava artikle aktivnog tima i kategorije, inicijalizuje prazne vrijednosti, pronalazi posljednju inventuru, kreira zaglavlje, prolazi kroz artikle, čita prethodna stanja, računa razlike, upisuje stavke i preusmjerava na dashboard.

### 11.2. P0 — Nema transakcije

`Create.php:67–73,115–127` prvo kreira zaglavlje, zatim stavku po stavku bez DB transakcije. Ako kod 300 artikala dođe do greške na 151. stavci, zaglavlje i prvih 150 stavki mogu ostati sačuvani. Takav dokument može postati osnova sljedećeg poređenja. Spremanje i zaključivanje moraju biti atomski.

### 11.3. P0 — Nema validacije

U `Create.php:59–127` nema serverske validacije cijelih komada, nenegativnih količina, raspona volumena, tipova podataka, obaveznosti stavki, pripadnosti objektu i dozvoljenog statusa dokumenta. Uvesti provjere prije upisa.

### 11.4. P1 — Prazno polje preuzima prethodno stanje

`Create.php:97–112` zamjenjuje null prethodnom količinom ili volumenom. Ako radnik unese 100 od 150 artikala, za ostalih 50 inventura može prenijeti prethodno stanje. Time se prikriva razlika između provjerenog nepromijenjenog stanja i neprebrojanog artikla.

| Predloženo stanje | Značenje |
|---|---|
| Nije pregledano | Nema potvrđene vrijednosti |
| Prebrojano | Vrijednost je unesena i potvrđena, uključujući nulu |
| Preneseno | Korisnik je svjesno potvrdio prethodnu vrijednost |

Prije zaključivanja prikazati nedovršene stavke.

### 11.5. P0 — Prva inventura

`Create.php:78–91,97–112` koristi nulu kada nema prethodnog stanja. Prvi unos 100 daje 0 − 100 = −100. Početno stanje treba evidentirati odvojeno ili razliku označiti neprimjenjivom.

### 11.6. P1 — Ponovljeno i paralelno spremanje

`create.blade.php:138–143` koristi wire:click="save". U `Create.php:59–132` nema jedinstvenog identifikatora operacije, pravila za paralelne inventure, kontrole ponovljenog zaključivanja ili provjere promjene prethodne inventure tokom unosa. Dvostruki klik i istovremeni zahtjevi ostaju UNVERIFIED.

## 12. Dashboard i statistika

### 12.1. Kartice

`Dashboard.php:26–64,92–126` i `dashboard.blade.php:2–37` prikazuju broj artikala, vrijednost lagera, prodano danas, manjak i vrijednost artikala. Broj artikala ima smislen osnovni izračun. Prodaja i manjak su pogrešno interpretirani, kako je opisano u poglavlju 9.

### 12.2. P0 — Prva inventura daje nulu

`Dashboard.php:92–96` prekida obračun ako nema dvije inventure. Primjer prve inventure daje sljedeće rezultate.

| Artikal | Stanje | Nabavna cijena | Vrijednost |
|---|---:|---:|---:|
| Coca-Cola | 100 | 1,50 KM | 150 KM |
| Pivo | 200 | 1,20 KM | 240 KM |
| Voda | 50 | 0,50 KM | 25 KM |
| Ukupno | | | 415 KM |

Dashboard zadržava 0 KM. Trenutnu vrijednost računati nezavisno od mogućnosti poređenja.

### 12.3. P0 — Novi artikli

`Dashboard.php:98–105` preskače artikal ako nedostaje današnja ili prethodna vrijednost. Novi artikal iz posljednje inventure zato može izostati iz trenutnog lagera.

### 12.4. P1 — Period statistike

`Dashboard.php:41–48` koristi latest()->take(2), što standardno sortira prema created_at. Nema provjere današnjeg ili jučerašnjeg datuma. Oba dokumenta mogu biti istog dana ili udaljena više dana. Definisati poslovni datum, vrijeme, smjenu i prethodni zaključeni dokument.

### 12.5. P1 — Vrijednost artikala

`Dashboard.php:33–34` sabira sell_price svih artikala bez količina, odnosno cijene po jednog primjerka. Zamijeniti pokazateljem sa jasnom poslovnom svrhom. Preporučene kartice su broj aktivnih artikala, nabavna vrijednost lagera, procijenjena prodajna vrijednost, potrošnja u periodu, ulaz, otpis, manjak kada postoji očekivano stanje i posljednja zaključena inventura.

## 13. Historija inventura

### 13.1. Lista — PARTIAL

`Date.php:17–36` i `date.blade.php:18–29,60–107` daju timsko filtriranje, pretragu, sortiranje, paginaciju po 10, datum, korisnika i link na pregled. **P1** whereDate sa like na linijama 28–30 pretražuje SQL datum, dok korisnik vidi d.m.Y. Placeholder na linijama 18–22 glasi „Pretraži artikle...“. Uvesti izbor datuma i filtere perioda, korisnika, objekta i statusa.

### 13.2. P0 — Detalji i historijske cijene

`Show.php:21–26` učitava stavke sa proizvodima preko with('product') i sortira po product_id. Eager loading je dobar. `show.blade.php:6–15,47–54` koristi trenutnu purchase_price ili nulu i trenutni unit_type.

Ako je 1. marta popisano 100 komada po 1,50 KM, dokument vrijedi 150 KM. Nakon promjene kataloške cijene na 2 KM isti pregled daje 200 KM, razliku od 50 KM bez izmjene dokumenta. UI za uređivanje cijene još ne postoji, ali svaka promjena drugim putem ili budućom funkcijom utiče na prikaz.

Pri zaključivanju sačuvati product_name, unit_type, purchase_price, sell_price, package_volume, dose_size, stock_value, difference_value i currency. Sačuvati osnovicu cijene i pravila potrebna za ponavljanje obračuna.

**P2** `show.blade.php:79–90` boju određuje prema difference čak i kada se prikazuje volume_difference. Koristiti odgovarajuću razliku za litre.

## 14. Draft i Final statusi — MISSING, P1

`app/Models/Inventory.php:10–14`, `090509_create_inventories_table.php:14–24` i `Create.php:59–132` podržavaju direktno spremanje bez statusa.

Predloženi tok je nova inventura → Draft → provjera potpunosti → potvrda → Final → izvještaj i osnova sljedećeg popisa.

**Draft** dozvoljava uređivanje, automatsko i privremeno spremanje, nastavak nakon prekida i pregled nedostajućih stavki. Isključiti ga iz zvanične statistike i izbora prethodne inventure.

**Final** zahtijeva serversku validaciju, transakcijsko zaključivanje, tadašnje cijene i parametre, korisnika i vrijeme zaključivanja. Zabraniti direktno uređivanje. Naknadne ispravke provoditi kontrolisanom korekcijom. Omogućiti PDF i historijski pregled.

## 15. Sigurnosni audit

### 15.1. Pregled

Autentifikacija i hashiranje imaju dobru osnovu. Postoje 2FA, framework podrška za CSRF i ograničavanje pokušaja prijave. Tenant filtriranje je djelimično. Autorizacija, validacija i zaštita historije su nedovoljne. Poslovni audit log nedostaje, produkcijska konfiguracija je neprovjerena. Aktivno sigurnosno testiranje nije izvršeno.

### 15.2. Izolacija i IDOR — P0

`Show.php:13–19` pri mount provjerava da li team_id inventure odgovara ID-u aktivnog tima i vraća 403 kada se razlikuju. Direktna IDOR ranjivost na ovoj ruti nije potvrđena. Ponašanje poslije promjene članstva i na naknadnim Livewire zahtjevima nije testirano. Uvesti centralne politike za Product, Inventory, InventoryItem, objekat, ulaze i otpise. Provjeravati čitanje i svaku izmjenu.

### 15.3. Promjena aktivnog tima — P0

`Create.php:20–26` učitava artikle tadašnjeg tima. `Create.php:59–73,115–127` ponovo čita aktivni tim, ali upotrebljava ranije učitane artikle. `vendor/livewire/livewire/src/Features/SupportModels/EloquentCollectionSynth.php:61–75` obnavlja kolekciju pomoću identifikatora. Pri spremanju nema ponovne provjere pripadnosti svakog artikla. Strani ključevi sami ne garantuju isti tim.

Ako se aktivni objekat promijeni tokom rada, zastarjela forma može povezati podatke različitih objekata. Rizik je utvrđen iz koda, stvarna reprodukcija je UNVERIFIED. Vezati dokument za jednoznačan objekat i neposredno prije upisa provjeriti članstvo, dozvolu i sve povezane zapise.

### 15.4. Brisanje korisnika — P0

`090509_create_inventories_table.php:20–22` postavlja cascadeOnDelete na created_by prema users. Brisanje računa je uključeno u `config/jetstream.php:65`, a `app/Actions/Jetstream/DeleteUser.php:23–41` briše korisnika i obrađuje njegove timove. Ako stvarna baza primjenjuje ove ključeve, brisanje zaposlenika koji je kreirao 200 inventura može obrisati svih 200 i njihove stavke.

Odvojiti životni ciklus zaposlenika od poslovnih dokumenata. Omogućiti deaktivaciju, očuvati odgovarajući historijski identitet autora, odrediti zadržavanje dokumentacije i spriječiti automatsko brisanje zaključenih inventura.

### 15.5. Brisanje artikala — P0

`090607_create_inventory_items_table.php:16–22` kaskadno briše stavke pri brisanju inventure ili artikla. Fizičko brisanje artikla može ukloniti podatke iz historijskih dokumenata. UI za brisanje trenutno ne postoji. Prije proširenja CRUD-a zaštititi dokumente i uvesti arhiviranje.

### 15.6. Mass assignment

Eksplicitni fillable postoji u `app/Models/Product.php:9–21`, `Inventory.php:10–14`, `InventoryItem.php:9–20` i `User.php:30–34`. Metode sastavljaju nizove za spremanje. Nije pronađeno nekontrolisano prosljeđivanje svih podataka zahtjeva u create(). I dalje su obavezni validacija i autorizacija.

### 15.7. Livewire

`Create.php:12–17,59–169`, `app/Livewire/Products/Index.php:13–30` i `Dashboard.php:12–24,92–126` koriste javne vrijednosti i metode. Validirati promjenjive vrijednosti, autorizovati poslovne akcije, ograničiti izlaganje internih metoda, pouzdano utvrditi objekat i odvojiti korisnički unos od izračunatih vrijednosti. Serverski increase() i decrease() djeluju suvišno jer UI koristi Alpine.

### 15.8. Osjetljivi podaci

Git provjera nije pokazala praćeni .env. `app/Models/User.php:41–46` skriva lozinku, remember token i 2FA tajne. Pregledani poslovni predlošci koriste standardni escaped Blade ispis. Lokalni debug i zapisivanje maila u log zadržati u razvojnom okruženju. Ograničiti pristup logovima zbog mogućeg sadržaja poruka, pozivnica i resetovanja lozinke. Sadržaj logova nije pregledan.

## 16. Kvalitet koda i performanse

### 16.1. P1 — N+1 pri spremanju

`Create.php:73–87,115–126` za svaki artikal čita prethodnu stavku i posebno kreira novu. Kada postoji prethodna inventura procjena je 2N + 2 operacije.

| Artikli | Prethodne stavke | INSERT stavki | Dodatno | Ukupno |
|---:|---:|---:|---:|---:|
| 50 | 50 | 50 | 2 | 102 |
| 100 | 100 | 100 | 2 | 202 |
| 300 | 300 | 300 | 2 | 602 |
| 500 | 500 | 500 | 2 | 1.002 |
| 1.000 | 1.000 | 1.000 | 2 | 2.002 |

Procjena isključuje autentifikaciju, obnovu Livewire stanja i dodatne framework upite. Učitati prethodne stavke jednim upitom, indeksirati po product_id, pripremiti nove stavke i grupno ih spremati u paketima unutar transakcije.

### 16.2. P1 — N+1 u historiji

`Date.php:24–32` ne učitava autora unaprijed. `date.blade.php:83–85` pristupa inventory->user->name. Na stranici sa 10 dokumenata moguće je do 10 dodatnih upita. Učitati autora uz inventure.

### 16.3. P2 — Dashboard

`Dashboard.php:30–39` izvršava count, sum i get nad artiklima. Broj je moguće dobiti iz već učitane kompletne kolekcije. Zbir prodajnih cijena poslovno redefinisati.

### 16.4. P1 — Velike komponente

`Create.php:24–43` učitava sve artikle i održava nizove količina i volumena. Za stotine artikala mjeriti početno učitavanje, veličinu HTML-a i Livewire zahtjeva, broj Alpine instanci, sinhronizaciju, memoriju, mobilni prikaz i trajanje spremanja.

### 16.5. Dupliranje

| Operacija | Lokacije |
|---|---|
| Razlike | Create.php, Dashboard.php, dashboard.blade.php |
| Lager | Dashboard.php, show.blade.php |
| Izbor komada ili litara | Create.php, Dashboard.php, show.blade.php |
| Povećanje i smanjenje | Create.php i Alpine |
| Grupisanje i filtriranje | Create.php i Blade |

Izdvojiti zajednički obračun za sve ekrane i izvještaje.

### 16.6. Tehnički dug

- `Create.php:28–57,134–169` ima neiskorišteni filter, dodatni upit kategorija i serverske kontrole koje UI ne koristi.
- `app/Livewire/Products/Index.php:81–83` završava izraz dvostrukim znakom ;;.
- `resources/views/dashboard.blade.php:11` i dalje prikazuje Jetstream welcome.
- Dvije migracije imaju nezavršen rollback. Barkod je djelimično pripremljen.
- Postoje API predlošci iako je Jetstream API funkcija isključena u `config/jetstream.php:61–65`. Zasebna ruta /api/user postoji.
- U pregledanom aplikacijskom kodu nisu pronađeni značajni eksplicitni TODO ili FIXME komentari.

## 17. Decimalna preciznost i finansije

DECIMAL kolone su dobra osnova. PHP operatori, round(), JavaScript parseFloat() i toFixed() ne primjenjuju jedinstvenu politiku zaokruživanja. Vidjeti `Create.php:103,112,144–167`, `Dashboard.php:107–124`, `create.blade.php:103–117` i `show.blade.php:14,54`.

| Podatak | Preporuka P1 |
|---|---|
| Cijena | Dvije decimale ili veća interna preciznost |
| Konačni novčani iznos | Fening ili precizna decimalna vrijednost |
| Zapremina | Cijeli mililitri |
| Komadi | Cijeli broj |
| Doze | Obračun iz volumena |
| Međurezultati | Precizna decimalna aritmetika |
| Prikaz KM | Dvije decimale |

Odrediti zaokružuje li se stavka ili konačni zbir. Isti dokument mora dati isti rezultat na svim ekranima.

## 18. UI/UX audit

### 18.1. Pozitivni nalazi iz koda

Postoje sklopive kategorije, dugmad +/−, ručni numerički unos, pretraga s odgodom 300 ms, paginacija artikala i historije, kartice i osnovna poslovna navigacija. Izvori su `create.blade.php:26–51,68–124`, `resources/views/livewire/products/index.blade.php:24–49`, `date.blade.php:18–43` i `resources/views/layouts/admin.blade.php:26–84`.

### 18.2–18.4. P1 — Mobilni prikaz

U `resources/views/layouts/admin.blade.php:1–10` nema viewport meta oznake. Linije 13–23 koriste flex-col md:flex-row h-screen p-6 gap-6 i w-full md:w-64. Sidebar na malom ekranu ide iznad sadržaja bez posebnog sklopivog mobilnog menija. Postoji rizik gubitka prostora.

Dashboard i lista artikala imaju po šest kolona, a detalji pet. Nema namjenskih mobilnih prikaza. Provjeriti prelijevanje i čitljivost. Izvori su `dashboard.blade.php:55–66`, `resources/views/livewire/products/index.blade.php:127–143` i `show.blade.php:29–40`.

### 18.5–18.6. P1 — Potvrda, učitavanje i greške

`Create.php:129–131` postavlja poruku „Inventura sačuvana.“ i preusmjerava na dashboard. Poruka se čita u `create.blade.php:9–13`. U poslovnom dashboardu i admin layoutu nema odgovarajućeg prikaza. Korisnik može ostati bez potvrde.

Dodati stanja spremanja, neuspješnog upisa, grešaka pojedinih stavki, prekida veze, spore pretrage, nedovršenog unosa i ponovnog učitavanja. Forma artikala nema detaljne poruke uz poslovna polja uprkos validaciji naziva.

### 18.7. Prazna stanja

| Situacija | Potrebno ponašanje |
|---|---|
| Nema artikala | Poziv za dodavanje prvog |
| Nema inventura | Objašnjenje početne inventure |
| Nema rezultata | Poruka i poništavanje filtera |
| Nema prethodne inventure | Prikaz početnog stanja |
| Nema finansijskih podataka | Objašnjenje nedostupnosti |
| Nedovršena inventura | Nastavak rada |

### 18.8. Konzistentnost

Jetstream layout za profil, timove i početnu stranicu odvojen je od poslovnog admin layouta. Poslovni sidebar nema direktan pristup promjeni objekta, upravljanju timom i profilu. Dio interfejsa je na engleskom, a admin ima lang="en". Ujediniti navigaciju i lokalizaciju. Vidjeti `resources/views/layouts/app.blade.php`, `resources/views/navigation-menu.blade.php:8–51,101–117,193–198` i `resources/views/layouts/admin.blade.php:2,15–126`.

### 18.9. UNVERIFIED — Za provjeru u browseru

Provjeriti širinu 360 px, rad jednom rukom, mobilnu numeričku tastaturu, decimalni zarez i tačku, Alpine/Livewire sinhronizaciju, brisanje vrijednosti, prekid interneta, velike liste, aktuelnost generisanog CSS-a, kontrast i pristupačnost. Vizuelni nedostaci iz prethodnih tačaka su rizici izvedeni iz koda.

## 19. Testovi

### 19.1. Postojeće stanje

Pest i Laravel infrastruktura sadrže 44 deklaracije test() ili it() na početku linije. Broj uspješnih testova nije utvrđen. Testovi uglavnom pokrivaju autentifikaciju, registraciju, reset, potvrdu i promjenu lozinke, profil, 2FA, kreiranje i brisanje timova, pozivanje i uklanjanje članova, uloge, brisanje računa, API tokene, browser sesije i Laravel primjere.

Izvori su `tests/Feature/AuthenticationTest.php:8–31`, `tests/Feature/RegistrationTest.php:6–34`, `tests/Feature/UpdateTeamMemberRoleTest.php:7–33` i `tests/Pest.php:15`.

### 19.2. Izolacija

`phpunit.xml:21–30` navodi testing i SQLite :memory:. `tests/Pest.php:15` koristi RefreshDatabase, a `composer.json:55–57` čisti konfiguraciju prije testiranja. Testovi nisu pokretani. Prije budućeg pokretanja potvrditi efektivnu izolaciju. Za integracijske i finansijske provjere preporučuje se i posebna MySQL testna baza.

### 19.3. P1 — Nedostajuća pokrivenost

Nisu pronađeni poslovni testovi za kreiranje artikala, cijene, kreiranje inventure, komade i litre, prvu inventuru, prethodno stanje, lager, historijske cijene, manjak i višak, izolaciju inventura između timova, transakcije, konkurentno spremanje ili dashboard.

### 19.4. Preporučeni testovi

**P0 — Sigurnost i integritet**

1. Pristup samo inventurama dozvoljenog objekta.
2. Zabrana izmjene bez odgovarajuće uloge.
3. Očuvanje izolacije pri promjeni aktivnog objekta tokom unosa.
4. Očuvanje dokumenata nakon uklanjanja zaposlenika.
5. Očuvanje stavki nakon arhiviranja artikla.
6. Poništavanje cijele operacije pri grešci jedne stavke.
7. Ponovljeno zaključivanje bez duplikata.
8. Odbijanje negativnih i neispravnih količina.

**P0 — Obračuni**

1. Tačan lager nakon prve inventure.
2. Nepromijenjen zaključen dokument poslije izmjene cijene.
3. Uključivanje novog artikla u lager.
4. Ispravan uticaj ulaza na potrošnju.
5. Razdvajanje otpisa i prodaje.
6. Konverzija nabavne cijene po boci.
7. Procijenjena prodajna vrijednost prema dozi.
8. Dosljedno finansijsko zaokruživanje.

**P1** Testirati Draft, nastavak, zaključivanje, pretragu, paginaciju, historiju, filter datuma, uređivanje artikla, izvoz, korisničke uloge i lokalni poslovni datum.

**P2** Mjeriti rad sa 100, 500 i 1.000 artikala, više korisnika, broj SQL upita, memoriju i veličinu Livewire zahtjeva.

## 20. Produkcijska spremnost

### 20.1. Kontrolna lista

| Stanje | Oblasti |
|---|---|
| Prisutno | Tehnološka osnovica, Composer i NPM lock, prethodni frontend build, autentifikacija, definisan /up |
| Djelimično | Tenant filtriranje |
| Nedovoljno ili nedostaje | Centralna autorizacija, poslovna validacija, obračuni, nepromjenjivost historije, transakcije, Draft/Final, poslovni testovi |
| Lokalno nije produkcijski spremno | Email koristi log |
| UNVERIFIED | Backup, restore, TLS/HTTPS, produkcijski server, monitoring, automatizovani deployment, aktuelna sigurnosna upozorenja paketa |

### 20.2. Preporučena konfiguracija

| Parametar | Produkcijska preporuka |
|---|---|
| APP_ENV, APP_DEBUG | production, false |
| APP_URL | Produkcijska HTTPS adresa |
| APP_KEY | Sigurno generisan i sačuvan stabilan ključ |
| SESSION_SECURE_COOKIE, SESSION_HTTP_ONLY | true uz HTTPS |
| MAIL_MAILER | Stvarni SMTP ili email servis |
| LOG_LEVEL, LOG_CHANNEL | Produkcijski nivo, rotacija ili centralizacija |
| DB korisnik | Minimalne potrebne privilegije |
| Vremenska zona | Jasno definisan poslovni datum objekta |
| Cache | Baza ili Redis prema opterećenju |
| Queue | Aktivni worker kada postoje pozadinski poslovi |

Lokalne vrijednosti ne dokazuju stanje produkcijskog servera.

### 20.3. P0 — Setup skripta

`composer.json:43–50` uključuje composer install, artisan key:generate, artisan migrate --force, npm install i npm run build. Ne koristiti nekontrolisano na postojećoj produkciji. Ponovna generacija ključa i prisilne migracije zahtijevaju pažljivo planiranje i postupak oporavka. Skripta nije pokrenuta.

### 20.4. Backup

Aplikacijski automatizovani backup nije pronađen. Vanjski backup je UNVERIFIED. Predložena početna politika:

| Zaštita | Preporuka |
|---|---|
| Kopija baze | Svakodnevno i prije rizičnog deploymenta |
| Dnevne kopije | 14–30 dana |
| Sedmične kopije | 8–12 sedmica |
| Mjesečne kopije | Prema poslovnoj politici |
| Lokacija | Odvojena od aplikacijskog servera |
| Enkripcija | Kopije i prijenos |
| Test oporavka | Redovno |
| Praćenje uspješnosti | Automatski |

Planirati vraćanje jednog objekta bez nepotrebnog vraćanja ostalih korisnika.

### 20.5. Logging i obrada grešaka

`.env:18–21` i `config/logging.php:55–72` daju lokalni stack/single uz debug. `bootstrap/app.php:13–18` nema prilagođenu obradu izuzetaka. Odvojiti tehničku i poslovnu evidenciju.

- Tehnički log treba pratiti greške aplikacije, poslove, spremanje, isporuku emaila, performanse i izuzetke.
- Poslovni log treba pratiti kreiranje i arhiviranje artikala, cijene, kreiranje, zaključivanje i korekciju inventure, privilegije i relevantnu promjenu objekta. Bilježiti korisnika, objekat, vrijeme, prethodne i nove vrijednosti.

## 21. SaaS spremnost

Postoje registracija, timovi, pozivi, filtriranje artikala i inventura po timu i javna prezentacija. `resources/views/landing.blade.php:318–371` prikazuje ponudu od 15 KM i više objekata. Odgovarajući sistem pretplate nije pronađen.

| Prioritet | Moduli |
|---|---|
| P0 | Tenant izolacija i poslovne privilegije |
| P1 | Objekti, uvođenje novog korisnika, aktivacija i deaktivacija poslovnog računa, zadržavanje podataka |
| P2 | Administratorski pregled, paketi, probni period, ograničenja paketa, automatska naplata, računi i fakture, centralna statistika objekata |
| P3 | Napredne integracije |

Za kontrolisani pilot pretplatama se može upravljati ručno. Za javnu samostalnu kupovinu paketa sistem pretplate postaje uslov lansiranja.

## 22. Preporučena buduća arhitektura

Predložena struktura zadržava postojeću Laravel osnovu. Navedene nove klase nisu implementirane tokom audita.

```text
app/
├── Actions/
│   ├── Inventory/
│   │   ├── CreateInventory.php
│   │   ├── SaveInventoryDraft.php
│   │   ├── FinalizeInventory.php
│   │   └── CorrectInventory.php
│   └── Products/
│       ├── CreateProduct.php
│       ├── UpdateProduct.php
│       └── ArchiveProduct.php
├── Services/
│   ├── InventoryCalculationService.php
│   ├── StockValuationService.php
│   ├── UnitConversionService.php
│   └── StockMovementService.php
├── Policies/
│   ├── TeamPolicy.php
│   ├── ProductPolicy.php
│   ├── InventoryPolicy.php
│   └── VenuePolicy.php
├── Enums/
│   ├── InventoryStatus.php
│   ├── ProductUnit.php
│   └── StockMovementType.php
├── Models/
└── Livewire/
```

Livewire upravlja interakcijom, Blade prikazom, Actions poslovnim operacijama, Services obračunima i konverzijama, Policies autorizacijom, Models podacima i relacijama, Enums dozvoljenim stanjima. Testovi provjeravaju ispravnost.

## 23. Prioritetni plan daljnjeg razvoja

### Faza 1 — Integritet i sigurnost, P0

1. Pripremiti i provjeriti backup prije budućih izmjena baze.
2. Utvrditi stvarnu strukturu baze i stanje migracija.
3. Definisati odnos firme, tima i objekta.
4. Uvesti politike za artikle i inventure.
5. Centralizovati provjere pripadnosti.
6. Validirati artikle na serveru.
7. Validirati inventuru na serveru.
8. Uvesti transakcijsko spremanje.
9. Zaštititi historijske dokumente od kaskadnog brisanja.
10. Uvesti sigurnosne i integracijske testove.

**Kriterij završetka** Korisnici rade samo sa dozvoljenim podacima, a greška ne ostavlja djelimičnu inventuru.

### Faza 2 — Poslovna pravila i obračuni, P0

1. Definisati osnovice nabavne i prodajne cijene.
2. Definisati komadne i litarske artikle.
3. Definisati pune boce i otvorene količine.
4. Uvesti precizne konverzije jedinica.
5. Izdvojiti računanje iz Blade predložaka.
6. Ispraviti prvu inventuru.
7. Ujednačiti predznake.
8. Ispraviti vrijednost lagera.
9. Sačuvati historijske cijene i parametre.
10. Razdvojiti potrošnju, prodaju, manjak i višak.
11. Dodati testove obračuna.

**Kriterij završetka** Isti dokument daje isti rezultat na dashboardu, u detaljima, historiji i budućem PDF-u.

### Faza 3 — Funkcionalni MVP, P1

Uvesti uređivanje i arhiviranje artikala, kategorije, Draft, automatsko spremanje, nastavak, finalizaciju, ulaze, otpise, prethodnu zaključenu inventuru, kontrolisane korekcije, filtere historije, PDF, objekte i članove.

**Kriterij završetka** Jedan stvarni ugostiteljski objekat samostalno provodi cijeli ciklus inventure.

### Faza 4 — UI/UX i performanse, P1

Ujediniti navigaciju, popraviti odredište prijave, prilagoditi mobilni layout i meni, optimizovati velike liste i SQL upite. Dodati pretragu u inventuri, napredak, neprebrojane stavke, jasne greške, stanja učitavanja i praznih lista. Testirati različite veličine kataloga.

**Kriterij završetka** Zaposlenik pouzdano obavlja inventuru na telefonu bez gubitka unosa.

### Faza 5 — Produkcijski pilot, P1

Pripremiti staging, izolovanu testnu bazu, produkcijsku konfiguraciju, email, HTTPS, backup i probni oporavak, monitoring grešaka, rotaciju logova, pregled upozorenja zavisnosti i deployment proceduru. Provjeriti stvarne poslovne scenarije i provesti kontrolisani pilot u jednom ili nekoliko objekata.

**Kriterij završetka** Rezultati se slažu s ručno provjerenim inventurama i postupak oporavka je potvrđen.

### Faza 6 — Komercijalni SaaS, P2

Pretplatnički paketi, probni period, naplata, administratorski panel, ograničenja paketa, više poslovnica, konsolidovani izvještaji, Excel/CSV, napredna statistika i obavijesti.

### Faza 7 — Napredne funkcionalnosti, P3

Barkod kamerom, POS integracije, offline rad, PWA, recepture i normativi, praćenje potrošnje sastojaka, minimalne zalihe, prijedlozi nabavke, dobavljači, digitalno potpisivanje inventure i napredna analiza odstupanja.

## 24. Okvirna procjena razvoja

Procjena za jednog iskusnog Laravel developera uz postojeću osnovu i bez velikih dodatnih zahtjeva.

| Faza | Radni dani |
|---|---:|
| Pregled stvarne baze i sigurno razvojno okruženje | 1–2 |
| Tenant sigurnost i integritet | 3–6 |
| Obračuni i mjerne jedinice | 5–9 |
| Historijske cijene i struktura inventura | 3–5 |
| Draft i Final | 3–5 |
| Artikli | 2–4 |
| Ulaz i otpis | 4–7 |
| Dashboard i historija | 3–5 |
| PDF | 2–4 |
| Mobilni UI/UX | 4–7 |
| Testovi i stabilizacija | 5–9 |
| Produkcijska priprema i pilot | 3–6 |
| **Ukupno za pouzdan MVP** | **38–69** |

Raspon zavisi od poslovnih odluka, stanja baze, kompatibilnosti postojećih podataka i obima mobilnog dizajna. Komercijalna naplata, POS i napredna administracija nisu uključeni.

## 25. Završna ocjena

**Zadržati** Laravel 12, lokalni PHP 8.4, Livewire 3, Jetstream Teams, Fortify, Sanctum, Tailwind, osnovu modela, unos i grupisanje artikala, autentifikacijske testove i landing stranicu.

**Najveće izmjene** zahtijevaju poslovni obračuni, razlike, litri, historijske vrijednosti, autorizacija, integritet dokumenata, Draft/Final, dashboard, mobilni UX i poslovni testovi.

| Pitanje | Ocjena |
|---|---|
| Vrijedi li nastaviti projekt? | Da |
| Treba li potpuno prepisivanje? | Ne |
| Postoji li dobra SaaS osnova? | Da |
| Je li potpuna tenant izolacija potvrđena? | Nije potvrđena |
| Može li se pouzdano obračunavati manjak? | Ne |
| Može li se pouzdano obračunavati prodaja? | Ne |
| Jesu li historijske inventure finansijski pouzdane? | Ne |
| Je li aplikacija spremna za produkciju? | Ne |
| Je li spremna za nastavak razvoja? | Da |

### Odluke prije nastavka razvoja

1. Šta predstavlja tim, a šta ugostiteljski objekat?
2. Da li se nabavna cijena pića unosi po boci ili litru?
3. Da li se prodajna cijena unosi po dozi, boci ili litru?
4. Kako se evidentiraju ulaz robe i otpis?
5. Kako se utvrđuju stvarna prodaja i očekivano stanje?
6. Ko smije zaključiti inventuru i pregledati finansijske rezultate?
7. Kako se čuvaju i koriguju zaključene inventure?

Inventura App je prototip s dobrom tehnološkom osnovom. Odgovori na ova pitanja određuju strukturu baze i sistem obračuna. Prvi prioritet je pouzdanost poslovnih podataka. Zatim slijede mobilni interfejs, izvještaji, produkcijska infrastruktura i komercijalne SaaS funkcionalnosti.
