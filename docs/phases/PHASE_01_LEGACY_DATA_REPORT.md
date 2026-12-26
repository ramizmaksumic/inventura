# Inventura App – Phase 01.1 – Legacy Data Inspection

**Datum pregleda** 25.12.2026.  
**Status** Pregled završen. Odluka o vlasništvu je otvorena.

Osnova pregleda su [specifikacija projekta](../PROJECT_SPECIFICATION.md) i [plan Phase 01](PHASE_01_IMPLEMENTATION_PLAN.md), poglavlja 3, 6.1 i 8.1.

## 1. Sažetak stvarnog stanja

**Korisnik 1 posjeduje objekte 1 i 2.** To je jedini pronađeni sukob s pravilom jednog objekta po vlasniku. Uvođenje UNIQUE na teams.user_id trenutno bi bilo neuspješno. Svi poslovni zapisi iz pregledanih tabela pripadaju objektu 2, Test kafe. Korisnik 1 je autor svih 76 inventura.

Prije upita A–G potvrđeni su lokalna konfiguracija iz .env, TCP konekcija na 127.0.0.1:3307 te odgovori DATABASE(), @@port i VERSION(). Aktivna baza je **inventura**, server **MySQL 8.4.13**. Izvršeni su samo SELECT upiti. Upit D proširen je nazivom objekta. Dodatno su grupisani autori inventura i uloge pozivnica bez čitanja adresa primalaca. Rezultati su stanje u trenutku pregleda, bez zaključavanja tabela.

| Tabela | Broj redova |
|---|---:|
| users | 2 |
| teams | 3 |
| team_user | 0 |
| team_invitations | 1 |
| products | 8 |
| inventories | 76 |
| inventory_items | 230 |

## 2. Korisničke veze

| ID korisnika | current_team_id | Broj vlasništava | ID objekata u vlasništvu | Članstva | Pivot uloge | Nalaz |
|---:|---:|---:|---|---:|---|---|
| 1 | 2 | 2 | 1, 2 | 0 | Nema | Pokazivač je povezan, ali vlasništvo nije jednoznačno. |
| 2 | 3 | 1 | 3 | 0 | Nema | Jednoznačno vlasništvo nad ličnim timom. |

Oba pokazivača upućuju na postojeći objekat u vlasništvu korisnika. Nijedan ne dokazuje autorizaciju. Strogi TenantContext bi korisniku 1 odbio pristup dok se ne riješi višestruko vlasništvo. Korisnik 2 zadovoljava strukturni uslov za Owner. Poslovna namjena njegovog objekta nije utvrđena.

## 3. Objekti i poslovni podaci

| ID | Naziv | ID vlasnika | personal_team | Zaposlenici | Pozivnice | Artikli | Inventure | Stavke |
|---:|---|---:|---|---:|---:|---:|---:|---:|
| 1 | Kafe Ramiz | 1 | Da | 0 | 0 | 0 | 0 | 0 |
| 2 | Test kafe | 1 | Ne | 0 | 1 | 8 | 76 | 230 |
| 3 | Irma's Team | 2 | Da | 0 | 0 | 0 | 0 | 0 |

Zaposlenici su broj redova team_user, bez vlasnika i pozivnica. Objekat 2 ima jednu sačuvanu pozivnicu s naslijeđenom ulogom admin. Ona ne dokazuje članstvo, identitet zaposlenika ni pravo na globalnu administraciju. Naziv „Test kafe“ sam po sebi ne govori smiju li se podaci ukloniti.

## 4. Provjera konflikata i integriteta

| Provjera iz plana | Rezultat |
|---|---|
| B–C. Više vlasništava | 1 korisnik, ID 1 |
| B–C. Vlasnik i član istovremeno, više članstava ili korisnici bez objekta | 0 u svakoj grupi |
| B. Prazni, nepostojeći ili nepovezani pokazivači | 0 |
| C. Nepoznate ili prazne pivot uloge | 0, tabela članstava je prazna |
| C. Timovi bez vlasnika ili članstva bez roditelja | 0 |
| D. Prazni lični timovi | 2, objekti 1 i 3 |
| D. Lični timovi sa artiklima, inventurama ili stavkama | 0 |
| E. Artikli ili pozivnice bez objekta | 0 |
| E. Inventure bez objekta ili autora | 0 |
| E. Stavke bez inventure ili artikla | 0 |
| E. Različiti objekti artikla i inventure iste stavke | 0 |
| F. Historijski autori bez današnje veze s objektom | 0 |
| G. Poređenje ukupnih brojeva i pregleda po objektima | 8 artikala, 76 inventura i 230 stavki se podudaraju |

Prazan lični tim znači da nema članova, pozivnica ni poslovnih redova u pregledanim tabelama. Njegova namjena i eventualne veze izvan ovog opsega nisu potvrđene. Provjera veza ne potvrđuje ispravnost finansijskih obračuna.

## 5. Stvarna struktura baze, indeksi i strani ključevi

Upit A potvrdio je primarni ključ id tipa BIGINT UNSIGNED na svih sedam tabela. Sve imaju nullable created_at i updated_at tipa TIMESTAMP. Ostali identifikatori su BIGINT UNSIGNED. Znak ? označava nullable kolonu. Za korisnike su prikazana samo strukturna obilježja potrebna za ovu fazu.

| Tabela | Relevantne kolone | Dodatni indeksi pored PRIMARY(id) |
|---|---|---|
| users | current_team_id?, profilna i autentifikacijska polja. Nema is_super_admin, is_active ni must_change_password. | UNIQUE(email). Nema indeksa na current_team_id. |
| teams | user_id, name VARCHAR(255), personal_team TINYINT(1) | INDEX(user_id), bez jedinstvenosti |
| team_user | team_id, user_id, role VARCHAR(255)? | UNIQUE(team_id, user_id), bez zasebnog UNIQUE(user_id) |
| team_invitations | team_id, email VARCHAR(255), role VARCHAR(255)? | UNIQUE(team_id, email) |
| products | team_id, name i unit_type VARCHAR(255), package_volume i dose_size DECIMAL(8,3)?, doses_per_package INT?, barcode i category VARCHAR(255)?, purchase_price i sell_price DECIMAL(10,2)? | INDEX(team_id) |
| inventories | team_id, inventory_date DATE, created_by | INDEX(team_id), INDEX(created_by) |
| inventory_items | inventory_id, product_id, quantity, previous_quantity i difference INT?, volume, previous_volume i volume_difference DECIMAL(10,3)? | INDEX(inventory_id), INDEX(product_id) |

Svih šest pronađenih stranih ključeva koristi ON DELETE CASCADE.

| Strani ključ | Roditelj | Posljedica fizičkog brisanja roditelja |
|---|---|---|
| inventories_created_by_foreign | users.id | Brisanje korisnika 1 izlaže gubitku svih 76 inventura i posredno 230 stavki. |
| inventories_team_id_foreign | teams.id | Brisanje objekta 2 uklanja sve inventure. |
| inventory_items_inventory_id_foreign | inventories.id | Brisanje inventure uklanja njene stavke. |
| inventory_items_product_id_foreign | products.id | Brisanje artikla uklanja njegove historijske stavke. |
| products_team_id_foreign | teams.id | Brisanje objekta 2 uklanja svih 8 artikala. |
| team_invitations_team_id_foreign | teams.id | Brisanje objekta 2 uklanja i pozivnicu. |

Nema FK za users.current_team_id, teams.user_id ni roditelje u team_user. Postojeće stanje bez siročadi ne garantuje budući integritet. Zasebni ključevi stavki ne provjeravaju jednakost objekata. Dva zasebna jedinstvena indeksa ne bi isključila vlasništvo i članstvo istog korisnika u različitim tabelama.

## 6. Prijedlog prilagođavanja i uticaj

**Sačuvati sva tri objekta do odluke.** Nije izvršena nijedna korekcija, dodjela uloge ili promjena pokazivača.

| Predloženi postupak | Uticaj na podatke i pristup |
|---|---|
| Zadržati objekat 2 i predložiti korisnika 1 za njegovog Ownera nakon razrješenja objekta 1. | Ostaju isti ID objekta, autor i sve veze 8 artikala, 76 inventura i 230 stavki. Nije potrebno premještanje poslovnih redova. |
| Za objekat 1 potvrditi da li je zaseban klijent. Ako jeste, razmotriti zaseban odobren vlasnički račun. Ako nije, zadržati stanje do odluke o njegovoj sudbini. | Poseban račun i promjena vlasništva mijenjali bi korisničke veze i pristup. Samo promjena naziva, personal_team ili current_team_id ne uklanja sukob. Bez odluke ostaje blokiran UNIQUE i strogi pristup korisnika 1. |
| Zadržati objekat 3 i korisnika 2 kao kandidata za Owner prema postojećoj vezi. Potvrditi poslovnu namjenu prije aktivacije. | Nema potrebne promjene vlasništva ili pokazivača. Ne zaključivati da je korisnik 2 zaposlenik objekta 2. |
| Ne pretvarati postojeće korisnike u Employee. Sačuvati stari poziv admin i naknadno zatvoriti prihvat starih poziva prema planu. | Trenutno nema potvrđenog kandidata iz team_user. Nema novih članstava ni automatskih privilegija. Zatvaranje prihvata bi spriječilo stvaranje veze po starom pozivu. |
| Super Admina odrediti odvojeno uz eksplicitno odobrenje. | Oba postojeća korisnika imaju vlasništvo. Nikome se automatski ne daju globalne privilegije. |
| Uvesti TenantContext i Laravel Policies po prihvaćenom planu, najprije na sintetičkim primjerima. | Čitanje ne mijenja veze. Korisnik s konfliktom ostaje bez poslovnog pristupa pri strogoj provjeri, zato ne uključivati pravilo na stvarnoj bazi prije rješenja. |
| Nakon odobrenja i provjerenog oporavka isprobati UNIQUE i FK zaštite na izolovanoj kopiji. | UNIQUE na team_user.user_id trenutno nema duplikata. UNIQUE na teams.user_id ima prepreku. RESTRICT bi sprečavao kaskadni gubitak historije. Ne mijenjati šemu bez zasebnog plana. |

## 7. Statički pregled testnog okruženja

| Izvor | Nalaz |
|---|---|
| phpunit.xml | APP_ENV=testing, SQLite :memory:, cache, mail i sesije u memoriji, queue sync. DB postavke nemaju force. |
| tests/Pest.php | RefreshDatabase je uključen za Feature testove. Pogrešna efektivna konekcija predstavlja rizik za podatke. |
| tests/TestCase.php | Prazna podklasa Laravel TestCase bez dodatne provjere ciljne baze. |
| database/factories/UserFactory.php | current_team_id je početno null. withPersonalTeam() uz aktivne timove kreira vlasništvo nad ličnim timom. |
| database/factories/TeamFactory.php | Podrazumijeva novog vlasnika preko User::factory() i personal_team=true. |
| .env.testing | Nije pronađen u korijenu projekta. |
| bootstrap/cache/config.php | Standardni config cache nije pronađen. |

**Preporuka za izolaciju** U zasebnom testnom procesu isključiti pristup lokalnim i produkcijskim podacima. Prije inicijalizacije RefreshDatabase provjeriti efektivno okruženje, driver, bazu, eventualni URL, cache konfiguracije i dodatne konekcije. Dozvoliti samo SQLite :memory: za redovne testove ili zasebni potrošni MySQL 8.4 s ograničenim pravima za FK, DDL i konkurentnost. Prekinuti prije prvog upisa ako cilj nije potvrđen. Nikad koristiti lokalnu inventura ili kopiju namijenjenu historijskom poređenju za testove koji resetuju bazu.

Pripremiti sintetičke primjere vlasnika, zaposlenika i globalnog administratora bez implicitnog ličnog tima za posljednje dvije uloge. Posebno reprodukovati dvostruko vlasništvo korisnika 1 i pokazivač samo na jedan od timova. Konfiguracija nije mijenjana, testovi nisu pokretani i efektivna testna izolacija još nije dokazana.

## 8. Otvorene odluke i sljedeći korak

1. Da li korisnik 1 zadržava Test kafe i koja je namjena objekta Kafe Ramiz? Ako je zaseban objekat, ko treba biti njegov jedini vlasnik?
2. Da li korisnik 2 ostaje vlasnik objekta Irma's Team i treba li taj objekat aktivirati kao klijenta?
3. Da li stara pozivnica predstavlja stvarnu potrebu za zaposlenikom? Ako da, identitet i ulogu potvrditi odvojeno kroz budući kontrolisani proces.
4. Ko će biti prvi Super Admin izvan članstva i kako odrediti početne statuse postojećih računa?

**Sljedeći korak** Potvrditi namjenu i vlasništvo objekta 1, zatim odobriti mapiranje objekata i pripremiti izolovani testni temelj iz 01.1. Prije budućih izmjena provjeriti backup i probni oporavak, ponoviti A–G i uporediti redove prije i poslije na kopiji. Uvođenje ograničenja ostaje blokirano dok se sukob vlasništva ne razriješi. Nije potrebno prebacivati historijske inventure radi provjere.

Tokom pregleda nisu izvršene izmjene zapisa ili strukture baze, migracije, seederi, testovi ni Git commit.
