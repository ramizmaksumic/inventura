# Inventura App — Decision Log

Evidentira poslovne i tehničke odluke donesene tokom razvoja. Odluke su izvedene iz postojeće dokumentacije (`docs/PROJECT_SPECIFICATION.md`, `docs/phases/*`) i ne predstavljaju nove, samostalno donesene pretpostavke.

**Status vrijednosti:** Usvojeno · Predloženo · Otvoreno · Zamijenjeno novom odlukom.

---

### D-001 — Jedan Jetstream Team = jedan objekat = jedna pretplatnička jedinica

- **Datum:** 25.12.2026. (specifikacija v0.1.0)
- **Kontekst:** Naslijeđena Jetstream arhitektura dopušta da jedan korisnik posjeduje više timova i da timovi služe kao generička grupa. Poslovni model zahtijeva jasnu granicu: jedan ugostiteljski objekat.
- **Odluka:** Jedan Jetstream Team predstavlja tačno jedan objekat i jednu pretplatničku jedinicu. Vlasnički nalog ima najviše jedan objekat; objekat ima tačno jednog vlasnika.
- **Obrazloženje:** Izbjegava novi domenski model i koristi postojeću Jetstream infrastrukturu (timovi, pozivnice, pivot tabela) uz minimalne strukturne izmjene.
- **Posljedice:** UI koristi naziv "Objekat" umjesto "Team", bez Team Switcher-a. `UNIQUE(teams.user_id)` i `UNIQUE(team_user.user_id)` uvedeni u Phase 01.6. Postojeći legacy konflikt dvostrukog vlasništva morao je biti ručno razriješen prije uvođenja ograničenja (vidi D-010).
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §3; `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §3.1.

---

### D-002 — Jetstream Teams ostaje tenant osnova, bez redizajna

- **Kontekst:** Alternativa bi bila uvođenje potpuno novog tenant modela (npr. `Account`/`Venue`) odvojenog od Jetstream Team-a.
- **Odluka:** Zadržati postojeće Jetstream modele, relacije i interne identifikatore (team_id, team_user) gdje god je to opravdano. Ne instalirati nove pakete za multi-tenancy.
- **Obrazloženje:** Minimizuje rizik migracije stvarnih podataka i izbjegava nepotrebnu tehnološku promjenu (spec §2: "Ne planiraju se nepotrebne migracije na druge frameworke").
- **Posljedice:** Autorizacija se gradi kao dodatni sloj (`app/Tenancy/*`, `app/Policies/*`) iznad Jetstream-a, ne kao zamjena. Jetstream-ova vlastita permission matrica (admin/editor) se ne koristi za poslovnu autorizaciju — zamijenjena jednom ulogom `employee` čisto dokumentaciono u Phase 01.6.
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §2, §3; `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §3.1.

---

### D-003 — Super Admin je odvojen od tenant uloga, bez automatskog pristupa poslovnim podacima

- **Kontekst:** Naslijeđeni kod nema koncept globalnog administratora; stari "admin"/"editor" su bile Jetstream timske uloge, ne platformske uloge.
- **Odluka:** Uveden `users.is_super_admin` (boolean, default false) kao potpuno odvojena oznaka od tenant vlasništva/članstva. Super Admin nema Jetstream tim i nema automatski pristup poslovnim (tenant) podacima bilo kojeg objekta.
- **Obrazloženje:** Jasno razdvaja platformsku administraciju (klijenti, pretplate) od poslovnih podataka klijenata (artikli, inventure, cijene), u skladu sa principom najmanje privilegije.
- **Posljedice:** Svaki budući zahtjev da Super Admin vidi poslovne podatke klijenta zahtijeva posebnu, eksplicitnu odluku (vidi D-011, otvoreno).
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §4.1, §4.4; `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §3.1.

---

### D-004 — Kontrolisana registracija klijenata, bez javne samoregistracije

- **Kontekst:** Fortify podrazumijevano omogućava javnu registraciju koja automatski kreira vlasništvo nad ličnim timom.
- **Odluka:** `Features::registration()` isključen u Fortify konfiguraciji. Jedini put do novog klijenta je: landing page → kontakt forma → ručni kontakt → uplata → Super Admin kreira objekat i vlasnički nalog.
- **Obrazloženje:** MVP cilja kontrolisan, ručno kurirani onboarding uz ručnu naplatu; javna registracija bi zahtijevala i automatsku naplatu i dodatnu validaciju koje nisu dio MVP-a.
- **Posljedice:** Svi javni register linkovi uklonjeni sa landing page-a. Arhitektura mora ostati otvorena za kasnije uvođenje samostalne registracije (spec §5), ali to nije aktivirano.
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §5; `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §5.1.

---

### D-005 — Vlasnik direktno kreira zaposlenike, bez email pozivnica

- **Kontekst:** Jetstream podrazumijevano koristi email pozivnice (`team_invitations`) za dodavanje članova tima.
- **Odluka:** U MVP-u se pozivnice ne koriste za zaposlenike. Vlasnik direktno kreira zaseban korisnički račun (ime, email, privremena lozinka, uloga) koji se automatski dodjeljuje njegovom objektu.
- **Obrazloženje:** Jednostavniji i brži tok za vlasnika koji često fizički predaje pristupne podatke zaposleniku (kafić/bar kontekst), bez čekanja na email interakciju.
- **Posljedice:** Jetstream invitation flow (slanje, prihvat, stari potpisani linkovi) zatvoren u Phase 01.3. Zaposlenik mora promijeniti privremenu lozinku pri prvoj prijavi.
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §6; `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §2.1.

---

### D-006 — Konobar vidi operativni finansijski rezultat pojedinačne inventure, ali ne nabavne podatke

- **Kontekst:** Trebalo je odlučiti koliko finansijske informacije zaposlenik (konobar) smije vidjeti.
- **Odluka:** Konobar može vidjeti finansijski rezultat i historiju inventura **svog objekta** i pojedinačne inventure koju je kreirao/završio, ali nikad nabavne cijene, vrijednost zaliha po nabavnoj cijeni, niti dugoročnu poslovnu analitiku.
- **Obrazloženje:** Transparentnost prema zaposleniku o rezultatu njegovog rada (ravnoteža odgovornosti), uz zaštitu poslovno osjetljivih nabavnih podataka koji pripadaju isključivo vlasniku.
- **Posljedice:** Serverska projekcija (ne samo Blade uslov) uklanja `purchase_price` i izvedene nabavne iznose iz Livewire javnog stanja za Employee ulogu — implementirano i testirano u Phase 01.5 (potvrđeno da se ključ `purchase_price` ne pojavljuje u `wire:snapshot` JSON-u za Employee).
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §4.3, §4.4; `docs/phases/PHASE_01_5_VERIFICATION.md`.

---

### D-007 — Nabavne cijene dostupne isključivo vlasniku

- **Kontekst:** Proizlazi direktno iz D-006, ali vrijedi i nezavisno od finansijskog rezultata inventure — za katalog artikala, dashboard i izvještaje.
- **Odluka:** Nabavne cijene i sve iz njih izvedene vrijednosti (vrijednost zaliha po nabavnoj cijeni, marža) vidljive su isključivo vlasniku. Pristup Super Admina ovim podacima ostaje zasebno, otvoreno pitanje (vidi D-011).
- **Obrazloženje:** Nabavna cijena je osjetljiva poslovna informacija (odnos sa dobavljačima, marža) koju vlasnik tipično ne dijeli sa zaposlenicima.
- **Posljedice:** Svaka buduća komponenta koja prikazuje cijene mora eksplicitno provjeriti ulogu prije uključivanja nabavne cijene u upit/prikaz/serijalizaciju, ne samo u template.
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §4.4 (tabela ovlaštenja).

---

### D-008 — Status vlasničkog računa i status objekta/pretplate su nezavisni

- **Kontekst:** Trebalo je odlučiti da li deaktivacija vlasnika automatski deaktivira i objekat/zaposlenike, i obrnuto.
- **Odluka:** Status korisničkog računa (aktivan/neaktivan) odvojen je od statusa objekta i pretplate. Deaktivacija vlasničkog računa onemogućava rad tog vlasnika (uključujući dodjelu zaposlenika), ali aktivni zaposlenici zadržavaju pristup dok objekat ima postojećeg vlasnika bez konfliktnih članstava.
- **Obrazloženje:** Omogućava precizniju administrativnu kontrolu (npr. privremeno suspendovati vlasnika zbug neplaćanja bez da se prekine rad cijelog osoblja istog trena, ili obrnuto).
- **Posljedice:** Pravila statusa objekta i pretplate (šta se dešava kad *objekat*, ne vlasnik, postane neaktivan) ostaju za kasniju fazu (Phase 07).
- **Status:** Usvojeno (za status računa). Pravila statusa objekta/pretplate: Otvoreno (vidi D-013).
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §6.1.

---

### D-009 — Historijski poslovni podaci se ne brišu

- **Kontekst:** Naslijeđeni kod je imao CASCADE brisanje na FK-ovima products/inventories/inventory_items, što znači da brisanje korisnika ili artikla briše i historijske inventure (audit nalaz F-04).
- **Odluka:** Historijske inventure, stavke i evidencija autorstva moraju biti sačuvane čak i nakon brisanja/deaktivacije korisnika ili artikla. Fizičko brisanje objekta, korisnika ili artikla iz aplikacije je blokirano; gdje god je potrebno "ukloniti" nešto, koristi se deaktivacija/arhiviranje, ne DELETE.
- **Obrazloženje:** Finansijski i poslovni integritet zahtijeva da prošli obračuni ostanu provjerljivi; brisanje bi moglo sakriti ili uništiti dokaz o prošlom poslovanju.
- **Posljedice:** Phase 01.6 je promijenila FK ponašanje sa CASCADE na RESTRICT na `products.team_id`, `inventories.{team_id,created_by}`, `inventory_items.{inventory_id,product_id}`. Aplikacijski kod (`Team::booted()`) dodatno baca `AuthorizationException` na pokušaj brisanja tima kroz aplikaciju.
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §9; `docs/analiza.md` F-04; `docs/phases/PHASE_01_6_VERIFICATION.md` §3.

---

### D-010 — Razrješenje legacy konflikta dvostrukog vlasništva (Phase 01.6)

- **Datum:** 25.12.2026.
- **Kontekst:** Popis stvarnih podataka (Phase 01.1) otkrio je da korisnik id=1 (Ramiz) posjeduje dva tima: prazan "Kafe Ramiz" (id=1, lični tim) i "Test kafe" (id=2, sav stvarni poslovni sadržaj — 8 artikala, 76 inventura, 230 stavki). Korisnik id=2 (Irma) posjedovao je prazan lični tim "Irma's Team" (id=3). Postojala je i jedna stara pozivnica na "Test kafe" sa naslijeđenom ulogom "admin".
- **Odluka:** Obrisati prazne timove "Kafe Ramiz" (id=1) i "Irma's Team" (id=3). Obrisati staru pozivnicu. Ramiz zadržava isključivo "Test kafe". Kreirati nov, zaseban prvi Super Admin nalog (info@reunionagencija.com) — ne pretvarati Ramiza, Irmu, niti stari admin/editor poziv u Super Admina.
- **Obrazloženje:** Prazni lični timovi nisu imali nikakav poslovni sadržaj niti zavisnosti; brisanje nije rizikovalo gubitak podataka. Nov zaseban Super Admin nalog izbjegava miješanje platformske i tenant uloge na istom nalogu.
- **Posljedice:** Nakon ovoga, `UNIQUE(teams.user_id)` i `UNIQUE(team_user.user_id)` mogli su biti uvedeni bez konflikta. Irma trenutno nema nijedan objekat (ni vlasništvo ni članstvo) — ostaje tako dok se ne odluči drugačije.
- **Status:** Usvojeno (izvršeno na stvarnoj bazi uz prethodni backup).
- **Izvor:** `docs/phases/PHASE_01_LEGACY_DATA_REPORT.md`; `docs/phases/PHASE_01_6_VERIFICATION.md` §1.

---

### D-011 — Pristup Super Admina poslovnim podacima klijenata

- **Kontekst:** Specifikacija eksplicitno označava ovo kao otvoreno pitanje (oznaka "Zasebno" u tabeli ovlaštenja §4.4) — treba li Super Admin ikad vidjeti tenant poslovne podatke (npr. radi podrške klijentu).
- **Odluka:** Nije donesena. Do odluke, Super Admin nema nikakav pristup tenant poslovnim podacima, ni za pregled ni za podršku.
- **Obrazloženje:** Nema trenutne poslovne potrebe koja bi opravdala taj pristup prije nego što postoji formalan proces (npr. audit log, eksplicitan "pristupi uz dozvolu" tok).
- **Posljedice:** Svaka buduća potreba (npr. podrška klijentu) zahtijeva prvo ovu odluku, zatim implementaciju odgovarajućeg kontrolisanog mehanizma — ne ad-hoc Gate::before izuzetak.
- **Status:** Otvoreno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §4.1, §4.4, §14 (pitanje #8); `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §9.1.

---

### D-012 — Ručno evidentiranje uplata za MVP, bez automatske online naplate

- **Kontekst:** Trebalo je odlučiti da li MVP uključuje integraciju sa platnim servisom.
- **Odluka:** MVP ne uključuje automatsku online naplatu. Super Admin ručno evidentira uplate i aktivira/produžava pretplatu na osnovu toga.
- **Obrazloženje:** Mali broj pilot klijenata na početku ne opravdava kompleksnost i trošak integracije platnog servisa prije validacije proizvoda.
- **Posljedice:** Arhitektura treba ostati otvorena za kasnije uvođenje automatizovane naplate (spec §5), ali to nije dio MVP opsega (Phase 07).
- **Status:** Usvojeno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §7.1, §12.

---

### D-013 — Cijena pretplate, ograničenja paketa i pristup nakon isteka

- **Kontekst:** Tri usko povezana otvorena pitanja o poslovnom modelu pretplate.
- **Odluka:** Nije donesena. Predloženo (nije usvojeno): neograničen broj zaposlenika/artikala/inventura po objektu; nakon isteka dozvoliti pregled historijskih podataka ali onemogućiti nove inventure i poslovne izmjene.
- **Obrazloženje:** Čeka poslovnu odluku vlasnika projekta prije implementacije Phase 07 kontrole pristupa.
- **Posljedice:** Phase 07 ne može implementirati kontrolu pristupa po statusu pretplate dok ovo nije odobreno.
- **Status:** Predloženo (čeka potvrdu).
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §7.2, §7.3, §14 (pitanja #1, #2, #3).

---

### D-014 — Metodologija obračuna potrošnje, procijenjenog prometa i korekcija

- **Kontekst:** Audit je otkrio da naslijeđeni kod pogrešno izjednačava svako smanjenje zaliha sa prodajom i svako povećanje sa manjkom (F-01, F-02), bez ulaza robe/otpisa kao zasebnih koncepata.
- **Odluka:** Nije donesena. Usvojeno je samo načelo da razlika između dvije inventure **ne predstavlja automatski** ostvareni promet ili manjak, i da se procijenjeni pazar mora jasno razlikovati od stvarno ostvarenog prometa.
- **Obrazloženje:** Tačna formula je poslovno pitanje specifično za ugostiteljsku praksu klijenata, ne tehnička pretpostavka koju programer treba nagađati.
- **Posljedice:** Phase 05 ne smije početi implementaciju obračuna prije nego što se ova metodologija eksplicitno odobri.
- **Status:** Otvoreno.
- **Izvor:** `docs/PROJECT_SPECIFICATION.md` §9, §14 (pitanja #4, #5, #6); `docs/analiza.md` F-01, F-02, §9.

---

### D-015 — SQLite izolacija automatizovanih testova; MySQL samo na odobrenoj potrošnoj bazi

- **Kontekst:** Postoji stvarna produkcijska MySQL baza sa stvarnim poslovnim podacima. Rizik da testovi (posebno `RefreshDatabase`) slučajno obrišu ili izmijene tu bazu.
- **Odluka:** Svi standardni automatizovani testovi izvršavaju se isključivo protiv SQLite `:memory:` (`phpunit.xml`, `.env.testing`). `tests/TestCase.php` i `tests/IsolatedRefreshDatabase.php` eksplicitno provjeravaju efektivnu konekciju prije `RefreshDatabase` i odbijaju nastavak ako cilj nije SQLite. MySQL-specifično ponašanje (FK RESTRICT, UNIQUE konflikti, konkurentnost) testira se samo na zasebnoj, eksplicitno odobrenoj jednokratnoj MySQL kopiji, nikad na `inventura` ili bilo kojoj njenoj backup/restore-provjera kopiji.
- **Obrazloženje:** Nijedan automatizovan proces ne smije imati mogućnost da nenamjerno izmijeni stvarne poslovne podatke; izolacija mora biti strukturna (provjera u kodu), ne samo proceduralna (pažnja programera).
- **Posljedice:** Ova zaštita se ne smije slabiti ili zaobilaziti pri dodavanju novih testova, čak ni radi "brzine" ili "praktičnosti". DB ograničenja iz Phase 01.6 prvo su dokazana na SQLite-u pa na jednokratnoj MySQL kopiji, pa tek onda primijenjena na `inventura`.
- **Status:** Usvojeno.
- **Izvor:** `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` §8.1; `docs/phases/PHASE_01_1_VERIFICATION.md`; `docs/phases/PHASE_01_6_VERIFICATION.md` §2.

---

### D-016 — Phase 01.8 (Design System & Application Layout) umetnuta u roadmap prije Phase 02; opšti vizuelni pravac usvojen, konkretni tokeni predloženi

- **Datum:** 26.12.2026.
- **Kontekst:** Phase 01 (01.1–01.7) je tehnički zatvorena bez redizajna korisničkog sučelja — aplikacija i dalje koristi naslijeđeni Jetstream/Tailwind izgled. Prije gradnje Super Admin panela (Phase 02) i daljih funkcionalnosti, vlasnik projekta je odlučio da se prvo definiše dosljedan vizuelni identitet, kako se Phase 02+ ne bi gradila na izgledu koji će uskoro biti zamijenjen.
- **Odluka:** Umetnuti novu podfazu **Phase 01.8 — Design System & Application Layout** (01.8.1–01.8.9) u `PROJECT_ROADMAP.md`, između tehnički završene Phase 01 i Phase 02, kao preduslov za Phase 02. Usvojen je **opšti vizuelni pravac**: moderan, minimalistički SaaS dizajn; svijetlo sučelje s plavim akcentima kao primarna boja akcija; neutralne pozadine; dosljedna tipografija; jasna vizuelna hijerarhija; suptilni borderi i minimalne sjene; responsive/mobile-first; pristupačnost; reusable Blade komponente. **Nije usvojeno, nego samo predloženo** (čeka pregled u Figmi i eksplicitno odobrenje vlasnika u podfazi 01.8.3): tačna primarna boja (`#2563EB`), font (Inter), set ikona (Lucide), konkretan raspored elemenata.
- **Obrazloženje:** Izbjegava se dupli rad — gradnja Phase 02 ekrana na izgledu koji bi se odmah nakon toga mijenjao. Design system (`docs/DESIGN_SYSTEM.md`, predviđen u 01.8.4) daje jedinstven rječnik (tokens, komponente) za sve naredne faze.
- **Posljedice:** Phase 01.8 **ne smije** mijenjati tenant arhitekturu, autorizaciju, korisničke uloge, finansijske formule, poslovnu logiku niti historijske podatke — isključivo vizuelni sloj. Phase 02 ne počinje prije nego što 01.8 da barem usvojen design system (ne nužno sve ekrane prilagođene). Implementacija dizajna nije započeta ovom odlukom — samo je rezervisano mjesto u redoslijedu faza.
- **Status:** Usvojeno (umetanje faze u roadmap i opšti vizuelni pravac). Predloženo (konkretni tokeni: boja/font/ikone/raspored) — čeka 01.8.3.
- **Izvor:** Zadatak korisnika "Phase 01.7 – Final Cleanup & Closure" §6, 26.12.2026.; `docs/PROJECT_ROADMAP.md` (Phase 01.8).

---

## Pregled po statusu

| Status | Odluke |
|---|---|
| Usvojeno | D-001, D-002, D-003, D-004, D-005, D-006, D-007, D-008 (dio), D-009, D-010, D-012, D-015, D-016 (dio — umetanje faze i opšti pravac) |
| Predloženo | D-013, D-016 (dio — konkretni dizajn tokeni) |
| Otvoreno | D-008 (dio — status objekta/pretplate), D-011, D-013, D-014 |
| Zamijenjeno novom odlukom | — (nijedna odluka još nije zamijenjena) |
