# Phase 01 – Tenant Architecture & User Roles

**Inventura App · 25.12.2026. · Tehnički plan za pregled**

[Specifikacija 0.1.0](../PROJECT_SPECIFICATION.md), poglavlja 3–6, 9–14, određuje poslovna pravila. [Audit](../analiza.md), posebno F-04, F-07, F-08 i poglavlja 7, 15 i 19, opisuje početno stanje. Raniji prijedlozi firme sa više poslovnica, uloge menadžera i javne registracije ne ulaze u ovaj plan.

**Usvojeno** je da jedan Team predstavlja jedan objekat i pretplatu. Vlasnik ima jedan objekat, zaposlenik pripada jednom objektu, a Super Admin djeluje izvan objekata. Nema samostalne registracije vlasnika, pozivnica za zaposlenike, dodatnih objekata ili promjene objekta.

**Predloženo** je tehničko rješenje u nastavku. Pregled je statički. Nisu pokretani Laravel, testovi, SQL, migracije ni seederi. Stvarne veze, verzija MySQL-a i broj konfliktnih zapisa ostaju nepoznati. Sve putanje novih fajlova su prijedlozi za buduću implementaciju. Ovaj plan ne odobrava izmjene podataka.

## 1. Sažetak trenutnog stanja

Jetstream već razlikuje vlasništvo od članstva. Zadržati modele, relacije i postojeće identifikatore. Najveći nesklad je što aplikacija dopušta više timova, a poslovni ekrani vjeruju trenutno izabranom timu. Dodatno, standardna registracija automatski proizvodi vlasništvo nad ličnim timom. Korisnik sa jednim članstvom zato može istovremeno biti vlasnik drugog objekta.

**Prva kontrolna tačka** je popis stvarnih veza bez izmjena. Nijedna od zastavice personal_team, posljednje aktivnosti i current_team_id nije dovoljna za izbor objekta ili dodjelu uloge. Ne uvoditi jedinstvene indekse niti uključivati nova pravila za sve račune dok se ne procijeni koga bi promjena blokirala.

## 2. Jetstream i Fortify danas

| Izvor | Postojeće ponašanje i nesklad |
|---|---|
| `app/Models/User.php:14–23,30–46,71–74`, `app/Models/Team.php:11–47`, `Membership.php:7–14` i `TeamInvitation.php:9–27` u istom direktoriju | User koristi HasTeams, Sanctum i 2FA. Dodatni team() čita current_team_id. Team nasljeđuje Jetstream Team i ima personal_team cast. Membership je pivot, pozivnica pripada timu. Nema globalne administratorske oznake ni zaštite od višestruke pripadnosti. |
| `vendor/laravel/jetstream/src/HasTeams.php:26–53,61–126,137–206` | currentTeam() kod null pokušava switchTeam(personalTeam()). Switch provjerava pripadnost i može zapisati pokazivač. Postojeći pokazivač čita se kao relacija. ownedTeams i teams su odvojeni, allTeams ih kombinuje. belongsToTeam prihvata vlasništvo ili članstvo. Vlasnik dobija široka prava uključujući wildcard. Ne koristiti ovu relaciju za inicijalnu provjeru ni popis podataka. |
| `config/jetstream.php:19,32,61–65`, `app/Providers/JetstreamServiceProvider.php:28–59` | Livewire stack, web middleware, timovi sa pozivnicama i brisanje računa su uključeni. Jetstream API UI je isključen. Provider povezuje sedam akcija. admin ima create/read/update/delete, editor read/create/update. To su timske uloge, bez značenja globalnog administratora. |
| `config/fortify.php:76,104,147–156`, `app/Providers/FortifyServiceProvider.php:30–45`, `app/Actions/Fortify/CreateNewUser.php:22–51` | Registracija, reset, profil, promjena lozinke i 2FA su uključeni. Email verifikacija je isključena. Login i 2FA imaju ograničenja pokušaja. Registracija validira, hashira i transakcijski kreira korisnika i lični tim preko ownedTeams. Ukinuti javni ulaz i automatski personal team za buduće račune. |
| `app/Policies/TeamPolicy.php:16–74` | viewAny i create vraćaju true, view koristi pripadnost, upravljanje i brisanje se oslanjaju na vlasništvo. Nema odvajanja platforme ni poslovnih politika za artikle i inventure. |
| `vendor/laravel/jetstream/routes/livewire.php:29–46`, `vendor/laravel/jetstream/src/JetstreamServiceProvider.php:85–100,147–155` | Pored aplikacijskih ruta paket registruje profil, kreiranje i prikaz timova, PUT /current-team i potpisanu rutu prihvatanja poziva. Komponente za članove i brisanje registruju se posebno. Skrivanje linkova ne zatvara ove ulaze. |

### 2.1. Akcije i životni ciklus članstva

Putanje u tabeli su relativne prema `app/Actions/Jetstream/`.

| Fajl | Nalaz | Odluka za Phase 01 |
|---|---|---|
| CreateTeam.php:20–34 | Gate create dopušta kreiranje preko ownedTeams i automatski switch | Blokirati samostalni tok. Administrativno kreiranje za drugog korisnika pripada Phase 02. |
| UpdateTeamName.php:18–30 | Gate update za vlasnika | Sačuvati samo ovlašteno uređivanje naziva vlastitog objekta bez upravljanja članstvom preko generičkog ekrana. |
| AddTeamMember.php:21–33,58–80 | Validira korisnika, ulogu i duplikat u ciljnom timu, upisuje pivot | Ne garantuje jedinstvenu pripadnost na platformi. Zatvoriti generičko dodavanje. |
| InviteTeamMember.php:24–37,60–81 | Kreira poziv i šalje email | Zaustaviti slanje i prihvat, uključujući stare potpisane linkove. Sačuvati zapise. |
| RemoveTeamMember.php:18–47 | Vlasničko uklanjanje ili samostalni izlazak uz zaštitu vlasnika | Blokirati izlazak i odvajanje preko starih akcija. Deaktivacija zaposlenika je zaseban proces. |
| DeleteTeam.php:13–15 | Poziva purge() | Onemogućiti fizičko brisanje kroz aplikaciju. |
| DeleteUser.php:23–41 | U transakciji odvaja članstva, briše vlastite timove, tokene i korisnika | Blokirati prije prvog efekta. Deaktivacija mora sačuvati autora i dokumente. |

Jetstream `src/Team.php:96–118` pri uklanjanju ili purge mijenja pokazivače i odvaja članstva. `src/Http/Livewire/TeamMemberManager.php:155–170,190–196,224–230` delegira i promjenu uloge te izlazak. Pokriti direktne akcije i stare otvorene komponente. Isključivanje pozivnica samo po sebi može ostaviti direktno dodavanje člana.

## 3. Ciljna arhitektura

### 3.1. Izvori ovlaštenja

| Uloga ili podatak | Jedini mjerodavan izvor | Provjera |
|---|---|---|
| Super Admin | Predloženi users.is_super_admin, podrazumijevano false | Aktivni račun, oznaka true, bez vlasništva i pivot članstava. Poseban Gate za platformu. Bez automatskog pristupa poslovnim podacima. |
| Owner / Vlasnik | teams.user_id | Tačno jedan postojeći objekat čiji je vlasnik korisnik, bez pivot članstva. Svaki objekat ima tačno jednog postojećeg vlasnika. |
| Employee / Konobar | team_user.user_id, team_id i role = employee | Tačno jedan valjan pivot, postojeći objekat s valjanim vlasnikom, bez vlastitog tima. |
| current_team_id | Opcioni kompatibilni pokazivač | Ne dodjeljuje pravo, ne odlučuje o ulozi i ne rješava konflikt. |
| personal_team | Naslijeđena oznaka | Ne dokazuje ni vrstu klijenta ni da je objekat prazan. |

Zadržati Jetstream relacije i samo jednu registrovanu pivot ulogu employee poslije odobrene obrade starih uloga. Vlasnik se izvodi iz vlasništva. Ne dodavati paralelni users.role, zaseban pivot vlasnika ili tabelu privilegija. PHP enum može predstavljati izvedenu ulogu u toku zahtjeva. Poslovne dozvole centralizovati u Laravel Policies, bez paralelne Jetstream matrice i bez globalnog Gate::before koji propušta Super Admina. Ne instalirati pakete.

**Posebno važno** je da stari admin nije Super Admin. Ne pretvarati automatski ni admin ni editor ni NULL u employee. Oznaka platforme, aktivnost, obaveza promjene lozinke, vlasnik, uloga i tenant identifikatori ne ulaze u javne forme za profil ili generički mass assignment. Koristiti dozvoljena polja i zasebne ovlaštene operacije.

### 3.2. Određivanje objekta po zahtjevu

1. Iz autentificiranog identiteta učitati svjež status računa. Blokirati neaktivnog korisnika i prekinuti postojeću sesiju. Posebno kontrolisati API pristup.
2. Direktnim upitima po ID-u korisnika provjeriti vlasništva i sve pivot redove, uključujući nevažeće veze. Ne koristiti first(), currentTeam, personalTeam ili ranije učitanu kolekciju za izbor. Provjeriti postojanje roditelja i konzistentnost uloge.
3. Za čist globalni račun dozvoliti samo platformsku granu i vlastiti profil. Za tačno jednu važeću poslovnu vezu izgraditi nepromjenjivi kontekst korisnik–objekat–uloga za trajanje jednog zahtjeva. Ne čuvati ga u procesnom singletonu.
4. Ako je current_team_id null ili zastario, koristiti jedinu dokazanu vezu. Ne mijenjati podatke pri čitanju. Ukloniti ovisnost prikaza o pokazivaču. Eventualno usklađivanje je odvojen, odobren postupak. Za Super Admina ne aktivirati lični tim.
5. Bez objekta, kod više timova, istovremenog vlasništva i članstva čak i u istom timu, nepoznate uloge, nepostojećeg roditelja ili administratorskog konflikta odbiti poslovni pristup. Prikazati neutralno objašnjenje s uputom za podršku i odjavom. Ne otvarati birač, ne kreirati tim, ne mijenjati veze i ne praviti redirect petlju.
6. Na svakom novom zahtjevu, uključujući Livewire, provjeriti kontekst iznova. Ako se identitet ili objekat otvorene forme razlikuje, odbiti zastarjeli zahtjev i tražiti novo učitavanje. Kod promjene privilegija ponoviti autorizaciju i odbaciti ranije prikazane povjerljive podatke.

### 3.3. Ograničenja baze i konkurentni upisi

U `database/migrations/` pregledati `0001_01_01_000000_create_users_table.php:17–21` i migracije od 08.03.2026. s navedenim vremenskim oznakama.

| Struktura | Danas prema migracijama | Predloženo poslije provjere |
|---|---|---|
| users.current_team_id | Nullable foreignId bez eksplicitnog FK | Zadržati radi kompatibilnosti. FK sam ne dokazuje članstvo. Ne dodavati ga preko neprovjerenih podataka. |
| teams, 083746:16–18 | Obavezan user_id s običnim indeksom, personal_team | UNIQUE(user_id) i FK users.id sa RESTRICT. |
| team_user, 083747:16–21 | Jedinstven par team_id/user_id, nullable role, bez eksplicitnih FK | Zadržati par, dodati UNIQUE(user_id), FK na oba roditelja sa RESTRICT. Nakon mapiranja zahtijevati employee na serveru i ako podržava stvarna baza, odgovarajući NOT NULL i CHECK. |
| team_invitations, 083748:16–21 | Pozivnice po timu i emailu, kaskada na tim | Ostaviti historijske redove bez aktivnih tokova prihvata. |
| products, 085343:14–25 i inventories, 090509:14–23 | Kaskade prema timu, dodatno prema autoru inventure | Nakon provjere zamijeniti rizične kaskade sa RESTRICT. Sačuvati autorstvo. |
| inventory_items, 090607:14–29 | Odvojeni FK s kaskadama prema inventuri i artiklu | Zaštititi historiju sa RESTRICT i provjeravati jednakost timova oba roditelja. Fizičke kompozitne veze preko dodatnog team_id razmotriti zasebno u Phase 05 uz odobrenje. |

UNIQUE u dvije tabele ne isključuje njihov međusobni presjek ni globalnog administratora. Svaki budući pisac članstva, vlasništva ili globalne uloge mora u jednoj transakciji zaključati isti red users, ponovo pročitati obje vrste veza i globalnu oznaku, pa tek onda dozvoliti upis. Za više redova koristiti stabilan redoslijed zaključavanja. Sva dodjeljivanja usmjeriti kroz isti servis. Direktni SQL izvan aplikacije zaobilazi ovu provjeru, pa ograničiti pisce i periodično provjeravati konflikte. Ako se traži garancija i za vanjske pisce, posebno odabrati bazni mehanizam prije uključivanja takvih pisaca.

## 4. Autorizacija poslovnih funkcionalnosti

`routes/web.php:10–49` odvaja /dashboard sa auth:sanctum, auth_session i verified od poslovnih grupa sa samo auth. `bootstrap/app.php:7–18` nema prilagođen tenant middleware. Poslovne rute vode direktno na Livewire, bez poslovnih kontrolera. `routes/api.php:6–8` vraća autentificiranog korisnika preko Sanctuma. Ograničiti odgovor na potrebna polja i primijeniti status računa. Ne objavljivati interne oznake kroz serijalizaciju.

| Površina | Današnja provjera i rizik | Plan |
|---|---|---|
| /dashboard i /inventory | `resources/views/dashboard.blade.php:8–11` daje Jetstream welcome. `app/Livewire/Inventory/Dashboard.php:26–64,66–126` učitava tim u mount, stavke po inventuri, javne metode i render ne provjeravaju ponovo ovlaštenje. `resources/views/livewire/inventory/dashboard.blade.php:12–37,72–127` izlaže nabavne podatke. | /dashboard koristiti kao kontrolisani ulaz. Za Owner prikazati dozvoljene podatke objekta, za Employee operativne linkove bez nabavnih podataka i dugoročnih zbirnih pokazatelja. Interne obračune učiniti nejavnim i podatke dobavljati po zahtjevu. |
| /products | `app/Livewire/Products/Index.php:30–54,69–83` render filtrira prema pokazivaču, save ponovo čita pokazivač, provjerava samo naziv. `resources/views/livewire/products/index.blade.php:53–122,133–171` uključuje formu i nabavnu cijenu. | ProductPolicy viewAny/view za oba korisnika u objektu, create/update/archive samo Owner. Ovlastiti save nezavisno od forme. Employee dobija samo dopuštena polja uključujući prodajnu cijenu. |
| /inventories/create | `app/Livewire/Inventory/Create.php:20–43,59–127,134–169` učitava kolekciju u mount, save čita trenutni tim uz staru kolekciju. increase/decrease primaju ID bez nove provjere. | InventoryPolicy create za obje uloge. Zaključati izvorni kontekst forme. Pri spremanju ponovo učitati dozvoljene artikle, provjeriti ključeve quantities i volumes, jedinice, tipove i raspon. Odbiti nepoznat, tuđi ili zastario skup prije upisa. Za neiskorištene pomoćne akcije ukloniti javni pristup ili ih zaštititi. |
| /inventories/date | `app/Livewire/Inventory/Date.php:17–36` svaki render ponavlja filter po currentTeam, bez provjere veze. `date.blade.php:75–90` čita autora. | viewAny, ograničenje upita prije pretrage, brojanja i paginacije. Autora prikazivati samo kao podatak dokumenta, bez otvaranja tuđeg profila. |
| /inventory/{inventory} | `app/Livewire/Inventory/Show.php:13–32` provjerava ID tima u mount i vraća 403 pri razlici. Nema ponovne provjere pri renderu. Učitava product bez timskog uslova. `show.blade.php:3–16,45–96` izračunava nabavnu vrijednost. | Dohvatiti inventuru unutar objekta prije prikaza, zatim view policy. Provjeriti oba roditelja stavke. Za Employee prikazati dozvoljeni rezultat pojedinačne inventure bez nabavne cijene ili izvedivog nabavnog iznosa. |

**Granice nalaza.** Direktan neovlašteni pregled tuđe inventure nije dokazan. Postoji početna provjera. Ključevi unosa nisu sami po sebi dokaz proizvoljnog upisa jer save iterira kroz kolekciju. `vendor/livewire/livewire/src/Features/SupportModels/EloquentCollectionSynth.php:61–75` obnavlja modele po identifikatorima. Integritet Livewire stanja ne garantuje da je članstvo još važeće. Rizici uključuju stare forme, opozvana prava, pogrešan pokazivač, neusklađene roditelje stavke i otkrivanje cijena unutar vlastitog objekta.

### 4.1. Jedinstvena provedba

- Koristiti request-scoped TenantContext i obavezni middleware na poslovnim rutama. Registrovati ga i za ponovne Livewire zahtjeve putem persistent middleware. U zajedničkoj osnovi poslovnih komponenti provjeriti korisnika pri svakom boot, a poslije hidratacije uporediti zaključane identifikatore forme prije akcije ili rendera. Svaka javna poslovna metoda provjerava vlastitu dozvolu.
- Uvesti imenovane relacije Team::products() i inventories() ili eksplicitne scopeove za provjereni kontekst. Ne prihvatati team_id, created_by ili ulogu iz forme. Koristiti isti ograničeni dohvat za liste, agregate, pretragu, prethodne inventure i detalje. Za detalje koristiti skalarni ID i ograničeni findOrFail umjesto globalnog bindinga prije konteksta. Tuđi resurs vraća 404, nedopuštena radnja nad dostupnim resursom 403.
- Stavke čitati preko već ovlaštene inventure i provjeriti pripadnost proizvoda. Kod nepodudaranja zaustaviti obradu dokumenta, bez prikaza tuđeg naziva ili cijene i bez tihog obračuna nepotpunog iznosa. Pri poslovnom upisu provjeriti važeći kontekst unutar transakcije prije zaglavlja i stavki.
- Koristiti projekcije dozvoljenih podataka po ulozi. Ne slati nabavne podatke konobaru u HTML-u, JSON-u, Livewire javnom stanju ili izvedenim iznosima iz kojih se računaju. Sačuvati pravo na rezultat pojedinačne inventure. Ako sadašnji ekran sadrži samo nabavnu vrijednost, prikazati dozvoljene količinske podatke i označiti nedostupnost finansijskog rezultata do dogovora o metodologiji. Ne predstavljati procjenu kao ostvareni promet.

## 5. Registracija, prijava i sučelje

### 5.1. Tok autentifikacije

Isključiti samo Features::registration() u Fortifyju i zatvoriti staru CreateNewUser akciju za samostalne registracije. U instaliranom `vendor/laravel/fortify/routes/routes.php:29–49,70–84,129–142` login, reset, registracija i 2FA imaju odvojene registracije ruta. Statički nema razloga da uklanjanje registracije ukloni ostale rute. Izvršnu kompatibilnost treba dokazati testovima, uključujući prikaz landing stranice. Zadržati login, logout, reset, promjenu i potvrdu lozinke, profil, 2FA i limitere. Ne uvoditi novu obaveznu email verifikaciju u ovoj fazi.

`vendor/laravel/fortify/src/Http/Responses/LoginResponse.php:20` i `TwoFactorLoginResponse.php:21` koriste intended. Sama promjena home nije dovoljna. Vezati oba ugovora na zajedničku odluku nakon uspješne autentifikacije, zadržati očekivani JSON odgovor i provjeriti direktne rute nezavisno od redirecta.

| Situacija | Predloženo ponašanje |
|---|---|
| Neaktivan račun | Odbiti prijavu i daljnje zahtjeve, uključujući postojeće sesije, zapamćenu prijavu i tokene. Provjeriti i završetak 2FA. |
| Obavezna promjena privremene lozinke | Poslije autentifikacije ograničiti pristup na promjenu lozinke i odjavu, uključujući potrebne prateće zahtjeve. Oznaku ukloniti tek nakon uspješne promjene. |
| Čist Super Admin | Odvojena zaštićena ulazna stranica platforme bez upita nad objektima. Puni panel tek u Phase 02. |
| Owner ili Employee sa jednom vezom | /dashboard usmjerava na /inventory s prikazom prema ulozi. Ne slijediti stari intended URL u drugi objekat ili administraciju. |
| Neispravna veza | Kontrolisani odgovor bez poslovnih podataka i bez ponavljanja redirecta. Omogućiti odjavu. |

Predložiti users.is_active i users.must_change_password. Prije postavljanja vrijednosti za postojeće korisnike potvrditi mapiranje postojećeg statusa. Ne prisiljavati masovnu promjenu bez odluke. Budući novi privremeni računi iz faza 02 i 03 moraju imati uključenu obavezu. Lozinke samo hashirati. Reset lozinke ne smije sam aktivirati deaktiviran račun.

### 5.2. Jetstream rute i UI bez redizajna

- Zadržati Jetstream Teams modele i relacije. Predloženo je u aplikacijskom provideru u register() koristiti Jetstream::ignoreRoutes() prije boot paketa i eksplicitno vratiti potrebnu profilnu rutu sa postojećom zaštitom. Provjeriti sve potrebne imenovane rute. Ova opcija isključuje sve Jetstream rute, ne Fortify. Vidjeti `vendor/laravel/jetstream/src/Jetstream.php:484` i `JetstreamServiceProvider.php:147–155`. Ne mijenjati vendor.
- Isključiti invitations i accountDeletion. Zabraniti stara prava create/delete/add/updateTeamMember/remove, direktne akcije, samostalni izlazak i switchTeam izvan kontrolisanog internog toka. Ukloniti oslanjanje na automatski fallback currentTeam(). Isključiti generičke Livewire ulaze i provjeriti stare sesije nakon promjene. Ostaviti vlasničko uređivanje naziva preko provjerenog konteksta.
- `resources/views/navigation-menu.blade.php:29–65,193–212` prilagoditi za desktop i mobilni prikaz. Ukloniti Team Switcher, Create Team i generički Team Settings. Zamijeniti ih nazivom „Objekat“ i vlasničkim postavkama bez birača. Ne renderovati switchable-team, team-member-manager, pozive ni brisanje iz `resources/views/teams/show.blade.php:10–18`. Profil, lozinka, 2FA i odjava ostaju. Super Admin i korisnik bez veze ne smiju pokrenuti currentTeam u navigaciji.
- `resources/views/layouts/admin.blade.php:22–23,26–84` prikazuje naziv iz konteksta i dozvoljene poslovne linkove. Zamijeniti „Tim nije imenovan“. Standardni welcome više nije poslovni ulaz.
- `resources/views/landing.blade.php:37,74,247,318,345,401` bezuslovno poziva route('register'). U istom koraku zamijeniti linkove postojećom prijavom ili dostupnim kontaktom. Ne linkati nepostojeću formu. `resources/views/welcome.blade.php:1539–1541` već provjerava Route::has. Ne koristiti `resources/views/auth/register.blade.php:9` i `resources/views/emails/team-invitation.blade.php:7`. Login i reset link u `resources/views/auth/login.blade.php:15,37` ostaju.

## 6. Historijski podaci i migracijska strategija

### 6.1. Predloženi read-only upiti za kasniji pregled

**Nisu izvršeni.** Koristiti tek u odobrenom pregledu, sa pravima čitanja nad potvrđenom bazom. Upiti za MySQL koriste nazive iz migracija. Prvo provjeriti šemu i eventualni prefiks. Rezultate s internim ID-evima čuvati izvan javnih dokumenata. Upiti ne čitaju lozinke, email adrese, tokene ili ključeve.

```sql
-- A. Verzija, stvarne kolone, indeksi i pravila brisanja.
SELECT VERSION() AS mysql_version;
SELECT table_name, column_name, column_type, is_nullable
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name IN ('users','teams','team_user','team_invitations',
                     'products','inventories','inventory_items')
ORDER BY table_name, ordinal_position;

SELECT table_name, index_name, non_unique, seq_in_index, column_name
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND table_name IN ('users','teams','team_user','team_invitations',
                     'products','inventories','inventory_items')
ORDER BY table_name, index_name, seq_in_index;

SELECT k.table_name, k.column_name, k.constraint_name,
       k.referenced_table_name, k.referenced_column_name, r.delete_rule
FROM information_schema.key_column_usage k
JOIN information_schema.referential_constraints r
  ON r.constraint_schema = k.constraint_schema
 AND r.table_name = k.table_name AND r.constraint_name = k.constraint_name
WHERE k.table_schema = DATABASE()
  AND k.table_name IN ('users','teams','team_user','team_invitations',
                       'products','inventories','inventory_items');

-- B. Svaki korisnik, uključujući one bez veza. Odvojeni agregati sprečavaju
-- množenje redova. Jedno vlasništvo i jedan pivot su konflikt i za isti ID.
SELECT u.id, u.current_team_id, COALESCE(o.n,0) AS owned_count,
       COALESCE(m.n,0) AS membership_count,
       CASE WHEN u.current_team_id IS NULL THEN 'null'
            WHEN t.id IS NULL THEN 'missing'
            WHEN t.user_id = u.id OR EXISTS (
              SELECT 1 FROM team_user x
              WHERE x.user_id = u.id AND x.team_id = t.id
            ) THEN 'linked' ELSE 'unrelated' END AS pointer_state
FROM users u
LEFT JOIN (SELECT user_id, COUNT(*) n FROM teams GROUP BY user_id) o
  ON o.user_id = u.id
LEFT JOIN (SELECT user_id, COUNT(*) n FROM team_user GROUP BY user_id) m
  ON m.user_id = u.id
LEFT JOIN teams t ON t.id = u.current_team_id
ORDER BY u.id;

-- C. Sve veze, stare uloge, lični timovi i nepostojeći roditelji.
SELECT t.user_id AS user_id, t.id AS team_id, 'owner' AS relation_type,
       NULL AS legacy_role, t.personal_team, u.id IS NULL AS missing_user,
       0 AS missing_team
FROM teams t LEFT JOIN users u ON u.id = t.user_id
UNION ALL
SELECT m.user_id, m.team_id, 'member', m.role, t.personal_team,
       u.id IS NULL, t.id IS NULL
FROM team_user m LEFT JOIN users u ON u.id = m.user_id
LEFT JOIN teams t ON t.id = m.team_id
ORDER BY user_id, team_id;

-- D. Sadržaj svakog objekta, uključujući personal teams i prazne timove.
SELECT t.id, t.user_id, t.personal_team,
 (SELECT COUNT(*) FROM team_user m WHERE m.team_id=t.id) AS members,
 (SELECT COUNT(*) FROM team_invitations v WHERE v.team_id=t.id) AS invitations,
 (SELECT COUNT(*) FROM products p WHERE p.team_id=t.id) AS products_count,
 (SELECT COUNT(*) FROM inventories i WHERE i.team_id=t.id) AS inventories_count,
 (SELECT COUNT(*) FROM inventory_items x JOIN inventories i
    ON i.id=x.inventory_id WHERE i.team_id=t.id) AS items_count
FROM teams t ORDER BY t.id;

-- E. Zapisi bez roditelja i veze stavki između objekata.
SELECT p.id, p.team_id FROM products p
LEFT JOIN teams t ON t.id=p.team_id WHERE t.id IS NULL;
SELECT v.id, v.team_id FROM team_invitations v
LEFT JOIN teams t ON t.id=v.team_id WHERE t.id IS NULL;
SELECT i.id, i.team_id, i.created_by FROM inventories i
LEFT JOIN teams t ON t.id=i.team_id LEFT JOIN users u ON u.id=i.created_by
WHERE t.id IS NULL OR u.id IS NULL;
SELECT x.id, x.inventory_id, x.product_id,
       i.team_id AS inventory_team, p.team_id AS product_team
FROM inventory_items x
LEFT JOIN inventories i ON i.id=x.inventory_id
LEFT JOIN products p ON p.id=x.product_id
WHERE i.id IS NULL OR p.id IS NULL OR NOT (i.team_id <=> p.team_id);

-- F. Historijski autor bez današnje veze može biti bivši zaposlenik.
SELECT i.team_id, i.created_by, COUNT(*) AS documents_count
FROM inventories i JOIN teams t ON t.id=i.team_id
WHERE i.created_by <> t.user_id AND NOT EXISTS (
 SELECT 1 FROM team_user m WHERE m.team_id=i.team_id AND m.user_id=i.created_by
)
GROUP BY i.team_id, i.created_by;

-- G. Kontrolni zbir svih redova, uključujući redove bez roditelja.
SELECT (SELECT COUNT(*) FROM users) AS users_count,
       (SELECT COUNT(*) FROM teams) AS teams_count,
       (SELECT COUNT(*) FROM team_user) AS memberships_count,
       (SELECT COUNT(*) FROM team_invitations) AS invitations_count,
       (SELECT COUNT(*) FROM products) AS products_count,
       (SELECT COUNT(*) FROM inventories) AS inventories_count,
       (SELECT COUNT(*) FROM inventory_items) AS items_count;
```

### 6.2. Redoslijed zaštite podataka

1. Prije budućih izmjena potvrditi backup i probni povrat na izolovanu kopiju. Izvršiti A–G tek nakon odobrenja. Sačuvati kontrolne rezultate i uporediv snimak ID-eva, roditeljskih veza, datuma, autora, cijena, količina i volumena. Broj redova sam ne dokazuje očuvanje sadržaja.
2. Napraviti pregled po korisniku i objektu. Jedna ispravna vlasnička veza je kandidat za Owner. Jedan pivot bez vlasništva je kandidat za Employee tek po odobrenju stare uloge. Korisnik bez veze nije automatski administrator. Ne koristiti naziv tima, email ili redoslijed ID-eva za dodjelu privilegija.
3. Ručno pregledati sve personal teams, uključujući one bez artikala, i sve konflikte iz B–F. Vlasništvo više poslovnih objekata može zahtijevati zasebne vlasničke račune. Za svaki slučaj pripremiti prijedlog vlasnika i članstva sa starim i ciljnim ID-evima. Ne brisati, spajati, preimenovati, odvajati ili prebacivati zapise bez eksplicitne odluke. Historijskog autora ne povezivati ponovo samo radi današnje pripadnosti.
4. Na kopiji prvo probati samo aditivne kolone. Posebno odobriti mapiranje starih uloga, statusa i veza. Rješavanje konflikata odvojiti od migracije šeme. Zadržati originalne team_id artikala i inventura, created_by i veze stavki. Za sumnjive dokumente zaustaviti prikaz i tražiti odluku. Ne izračunavati historiju iz trenutnih cijena.
5. Ponoviti provjere neposredno prije ograničenja uz kontrolu paralelnih upisa. Ako ostane sukob koji sprečava UNIQUE, FK ili provjeru uloga, zaustaviti taj korak. Ne preskakati zaštitu niti tiho popravljati redove. Ne pretpostaviti transakcijski rollback MySQL DDL-a.
6. Na kopiji uporediti sve poslovne redove prije i poslije, potvrditi samo odobrene razlike, testirati povrat kompatibilne verzije aplikacije i oporavak baze. Prije stvarnog prelaska odobriti termin, mapiranje, DDL i plan oporavka. Pri odstupanju zaustaviti upise i provesti odobreni oporavak. Bez destruktivnog rollbacka ili vraćanja starih nezaštićenih ruta.

## 7. Plan implementacije

Svaki korak prvo provjeriti u izolovanom okruženju. Redoslijed označava zavisnosti razvoja. Međukoraci sa djelimičnom zaštitom nisu samostalna produkcijska izdanja. Nazivi migracija su opisni, s budućim vremenskim prefiksom. Izmjene starih migracija nisu predviđene.

### 01.1. Popis i testni temelj

- **Cilj i zavisnost** Početna tačka. Potvrditi šemu, konflikte i bezbjednu testnu konekciju pomoću poglavlja 6 i 8.
- **Kreirati** `tests/Feature/Tenancy/LegacyTopologyTest.php`, `tests/Support/TenantFixtures.php`.
- **Izmijeniti** `tests/Pest.php`, `tests/TestCase.php`, `database/factories/UserFactory.php`, `database/factories/TeamFactory.php`. Dodati kontrolu konekcije prije RefreshDatabase i eksplicitne testne topologije.
- **Migracije i podaci** Nema migracija. Pregled stvarnih podataka samo naknadno i bez pisanja.
- **Rizik i testovi** Pogrešna baza ili prikriveni personal team. Provjeriti odbijanje nedozvoljene konekcije bez pokretanja resetovanja, validne i konfliktne sintetičke primjere.
- **Prihvat** Potvrđena izolacija testova, popis izuzetaka i plan oporavka. Nijedan stvarni zapis nije promijenjen.

### 01.2. Status računa, uloge i kontekst

- **Cilj i zavisnost** Nakon 01.1 izvesti jednu ulogu i pripadnost bez sporednih upisa.
- **Kreirati** `app/Enums/AccessRole.php`, `app/Tenancy/TenantContext.php`, `app/Tenancy/ResolveTenant.php`, `app/Tenancy/ValidateAssignment.php`, `tests/Feature/Tenancy/ResolveTenantTest.php`.
- **Izmijeniti** `app/Models/User.php`, `app/Models/Team.php`, `app/Providers/AppServiceProvider.php`. Uvesti čiste relacije, scoped kontekst, Gate za platformu i zajedničku provjeru dodjele u transakciji.
- **Migracija** Nova `database/migrations/*_add_access_flags_to_users.php`. Dodati is_super_admin, is_active i must_change_password. Globalna oznaka počinje kao false. Pravila inicijalizacije ostalih zastavica potvrditi prije primjene.
- **Rizik i podaci** Kriva dodjela globalne uloge ili blokada postojećih računa. Bez automatskog mapiranja pivot uloga i bez dodjele administratora u migraciji.
- **Testovi i prihvat** Sve kombinacije iz 3.2, uključujući pogrešan pokazivač i konflikt dviju tabela. Jedini validan rezultat je dozvoljeni kontekst ili kontrolisano odbijanje bez promjene baze.

### 01.3. Zatvaranje javnih i Jetstream tokova

- **Cilj i zavisnost** Nakon 01.2 zatvoriti alternativne načine kreiranja, promjene i brisanja veza.
- **Kreirati** `tests/Feature/Tenancy/BlockedTeamFlowsTest.php` i `tests/Feature/Tenancy/RegistrationDisabledTest.php`.
- **Izmijeniti** `config/fortify.php`, `config/jetstream.php`, `app/Providers/JetstreamServiceProvider.php`, `app/Providers/FortifyServiceProvider.php`, `app/Policies/TeamPolicy.php`, `app/Actions/Fortify/CreateNewUser.php`, akcije iz 2.1, `app/Models/User.php`, `routes/web.php`, `resources/views/landing.blade.php`, `resources/views/navigation-menu.blade.php`, `resources/views/teams/show.blade.php` i `resources/views/profile/show.blade.php`. Prilagoditi postojeće testove iz 8.1.
- **Migracije i podaci** Nema. Stari pozivi i članstva ostaju evidentirani. Odbiti stare akcije i promjenu uloge, zadržati potrebne profilne rute.
- **Rizik i testovi** Nedostajuća imenovana ruta može srušiti landing ili profil. Testirati web, stare potpisane pozive, direktne akcije, izlazak, promjenu uloge i brisanje.
- **Prihvat** Nema javnog GET/POST register, dodatnog objekta, switcha, poziva, generičkog članstva ili brisanja. Landing, profil i prijava se prikazuju.

### 01.4. Prijava, status i odvojene rute

- **Cilj i zavisnost** Nakon 01.2–03 uvesti jedinstvenu odluku iz poglavlja 5.
- **Kreirati** `app/Http/Middleware/EnsureAccountAccess.php`, `app/Http/Middleware/RequireTenant.php`, `app/Http/Responses/AuthenticatedRedirect.php`, `app/Http/Controllers/DashboardController.php`, `resources/views/platform/home.blade.php`, `resources/views/auth/access-unavailable.blade.php`, `resources/views/auth/change-temporary-password.blade.php`, `tests/Feature/Tenancy/AccessRoutingTest.php`.
- **Izmijeniti** `bootstrap/app.php`, `routes/web.php`, `routes/api.php`, `app/Providers/FortifyServiceProvider.php`, `app/Providers/AppServiceProvider.php`, `app/Actions/Fortify/UpdateUserPassword.php`, `app/Actions/Fortify/ResetUserPassword.php`, `tests/Feature/AuthenticationTest.php`. Vezati odgovore login i 2FA, primijeniti kontrole i na profil, Sanctum i naknadne Livewire zahtjeve.
- **Migracije i podaci** Koristi 01.2. Samo legitimna promjena lozinke mijenja pripadajuću zastavicu. Ne mijenjati tenant veze pri prijavi.
- **Rizik i testovi** Petlje, stara sesija, intended URL, zaobilaženje preko 2FA, reset i zaključani računi. Testirati sve grane iz 5.1.
- **Prihvat** Svaka uloga ima sigurno odredište. Neaktivan račun nema pristup, a nevalidna veza ne otvara poslovne ekrane.

### 01.5. Poslovne politike i Livewire

- **Cilj i zavisnost** Nakon 01.4 sprovesti matricu iz poglavlja 4 nad svim rutama, upitima i metodama.
- **Kreirati** `app/Policies/ProductPolicy.php`, `app/Policies/InventoryPolicy.php`, `app/Policies/InventoryItemPolicy.php`, `app/Livewire/TenantComponent.php`, `app/Actions/Inventory/SaveInventory.php`, `tests/Feature/Tenancy/ProductAccessTest.php`, `tests/Feature/Tenancy/InventoryAccessTest.php`, `tests/Feature/Tenancy/LivewireIsolationTest.php`.
- **Izmijeniti** `app/Models/{Product,Inventory,InventoryItem}.php`, `app/Livewire/Products/Index.php`, `app/Livewire/Inventory/{Dashboard,Create,Date,Show}.php`, odgovarajućih pet Blade predložaka u `resources/views/livewire/`, `resources/views/layouts/admin.blade.php`, `routes/web.php` i `app/Providers/AppServiceProvider.php`.
- **Migracije i podaci** Nema novih kolona. Postojeći upis provoditi atomski nakon provjere. Bez promjene historijskih cijena ili formula u ovoj fazi.
- **Rizik i testovi** Otkrivanje cijena kroz stanje, miješanje objekata, zastarjele forme i djelimični upis. Pokriti sve scenarije iz 8.2.
- **Prihvat** Oba korisnika rade samo u svom objektu. Employee nema nedopuštene podatke ni operacije, Super Admin nema poslovni pristup. Neuspješan zahtjev ne ostavlja zaglavlje ili stavke.

### 01.6. Odobrena obrada naslijeđenih veza i DB ograničenja

- **Cilj i zavisnost** Nakon 01.1–05 i odobrenja svake iznimke potvrditi pravila iz 3.3 na kopiji.
- **Kreirati** `database/migrations/*_enforce_single_team_ownership.php`, `*_enforce_employee_membership.php`, `*_protect_inventory_history.php` u istom direktoriju i `tests/Feature/Tenancy/TenantConstraintsTest.php`.
- **Izmijeniti** `app/Providers/JetstreamServiceProvider.php` za konačnu employee ulogu i `database/factories/{UserFactory,TeamFactory}.php` za ciljna pravila.
- **Migracije i podaci** Odvojiti odobreno mapiranje od DDL-a. Tačan postupak za konfliktne redove definisati nakon popisa. Ne dodavati automatsku transformaciju historije. Tek nakon čistih provjera uvesti UNIQUE, FK, zaštitu brisanja i kompatibilna ograničenja uloge.
- **Rizik i testovi** Zaključavanje tabela, neuspjeli DDL, višestruki pisci, gubitak historije. Na izolovanom MySQL-u provjeriti konkurentne dodjele, duplikate, RESTRICT, očuvanje ID-eva, sadržaja i povrat.
- **Prihvat** Nema neriješenih prekršaja potrebnih ograničenja. Sve razlike su odobrene i dokumentovane. Neriješeni podaci zaustavljaju prelazak.

### 01.7. Završna verifikacija

- **Cilj i zavisnost** Poslije svih koraka potvrditi ponašanje kao cjeline.
- **Kreirati** `tests/Feature/Tenancy/Phase01RegressionTest.php` i budući `docs/phases/PHASE_01_VERIFICATION.md`.
- **Izmijeniti** Pogođene testove iz 8.1 prema potvrđenim rezultatima i ovaj plan radi evidencije odobrenih odluka.
- **Migracije i podaci** Nema novih. Završno poređenje kopije s početnim stanjem i evidencija odobrenih razlika.
- **Rizik i testovi** Regresije profila, mobilne navigacije, autentifikacije, prava i starih sesija. Izvršiti automatizovanu i ručnu provjeru na izolovanim podacima.
- **Prihvat** Dokazi za sve kriterije iz 10.2. Zaseban commit tek poslije odobrenja.

## 8. Plan testiranja

### 8.1. Konfiguracija i postojeći testovi

`phpunit.xml:21–30` postavlja testing, SQLite :memory:, array cache, mail i sesije te sync queue. `tests/Pest.php:15` koristi RefreshDatabase. `composer.json:55–57` prije testova čisti konfiguraciju. Prilikom pregleda nisu pronađeni .env.testing ni bootstrap/cache/config.php. XML nije garancija stvarne konekcije. Nije izvršen nijedan test.

Prije budućeg izvršavanja izolovati proces od razvojnih i produkcijskih pristupnih podataka. Prije RefreshDatabase potvrditi efektivni APP_ENV, naziv konekcije, driver, bazu, URL override i eventualne dodatne konekcije. Prekinuti prije prvog upisa ako cilj nije SQLite :memory: ili izričito odobrena zasebna potrošna MySQL baza s ograničenim korisnikom. Za DDL, FK i konkurentnost koristiti zasebni MySQL. Sintetički testovi s resetovanjem ne smiju koristiti ni historijsku kopiju namijenjenu poređenju.

| Pogođeni fajlovi u tests/Feature | Potrebna prilagodba |
|---|---|
| RegistrationTest.php:6–34, AuthenticationTest.php:8–31 | Zamijeniti očekivanje uspješne registracije eksplicitnom zabranom oba zahtjeva bez skip. Prijava danas očekuje dashboard. Dodati identitete po ulozi i provjeru konačnog odredišta. |
| CreateTeamTest.php:8–15, UpdateTeamNameTest.php:8–15, DeleteTeamTest.php:9–33 | Test očekuje drugi tim. Zamijeniti zabranom, sačuvati ovlašteno preimenovanje i provjeriti zaštitu svih timova od brisanja. |
| InviteTeamMemberTest.php, LeaveTeamTest.php, RemoveTeamMemberTest.php, UpdateTeamMemberRoleTest.php:7–40 | Umjesto slobodnih poziva, izlaska, odvajanja i admin/editor promjena dokazati da stari tokovi ne mijenjaju članstva. |
| DeleteAccountTest.php, ProfileInformationTest.php, BrowserSessionsTest.php | Zabrana fizičkog brisanja i očuvanje historije, funkcionalnost profila i sesija za validne račune. |
| PasswordResetTest.php, PasswordConfirmationTest.php, UpdatePasswordTest.php, TwoFactorAuthenticationSettingsTest.php, EmailVerificationTest.php | Regresija Fortify funkcija i provjera statusa nakon promjene konfiguracije. Provjeriti uslovno preskočene testove za isključene funkcije. |
| CreateApiTokenTest.php, DeleteApiTokenTest.php, ApiTokenPermissionsTest.php, ExampleTest.php | Razlikovati isključeni Jetstream API UI od postojeće /api/user rute. Provjeriti landing bez register linkova. |

`database/factories/UserFactory.php:55–69` ima withPersonalTeam(). Zadržati ga za naslijeđene scenarije. Za zaposlenika i administratora koristiti račune bez automatskog vlasništva.

### 8.2. Nova matrica provjera

Pripremiti dva objekta A i B, vlasnika i zaposlenika za svaki, globalnog administratora bez članstva, deaktiviran račun, račun bez veze i konfliktne primjere. Konfliktne slučajeve koje konačna šema zabranjuje testirati na izolovanoj prethodnoj šemi ili kao ulaz resolvera.

| Provjera | Očekivani dokaz |
|---|---|
| Javna registracija, pozivnice i stari linkovi | GET i POST nisu dostupni. Nema novih korisnika, timova, članstava niti poslanih poziva. Login, reset, 2FA, profil i odjava rade. |
| Prijava Owner i Employee | Tačan objekat prema vlasništvu ili pivotu i s null ili pogrešnim current_team_id. Nema promjene tima ni upisa pri čitanju. |
| Nema veze, više veza, nepoznata uloga, nepostojeći objekat, vlasnik i član | Nema poslovnog odgovora, automatskog tima, izbora, promjene podataka ili redirect petlje. |
| Kreiranje, switch, izlazak, dodjela privilegija | Direktne rute, stare komponente i akcije su nedostupne ili odbijene. Identitet, prava i veze ostaju isti. |
| Artikli i dashboard | Lista, pretraga, paginacija, zbir i prikaz sadrže samo A. Vlasnik smije dodati artikal u A, zaposlenik ne smije. Nema nabavnih podataka u odgovoru zaposlenika. |
| Inventure i detalji | Obje uloge imaju dozvoljene operacije unutar A. Pregled ID-a iz B ne odaje podatke. Historija, autor, prethodno stanje, proizvodi stavki i zbir pripadaju A. |
| Naknadne Livewire akcije | Nakon mount promijeniti validnost članstva ili deaktivirati testni račun. Render, pretraga, paginacija i save moraju ponovo provjeriti pristup. Za tuđe ili nepoznate ključeve artikala, inventure i objekta nema djelimičnog upisa. |
| Osjetljivi rezultati | Pregledati HTML, Livewire stanje i odgovor nakon akcije. Konobar vidi dozvoljeni pojedinačni rezultat, bez nabavnih cijena, nabavnih iznosa i dugoročne analitike. |
| Platforma | Samo čist Super Admin pristupa platformi. Nema poslovnih upita za njega. Stari admin i editor nemaju platformske privilegije. |
| Privremena lozinka i deaktivacija | Nema poslovnog pristupa do uspješne promjene. Deaktivacija prekida i postojeću sesiju, API i naknadni Livewire pristup bez gubitka dokumenata. |
| Zaštita historije i konkurentnost | Neuspjelo brisanje korisnika, objekta ili artikla čuva zaglavlja i stavke. Paralelna dodjela ne proizvodi dvostruku vezu. Provjeriti stanje prije i poslije odobrenog prelaska. |

Ručno provjeriti desktop i mobilni meni, ulaz za sve tri uloge, direktno otvaranje dozvoljenih i zabranjenih stranica, povratak u ranije otvoren ekran poslije opoziva pristupa i promjenu lozinke. Evidentirati očekivani i dobijeni rezultat bez tajnih podataka.

## 9. Rizici i otvorena pitanja

| Prioritet | Rizik | Kontrola |
|---|---|---|
| P0 | Pogrešan objekat ili eskalacija prava kroz naslijeđenu ulogu | Jednoznačna veza, odvojeni Gate, bez automatskog mapiranja |
| P0 | Gubitak historije kroz kaskade, purge ili brisanje računa | Blokada akcija, RESTRICT, kopija i provjeren oporavak |
| P0 | Stara forma ili pogrešni roditelji miješaju objekte | Nova provjera na svakom zahtjevu i atomski upis |
| P0 | Konobar dobija nabavne podatke preko cijena ili izvedenih iznosa | Serverska projekcija i testovi odgovora |
| P0 | Testovi ili DDL zahvataju stvarne podatke | Izolacija, provjera prije resetovanja i odobrenje promjena |
| P1 | Blokada validnih klijenata, gubitak profila ili nedostajuće rute | Popis prije aktivacije, pregled imenovanih ruta i regresijski testovi |

### 9.1. Poslovne odluke

1. Nakon popisa, koji korisnik zadržava koje vlasništvo i kako postupiti s više timova, personal teams i istovremenim članstvima? Ko odobrava pojedinačne izuzetke?
2. Kako mapirati postojeće admin, editor, prazne i druge uloge? Ko je prvi ovlašteni Super Admin izvan članstva i kako se odobrava njegovo inicijalno postavljanje?
3. Koji postojeći računi ostaju aktivni i kome je obavezna promjena lozinke? Kako će se kasnije dostavljati privremeni podaci?
4. Koji finansijski iznos konobar smije vidjeti za pojedinačnu inventuru prije završetka metodologije Phase 05? Nabavne cijene ostaju zabranjene.
5. Hoće li Super Admin ikada dobiti poseban pristup poslovnim podacima i pod kojim uslovima? Do odluke nema takvog pristupa.

### 9.2. Tehničke odluke

- Nakon provjere stvarne šeme potvrditi podršku za CHECK, imena stranih ključeva, način sigurnog uvođenja RESTRICT i termin kontrolisanog prelaska.
- Potvrditi ostaje li current_team_id samo radi kompatibilnosti ili se kasnije usklađuje odobrenim postupkom. Ni u jednoj varijanti ne daje ovlaštenje.
- Postoje li drugi pisci članstava mimo aplikacije i treba li dodatna zaštita između tabela na nivou baze?
- Potvrditi mjesto izolovane MySQL provjere i odgovornost za backup, probni povrat i odobrenje mapiranja.

## 10. Granice i kriteriji završetka

### 10.1. Kasnije faze

| Faza | Odgođeni obim |
|---|---|
| 02 | Puni Super Admin panel, kreiranje klijenta, vlasnika i objekta, aktivacija |
| 03 | Vlasnički ekran zaposlenika, direktno kreiranje, reset, deaktivacija i ponovna aktivacija |
| 04 | Puni katalog, uređivanje, arhiviranje i pravila cijena |
| 05 | Draft/Final, ulazi, otpisi, potrošnja, pazar, historijske cijene i korekcije |
| 06 | Konačni dashboard i finansijski izvještaji |
| 07 | Pretplate, uplate i pravila isteka |
| 08 | Vizualni redizajn, mobilna dorada i landing s kontakt formom |
| 09–10 | Cjelovita verifikacija, deployment i pilot. Testiranje se provodi i u svakom prethodnom koraku. |

Phase 01 mora zaštititi sadašnje ekrane i podatke čak i kada puna funkcionalnost dolazi kasnije. Završetak Phase 01 ne potvrđuje ispravnost poslovnih obračuna.

### 10.2. Acceptance criteria za Phase 01

- [ ] Potvrđena je stvarna šema, evidentirani su svi konflikti i odobrena njihova obrada. Nema automatskog brisanja, spajanja ili premještanja podataka.
- [ ] Svaki aktivni poslovni račun ima tačno jednu valjanu vezu. Svaki objekat ima jednog vlasnika. Globalni administrator nema tenant članstvo ni automatski poslovni pristup.
- [ ] Nevažeći kontekst sigurno odbija poslovni pristup. Promjena pokazivača ne daje pravo na drugi objekat.
- [ ] Zatvoreni su registracija, samostalno kreiranje, promjena objekta, generičke pozivnice, izmjene uloga, izlazak i opasno brisanje, uključujući direktne serverske akcije.
- [ ] Prijava, 2FA, reset, profil i odjava rade. Deaktivacija i obavezna promjena lozinke primjenjuju se i na postojeće sesije.
- [ ] Direktne rute, Livewire akcije, svi poslovni upiti i prikaz podataka poštuju matricu prava. Nema otkrivanja nabavnih podataka konobaru.
- [ ] Navigacija koristi „Objekat“ bez birača i kreiranja. Nema nepostojećih linkova, pogrešnih odredišta ili petlji.
- [ ] Ograničenja baze i konkurentni upisi provjereni su u izolaciji. Historijski podaci, veze i autorstvo očuvani su uz dokumentovane odobrene razlike.
- [ ] Relevantni automatizovani i ručni testovi imaju evidentirane rezultate. Preostale odluke koje utiču na prihvat riješene su prije zatvaranja faze.
