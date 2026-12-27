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
- **Status:** Usvojeno (umetanje faze u roadmap i opšti vizuelni pravac). Predloženo (konkretni tokeni: boja/font/ikone/raspored) — čeka 01.8.3. **Djelimično ažurirano od D-017.**
- **Izvor:** Zadatak korisnika "Phase 01.7 – Final Cleanup & Closure" §6, 26.12.2026.; `docs/PROJECT_ROADMAP.md` (Phase 01.8).

---

### D-017 — Konkretan Clean SaaS vizuelni identitet odobren; Figma ostaje referenca, komponente se razvijaju direktno u Laravelu

- **Datum:** 26.12.2026.
- **Kontekst:** D-016 je ostavio konkretne dizajn tokene (boja, font, ikone, raspored) kao "Predloženo", eksplicitno čekajući pregled Figma prijedloga u podfazi 01.8.3. Vlasnik projekta je u zadatku "Phase 01.8.4–01.8.6 Design System Foundation & Reusable Blade Components" direktno odobrio konkretan vizuelni identitet i Figma referencu (https://www.figma.com/design/AokOuSmE5uKwfDEZDid2sT?node-id=1-298), umjesto da se čeka formalna 01.8.3 Figma-review petlja prije bilo kakve implementacije tokena.
- **Odluka:**
  1. **Usvojeno** (odobreni vizuelni identitet, implementirano u `tailwind.config.js` i dokumentovano u `docs/DESIGN_SYSTEM.md`): Primary `#2563EB`/hover `#1D4ED8`, Active background `#EFF6FF`, Application background `#F8FAFC`, Surface `#FFFFFF`, Border `#E2E8F0`, Primary text `#0F172A`, Secondary text `#64748B`; font Inter (weights 400/500/600/700); tipografska skala (page-title 30px, section-title 18px, body/label 14px, caption 12px); layout vrijednosti (sidebar 248px, header 72px, content padding 32px, section gap 24px, card gap 16px, card radius 12px, button radius 8px, button height 44px, spacing skala 4-32px); Lucide kao ikonografski standard (19 ikona ugrađeno bez paketa, vidi D-018 ispod); design principi iz D-016 potvrđeni bez izmjene.
  2. **Predloženo, ne konačno odobreno** (zadatak ih sam tako eksplicitno označava): funkcionalne boje success `#15803D`/`#F0FDF4`, danger `#DC2626`/`#FEF2F2`, warning `#92400E`/`#FFFBEB`. Implementirane jer su potrebne za `alert`/`badge` komponente, ali tretirati kao privremene dok se posebno ne potvrde.
  3. **Figma ostaje isključivo vizuelna referenca** (raspored, boje, tipografija za poređenje) — **nije** izvor izvršnog UI kita niti izvor poslovnih/finansijskih podataka ili formula. Dodatne UI komponente se razvijaju direktno kao Blade komponente u `resources/views/components/ui/`, ne kao zaseban Figma dizajn-sistem koji bi trebalo prvo kompletirati.
- **Obrazloženje:** Izbjegava dupli krug rada (dizajnirati sve prvo u Figmi, pa ponovo "prevoditi" u kod) kad je vizuelni pravac već dovoljno konkretan da se direktno implementira kao kod, uz mogućnost finog podešavanja kasnije (01.8.7-9) kad se vidi na stvarnim ekranima.
- **Posljedice:** 01.8.3 ("Odabir i odobrenje dizajna") se u praksi djelimično preklapa sa ovom odlukom za boje/tipografiju/layout — ne mora se ponovo formalno izvoditi za te vrijednosti, ali ostaje relevantna za stvarni raspored elemenata (sidebar/header kompozicija) u 01.8.7. Funkcionalne boje (tačka 2) ostaju otvorene za 01.8.3 ili raniju eksplicitnu potvrdu.
- **Status:** Usvojeno (tačka 1 i 3). Tačka 2 (funkcionalne boje) formalno potvrđena kao Usvojeno u D-019 — vidi ispod, ne više samo Predloženo.
- **Izvor:** Zadatak korisnika "Phase 01.8.4–01.8.6 Design System Foundation & Reusable Blade Components", 26.12.2026.; `docs/DESIGN_SYSTEM.md`; `docs/phases/PHASE_01_8_FOUNDATION_REPORT.md`.

---

### D-018 — Lucide ikonografija bez instalacije paketa (ručno ugrađen SVG registry)

- **Datum:** 26.12.2026.
- **Kontekst:** D-017 usvaja Lucide kao ikonografski standard, ali zadatak eksplicitno zabranjuje samostalnu instalaciju novog paketa ("Ne instaliraj paket samostalno").
- **Odluka:** 19 Lucide ikona ugrađeno kao statički inline SVG u `resources/views/components/ui/icon.blade.php`, sa path podacima preuzetim doslovno (ne aproksimiranim) sa zvaničnog `lucide-static` npm paketa preko javnog CDN-a (`cdn.jsdelivr.net/npm/lucide-static`), pročitanih read-only radi reference — **ne instaliranih** kao dependency (ne postoje u `package.json`). Set se po potrebi širi istim ručnim postupkom, ili se naknadno može predložiti instalacija `blade-ui-kit/blade-icons` paketa — oboje čeka zasebno odobrenje prije promjene.
- **Obrazloženje:** Zadovoljava "koristi Lucide kao standard" bez kršenja "ne instaliraj paket samostalno" i bez nagađanja/izmišljanja path podataka (preciznost potvrdiva nazad na izvor).
- **Posljedice:** Širi set ikona u budućnosti zahtijeva ili dalje ručno održavanje (sporije, ali bez dependency-ja) ili eksplicitno odobrenu instalaciju paketa.
- **Status:** Usvojeno.
- **Izvor:** `docs/DESIGN_SYSTEM.md` §6; `docs/phases/PHASE_01_8_FOUNDATION_REPORT.md` §4.

---

### D-019 — Funkcionalne boje formalno potvrđene; Inter self-hosted i odobren kao jedinstvena tipografija cijele aplikacije

- **Datum:** 26.12.2026.
- **Kontekst:** D-017 je implementirala funkcionalne boje (success/danger/warning) i pripremila (ali ne aktivirala) Inter self-hosting kao "Predloženo", eksplicitno čekajući zasebnu potvrdu (vidi i `PHASE_01_8_FOUNDATION_REPORT.md` §9, stavke 1 i 2). Vlasnik projekta je u zadatku "Phase 01.8 Foundation Finalization" eksplicitno odobrio oboje.
- **Odluka:**
  1. **Usvojeno:** Funkcionalne boje success `#15803D`/`#F0FDF4`, danger `#DC2626`/`#FEF2F2`, warning `#92400E`/`#FFFBEB` i njihove "subtle" pozadinske varijante — status mijenjen iz "Predloženo" (D-017 tačka 2) u "Usvojeno". Nijedna hex vrijednost nije mijenjana, samo je status potvrđen.
  2. **Usvojeno:** Inter self-hosting aktiviran — `public/fonts/inter/InterVariable.woff2` (zvanični izvor, https://github.com/rsms/inter/releases/tag/v4.1, verzija 4.1, OFL-1.1 licenca sačuvana u `public/fonts/inter/LICENSE.txt`, podaci o verziji u `public/fonts/inter/VERSION.txt`); `@font-face` blok u `resources/css/app.css` aktiviran (weight raspon 400-700, `font-display: swap`, fallback na platformski UI font ako učitavanje ne uspije). Inter je odobren kao **jedinstvena tipografija cijele aplikacije** — ne samo za `resources/views/components/ui/*`.
  3. **Odgođeno (namjerno, eksplicitno traženo):** Migracija postojećih ekrana (`layouts/app`/`layouts/guest`/`welcome`, trenutno `font-sans`/Figtree) na Inter/`font-ui` **nije** dio ove odluke — izvodi se postepeno tokom Phase 01.8.7 i 01.8.8, ne odjednom. `font-ui` ostaje odvojen token od `font-sans` do tada.
- **Obrazloženje:** Oba su bila implementacijski spremna (boje aktivno korištene u `alert`/`badge`, `@font-face` blok pripremljen još u 01.8.4) i čekala su samo formalnu poslovnu potvrdu prije nego se tretiraju kao konačne, ne eksperimentalne vrijednosti.
- **Posljedice:** `tailwind.config.js` komentari ažurirani da odražavaju "Usvojeno" umjesto "Predloženo"/"nije bundled". `docs/DESIGN_SYSTEM.md` §1.2 i §2.2 ažurirani. Binarni font fajl (woff2) prvi put ulazi u repozitorij — licenca/verzija eksplicitno sačuvani uz njega (AGENTS.md §3 zahtjev za eksplicitno odobrenje pri uvođenju takvog asseta je ispunjen ovom odlukom).
- **Status:** Usvojeno (tačke 1 i 2). Odgođeno, ne otvoreno (tačka 3 — ima jasan plan, Phase 01.8.7/01.8.8).
- **Izvor:** Zadatak korisnika "Phase 01.8 Foundation Finalization", 26.12.2026.; `docs/DESIGN_SYSTEM.md` §1.2, §2.2; `public/fonts/inter/VERSION.txt`.

---

### D-020 — Dodatnih 12 Lucide ikona, istim ručnim postupkom bez instalacije paketa (D-018 ostaje na snazi)

- **Datum:** 26.12.2026.
- **Kontekst:** D-018 je usvojila ručno ugrađen SVG registry (bez paketa) za 19 ikona. Vlasnik projekta je u zadatku "Phase 01.8 Foundation Finalization" zatražio 12 dodatnih, imenom navedenih ikona (layout-dashboard, package, clipboard-list, history, users, settings, log-out, warehouse, calendar, wallet, panel-left-close, panel-left-open), bez instalacije novih dependency-ja.
- **Odluka:** 12 novih ikona dodano u `resources/views/components/ui/icon.blade.php`, istim postupkom kao D-018: path podaci preuzeti doslovno sa istog izvora (`lucide-static` v1.96.0 preko `cdn.jsdelivr.net`, read-only referenca, ne instalirano). `x-ui.icon` registry sada broji 31 ikonu ukupno. Zadržan je postojeći inline SVG pristup — nije uveden `blade-ui-kit/blade-icons` ni bilo koji drugi paket, kako je zadatak eksplicitno tražio ("Zadržavamo postojeći inline SVG pristup").
- **Obrazloženje:** Dosljednost sa već usvojenim pristupom (D-018); ove ikone pripremaju buduću sidebar/header navigaciju (01.8.7) i druge ekrane bez da se unaprijed instalira paket prije nego je stvarno iscrpljen ručni pristup.
- **Posljedice:** Širi set ikona od ovih 31 i dalje zahtijeva ili dalje ručno održavanje istim postupkom ili eksplicitno odobrenu instalaciju paketa (opcije nepromijenjene iz D-018/`DESIGN_SYSTEM.md` §6).
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8 Foundation Finalization", 26.12.2026.; `docs/DESIGN_SYSTEM.md` §6.

---

### D-021 — Guarded `/_dev/ui-preview` ruta dodana (local-only, Super Admin, interaktivni pregled)

- **Datum:** 26.12.2026.
- **Kontekst:** `PHASE_01_8_FOUNDATION_REPORT.md` §5/§9 je predložila (ali nije dodala) guardovanu rutu za pregled design system komponenti kroz pravi HTTP zahtjev, umjesto `tinker`-generisanog statičkog HTML-a. Vlasnik projekta je u zadatku "Phase 01.8 Foundation Finalization" eksplicitno odobrio dodavanje te rute, uz dodatne zahtjeve: interaktivni modal/confirmation dialog/loading stanja, bez poslovnih upisa u bazu, i automatizovani testovi koji potvrđuju zaštitu i nedostupnost izvan local okruženja.
- **Odluka:** Ruta `/_dev/ui-preview` dodana u `routes/web.php`, registrovana isključivo unutar `if (app()->environment('local'))` bloka, sa middleware `['auth', 'can:access-platform']` — identičan obrazac kao postojeća `/admin` ruta (`routes/access.php`), bez ikakvog novog autorizacijskog mehanizma. Stranicu poslužuje nov Livewire komponenta `App\Livewire\Dev\UiPreview` (namjerno van `App\Livewire\Inventory\*`/`App\Livewire\Products\*` namespace-a, pa je `RequireTenant::protectLivewire()` ne tenant-veže — Super Admin nema tim). Komponenta ponovo provjerava isti Gate (`access-platform`) i `app()->environment('local')` u `mount()` i u svakoj akciji, jer Livewire akcije idu na zaseban endpoint koji ne nasleđuje middleware stranice (isto obrazloženje kao AGENTS.md §5 za poslovne komponente, primijenjeno ovdje iz opreza premda ovo nije poslovna ruta). Status računa/sesije/obavezna promjena lozinke se poštuju kroz postojeći globalni `RejectInactiveAccount` middleware na `web` grupi (`bootstrap/app.php`) — nije dodan poseban mehanizam. Modal i confirmation dialog su stvarno interaktivni (pravi Livewire `wire:model`), kao i demo "loading" dugme; nijedna akcija ne čita niti upisuje bilo šta u bazu.
- **Obrazloženje:** Zadovoljava svih pet eksplicitnih zahtjeva zadatka (local-only, auth, postojeća Super Admin autorizacija, postojeće provjere statusa/sesije/lozinke, demonstracijski podaci) bez izmišljanja novog autorizacijskog puta.
- **Posljedice:** `tests/Feature/Dev/UiPreviewTest.php` (5 testova) dokazuju: ruta vraća 404 izvan local okruženja (sam testni paket se izvršava u `testing`, nikad `local` — D-015); Super Admin može montirati/koristiti komponentu kad se environment provjera unutar komponente privremeno postavi na `local` radi testiranja te grane; Owner, Employee i gost ne mogu (403) čak ni tada. `tests/Feature/DesignSystemFoundationTest.php` je izgubila svoj stari test punog statičkog renderovanja stranice (taj test je sada nemoguć bez Livewire konteksta jer stranica koristi stvaran `@entangle`) — zamijenjen je jačim dokazom u novom test fajlu (Livewire::test() sa stvarnom autorizacijom), ne jednostavno obrisan.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8 Foundation Finalization", 26.12.2026.; `routes/web.php`; `app/Livewire/Dev/UiPreview.php`; `tests/Feature/Dev/UiPreviewTest.php`.

---

### D-022 — `MissingLayoutException` ispravljena lokalno u `UiPreview` preko `#[Layout(...)]`, bez globalne Livewire konfiguracije

- **Datum:** 26.12.2026.
- **Kontekst:** Nakon D-021 (guardovana `/_dev/ui-preview` ruta), vlasnik projekta je ručnim pristupom u browseru dobio HTTP 500: `Livewire\Features\SupportPageComponents\MissingLayoutException: ... [components.layouts.app]`. Automatizovani testovi iz D-021 (koji su koristili isključivo `Livewire::test()`) ovo nisu otkrili.
- **Uzrok:** Livewire 3 tretira komponentu korištenu direktno kao Route cilj kao "full-page component" i uvijek pokušava omotati njen render u zaseban layout — podrazumijevano `config('livewire.layout')` = `"components.layouts.app"`. Ovaj projekat nikad nije imao taj fajl/konvenciju (koristi `resources/views/layouts/*.blade.php`, Jetstream-ov klasičan `@extends`/`@section` stil, ne anonimne Blade komponente kao layout). `Livewire::test()` ne prolazi kroz ovaj "full-page component" dispatch mehanizam uopšte, pa ga nijedan prethodni test nije mogao uhvatiti — samo pravi HTTP zahtjev na stvarno registrovanu rutu to radi.
- **Odluka:** Ispravka ostaje **lokalna u `App\Livewire\Dev\UiPreview`**, bez objavljivanja ili izmjene `config/livewire.php` (koji i dalje ne postoji u projektu, potvrđeno): dodan `#[Layout('dev.preview-shell')]` atribut na komponentu, i nov fajl `resources/views/dev/preview-shell.blade.php` (HTML omot — doctype/head/`@vite`/`@livewireStyles`/body/`{{ $slot }}`/`@livewireScripts`) koji taj atribut referencira. `resources/views/dev/ui-preview.blade.php` je skraćen na samo unutrašnji sadržaj (bez vlastitog `<html>`/`<head>`/`<body>` omota), jer taj sadržaj sada Livewire ubacuje u `{{ $slot }}` layouta.
- **Obrazloženje:** Rješava problem tačno tamo gdje je nastao (jedina komponenta koja se koristi kao full-page Route cilj u ovoj aplikaciji), bez ikakvog rizika da buduća, nepovezana Livewire komponenta naslijedi izmijenjeno globalno ponašanje. Zadatak je eksplicitno tražio da se globalna konfiguracija ne mijenja ako je problem rješiv lokalno — ovo jeste bio slučaj.
- **Posljedice:** Dodan 1 nov regresijski test (`tests/Feature/Dev/UiPreviewTest.php`) koji izvršava stvaran HTTP GET kroz **neizmijenjenu** `routes/web.php` definiciju (privremeno postavljajući `app()['env'] = 'local'` pa ponovo pokrećući `Route::middleware('web')->group(base_path('routes/web.php'))` — isti mehanizam koji Laravel sam koristi za učitavanje rute, `require` a ne `require_once`, pa je bezbjedno ponoviti u jednom testu) i potvrđuje HTTP 200 + kompletan render uključujući layout (`wire:snapshot`, `<title>`, sadržaj komponente, zatvarajući `</html>`, svi redom). Test DB izolacija (SQLite `:memory:`) nije dirnuta.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8 Foundation Finalization — ispravka MissingLayoutException", 26.12.2026.; `app/Livewire/Dev/UiPreview.php`; `resources/views/dev/preview-shell.blade.php`; `tests/Feature/Dev/UiPreviewTest.php`; `docs/phases/PHASE_01_8_FOUNDATION_REPORT.md` §12.

---

### D-023 — Jedan zajednički application shell (sidebar+header) za sve tri uloge, zadržan naziv fajla `layouts/admin.blade.php`

- **Datum:** 26.12.2026.
- **Kontekst:** Phase 01.8.7 je tražila "Preferiraj zajedničke layout primitive umjesto dupliciranja kompletnih layouta za svaku ulogu" i "Zadrži kompatibilnost s postojećim Blade i Livewire stranicama". Projekat je prije ove faze imao tri odvojena layout mehanizma: `layouts/admin.blade.php` (Livewire `->layout('layouts.admin')`, korišten od 5 Owner/Employee stranica), `layouts/app.blade.php` (Blade `<x-app-layout>` tag-komponenta, korištena od `/user/profile`), i `layouts/guest.blade.php`/`<x-guest-layout>` (korišten od `/admin` Super Admin stub-a i auth ekrana).
- **Odluka:** Sadržaj `resources/views/layouts/admin.blade.php` je u potpunosti zamijenjen novim "Clean SaaS" application shell-om (sidebar + header, role-aware navigacija), a `app/View/Components/AppLayout.php` (`<x-app-layout>`) je repointovan da renderuje **isti** `layouts.admin` view umjesto `layouts.app`. `platform/home.blade.php` (`/admin`) je promijenjen sa `<x-guest-layout>` na `<x-app-layout>`, čime i Super Admin dobija isti shell (sa zasebnom, tenant-slobodnom navigacijom — vidi D-024). Rezultat: **jedan** fajl sadrži kompletnu sidebar/header implementaciju, korišten kroz oba postojeća mehanizma (Livewire `->layout()` i Blade `<x-app-layout>`), bez potrebe da se dira ijedan od 5 postojećih Livewire komponenti (`->layout('layouts.admin')` poziv ostaje identičan, netaknut). Naziv fajla namjerno **nije preimenovan** u nešto poput `shell.blade.php` — to bi zahtijevalo izmjenu svih 5 Livewire fajlova radi čisto kozmetičkog imena, bez stvarne funkcionalne koristi, suprotno principu minimalnog dirana postojećeg koda.
- **Obrazloženje:** Izbjegava se duplikacija cijele sidebar/header implementacije u dva ili tri fajla (što bi otežalo buduće izmjene — "Preferiraj zajedničke layout primitive"), uz apsolutni minimum izmjena u postojećim stranicama (5 Livewire fajlova: 0 izmjena; 2 Blade view fajla: 1-linijska izmjena taga).
- **Posljedice:** `resources/views/layouts/app.blade.php` i `resources/views/layouts/guest.blade.php` ostaju u repozitoriju ali `layouts/app.blade.php` postaje neiskorišten (orphaned) — nije obrisan jer brisanje nije zatraženo niti nužno; `layouts/guest.blade.php` i dalje aktivno koriste auth ekrani (login, 2FA, access-unavailable, change-password) koji namjerno NISU uključeni u ovu fazu (vidi D-025). Ime "admin" za fajl koji sada služi i Super Adminu i Owneru i Employee-u je prihvaćen kao manji, dokumentovan nedostatak čitljivosti koda, ne funkcionalni problem.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.7 — Application Layout, Sidebar & Header", 26.12.2026.; `resources/views/layouts/admin.blade.php`; `app/View/Components/AppLayout.php`; `docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md`.

---

### D-024 — Nedostupne buduće navigacijske stavke (Zaposlenici, Postavke) prikazane kao onemogućene, ne kao linkovi ka nepostojećim rutama

- **Datum:** 26.12.2026.
- **Kontekst:** Zadatak je eksplicitno naveo "Zaposlenici" i "Postavke" u predviđenoj navigaciji za vlasnika, ali nijedna od te dvije rute trenutno ne postoji (Zaposlenici = Phase 03, nije započeto; Postavke nema dodijeljenu fazu niti rutu). Zadatak je eksplicitno zabranio kreiranje nepostojećih poslovnih ruta i nefunkcionalnih linkova (`href="#"` i sl.), uz dozvolu da se takve stavke "izostave ili jasno označe kao nedostupne".
- **Odluka:** Obje stavke se prikazuju u Owner sidebaru kao vizuelno "onemogućene" (`<span>` umjesto `<a>`, bez `href` atributa, smanjen opacitet, `aria-disabled="true"`), sa bedžom "Uskoro" (`ui.data.badge` variant="neutral"). Employee sidebar ih uopšte ne prikazuje (nisu dio njegove predviđene navigacije niti u zadatku niti u specifikaciji).
- **Obrazloženje:** Zadovoljava oba uslova istovremeno: daje vlasniku projekta priliku da vidi punu namjeravanu strukturu navigacije (korisno za vizuelno odobrenje rasporeda), bez stvaranja ijednog klika koji vodi ka 404/greški ili izmišljenoj ruti.
- **Posljedice:** Kad Phase 03 (Zaposlenici) i buduća Postavke faza stvarno implementiraju te rute, ova dva `<span>` elementa u `resources/views/layouts/partials/sidebar.blade.php` (`$__navItems` niz u `layouts/admin.blade.php`) trebaju biti zamijenjena stvarnim `href`-ovima i uklonjen `disabled`/"Uskoro" status — nije automatizovano, zahtijeva eksplicitnu izmjenu u toj budućoj fazi.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.7", §2 "VAŽNO", 26.12.2026.; `resources/views/layouts/admin.blade.php`.

---

### D-025 — Opseg integracije: guest/auth ekrani namjerno izostavljeni iz application shell-a u 01.8.7

- **Datum:** 26.12.2026.
- **Kontekst:** Zadatak traži "Poveži novi layout s postojećim autentifikovanim stranicama **gdje je to sigurno**", ne sa svim ekranima bez izuzetka.
- **Odluka:** Novi application shell (sidebar+header) je ožičen na: 5 postojećih Owner/Employee Livewire stranica (nepromijenjeno, isti `layouts.admin`), `/user/profile` (`<x-app-layout>`, repointovan), `/admin` (promijenjen sa `<x-guest-layout>` na `<x-app-layout>`). **Namjerno izostavljeno**: `/login`, 2FA ekrani, `/change-password` (`auth.change-temporary-password`), `/access-unavailable` — svi i dalje koriste `layouts/guest.blade.php` (`<x-guest-layout>`), nepromijenjeno.
- **Obrazloženje:** Ovi ekrani predstavljaju stanja prije ili van normalnog autorizovanog konteksta (korisnik još nije prijavljen, ili je prisiljen na jednu jedinu akciju prije nego što mu bilo kakva navigacija ima smisla — npr. `must_change_password` korisnik ne treba vidjeti sidebar sa linkovima na stranice kojima još ne smije pristupiti dok ne promijeni lozinku). Prikazivanje pune navigacije na tim ekranima bilo bi zbunjujuće i potencijalno zavodljivo (linkovi koji bi svejedno bili blokirani serverskom autorizacijom čim bi se kliknuli, vidi AGENTS.md §5), bez stvarne koristi.
- **Posljedice:** `resources/views/layouts/guest.blade.php` ostaje u svojoj dosadašnjoj (Figtree/`font-sans`) formi; Inter/`font-ui` migracija tih ekrana ostaje otvorena za Phase 01.8.8, u skladu sa D-019 tačkom 3. Kriterij prihvatanja za Phase 01.8 kao cjelinu i dalje zahtijeva odluku o toj migraciji prije zatvaranja faze (vidi `PROJECT_ROADMAP.md`).
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.7", §5 "INTEGRACIJA", 26.12.2026.

---

### D-026 — Phase 01.8.8 podijeljena na pet podfaza po ekranu

- **Datum:** 26.12.2026.
- **Kontekst:** `PROJECT_ROADMAP.md` je do sada navodila Phase 01.8.8 ("Prilagođavanje postojećih ekrana") kao jednu nepodijeljenu podfazu. Vlasnik projekta je u zadatku "Phase 01.8.8.1 Dashboard Redesign & Application Shell Refinement" eksplicitno tražio podjelu po ekranu.
- **Odluka:** Phase 01.8.8 se dijeli na: **01.8.8.1** Dashboard (ova podfaza), **01.8.8.2** Artikli, **01.8.8.3** Nova inventura, **01.8.8.4** Historija i detalji inventure, **01.8.8.5** Profil i autentifikacija (guest/auth ekrani ostavljeni po strani u D-025, njihova migracija na Inter/novi identitet pripada ovdje).
- **Obrazloženje:** Svaki ekran ima različit obim posla i različita otvorena poslovna pitanja (npr. Dashboard je morao riješiti pitanje nepouzdanih finansijskih pokazatelja prije redizajna; Artikli/Nova inventura to ne zahtijevaju) — odvojene podfaze omogućavaju zasebno odobrenje za svaki ekran, umjesto jednog velikog, teško pregledanog poteza.
- **Posljedice:** `PROJECT_ROADMAP.md` ažuriran da navodi svih pet podfaza eksplicitno. Samo je 01.8.8.1 implementirana u ovoj sesiji — 01.8.8.2 do 01.8.8.5 ostaju planirane, nije ih dozvoljeno započeti bez zasebnog odobrenja (zadatak eksplicitno: "Ne započinji Phase 01.8.8.2").
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.1 Dashboard Redesign & Application Shell Refinement" §9, 26.12.2026.

---

### D-027 — Dashboard redizajniran; nepouzdani finansijski pokazatelji uklonjeni, ne prenešeni

- **Datum:** 26.12.2026.
- **Kontekst:** Stari dashboard (`app/Livewire/Inventory/Dashboard.php` prije ove faze) je prikazivao pet kartica: "Ukupno artikala", "Vrijednost lagera", "Prodano danas", "Manjak", "Vrijednost artikala". Poređenjem sa `PROJECT_SPECIFICATION.md` §9 ("Razlika između dvije inventure ne predstavlja automatski ostvareni promet ili manjak") i `docs/analiza.md` nalazima F-01 (rast zaliha pogrešno tretiran kao manjak), F-02 (svako smanjenje tretirano kao prodaja), F-10 (prva inventura daje pogrešnu/nultu vrijednost lagera na dashboardu zbog pogrešnog uslova), utvrđeno je: "Prodano danas" i "Manjak" su direktno ta zabranjena razlika-između-dvije-inventure kalkulacija; "Vrijednost artikala" sabira `sell_price` bez količina (besmislena metrika, F-10 §12.5 je to već preporučila zamijeniti); "Vrijednost lagera" (preimenovano "Vrijednost zaliha") je legitimna, odobrena metrika (`PROJECT_SPECIFICATION.md` §4.4 "Pregled vrijednosti zaliha": Vlasnik Da) ali je imala F-10 bug (pogrešno vraćala 0 KM na prvoj ikad napravljenoj inventuri objekta, jer je bila uslovljena postojanjem *prethodne* inventure radi poređenja, iako sama vrijednost ne zavisi od poređenja).
- **Odluka:** "Prodano danas", "Manjak" i "Vrijednost artikala" (sa svim svojim izračunima — `calculateDashboardStats()`, `getTodayValue()`, `getYesterdayValue()`, `$todaySales`, `$todayShortage`, `$totalValue`) su **u potpunosti uklonjeni**, ne samo sakriveni iz prikaza — nijedno od toga više ne postoji u `Dashboard.php` niti u Livewire snapshotu. "Vrijednost zaliha" je zadržana i njen F-10 bug ispravljen (računa se direktno iz posljednje inventure, bez provjere postoji li prethodna), uz dodatak dvije nove, pouzdane, "istinite brojanje" kartice iz Figma reference: "Ukupno artikala" (nepromijenjeno, već postojeća, pouzdana) i "Ukupno inventura" (nova, prost `count()`, nema finansijskog rizika).
- **Obrazloženje:** Zadatak eksplicitno zabranjuje nove finansijske formule i zahtijeva da se nepouzdani pokazatelji ne prenose u novi dashboard, uz dokumentovanje nalaza i odgađanje njihovih obračuna do Phase 05/06 — ne njihovo "tiho" zadržavanje niti izmišljanje nove zamjenske formule.
- **Posljedice:** Ispravka F-10 bug-a je kvalifikovana kao "minimalna izmjena read-only dashboard upita" (eksplicitno dozvoljena zadatkom), ne kao nova finansijska formula — vrijednost (količina × trenutna nabavna cijena) je identična formuli koja je i prije postojala, samo više nije pogrešno uslovljena. Employee i dalje nikad ne vidi `stockValue` (ostaje `null`, ne samo sakriven u Blade-u) niti bilo šta izvedeno iz `purchase_price`, potvrđeno testovima (vidi `docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md` §8). D-014 (Otvoreno — metodologija obračuna potrošnje/pazara) ostaje nepromijenjena i otvorena za Phase 05/06 — ova odluka ništa ne rješava niti ne nagovještava rješenje te metodologije, samo uklanja njeno trenutno pogrešno predstavljanje na dashboardu.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.1" §4, 26.12.2026.; `docs/PROJECT_SPECIFICATION.md` §9, §4.4; `docs/analiza.md` F-01, F-02, F-10; `docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md` §4.

---

### D-028 — Stara tabela "posljednjeg stanja artikala" uklonjena sa dashboarda — funkcija već pokrivena sa `inventory.show`

- **Datum:** 26.12.2026.
- **Kontekst:** Zadatak je eksplicitno tražio analizu prije uklanjanja: "Ako postojeća tabela posljednjeg stanja artikala ima važnu operativnu funkciju, nemoj je ukloniti bez analize." Stari dashboard je prikazivao, po artiklu, "Prethodno stanje"/"Trenutno stanje"/"Razlika" (i za vlasnika "Cijena"/"Vrijednost", koristeći istu zabranjenu razlika-metodologiju iz D-027) — poređenje dvije proizvoljno uzete "najnovije" inventure (`latest()->take(2)`, bez provjere da li su stvarno uzastopne poslovne cjeline).
- **Odluka:** Tabela je uklonjena sa dashboarda. Analiza: `app/Livewire/Inventory/Show.php` + `resources/views/livewire/inventory/show.blade.php` (ruta `inventory.show`, nepromijenjena ovom fazom) **već** prikazuje identičnu "prethodno/trenutno/razlika" tabelu, ali po **jednoj konkretnoj, imenovanoj inventuri** i iz **trajno sačuvanih** `InventoryItem.previous_quantity/quantity/difference` kolona (upisanih u trenutku spremanja te inventure), ne iz dvije proizvoljno uzete "najnovije" inventure uživo preračunate na svakom učitavanju dashboarda. Nova "Posljednje inventure" lista na dashboardu (vidi §5 izvještaja) već vodi direktno na `inventory.show` za svaku stavku ("Detalji" dugme) — ista operativna potreba ("brzo vidjeti šta se promijenilo") je i dalje dostupna, na pouzdanijem putu, jedan klik dalje.
- **Obrazloženje:** Dashboard-ova verzija je bila i operativno manje pouzdana (proizvoljan izbor "koje dvije inventure", bez provjere da li pripadaju istom poslovnom periodu — `docs/analiza.md` §12.4) i sigurnosno/poslovno rizičnija (ista razlika-metodologija kao D-027). Uklanjanje duplikata u korist već postojeće, bolje implementacije nije gubitak funkcionalnosti.
- **Posljedice:** Nijedna ruta, Policy niti Livewire komponenta za `inventory.show` nije mijenjana. Ako se u budućnosti (Phase 05/06) pokaže potreba za posebnim "brzi pregled zadnje promjene" widgetom na samom dashboardu, to je nova, svjesna odluka — ne vraćanje ove uklonjene tabele.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.1" §5, 26.12.2026.; `docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md` §5.

---

### D-029 — Application shell refinement: header duplikacija, dropdown indikator, mobile drawer pristupačnost

- **Datum:** 26.12.2026.
- **Kontekst:** `docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md` §9 je eksplicitno evidentirala dva nedostatka kao poznata/prihvaćena u toj fazi: (1) header je prikazivao naslov stranice dvaput (breadcrumb + odvojen `<h1>`) na stranicama koje nemaju vlastiti sadržajni naslov, i (2) zatvoreni mobile drawer je ostajao u tab-redoslijedu iako vizuelno van ekrana. Ovaj zadatak je eksplicitno tražio da se oboje sada riješi, plus dodavanje jasnog dropdown indikatora.
- **Odluka:**
  1. Uklonjen `<h1>{{ $__meta['title'] }}</h1>` iz `resources/views/layouts/partials/header.blade.php` — header sada prikazuje samo breadcrumb. Svaka stranica sa vlastitim istaknutim naslovom (npr. novi Dashboard-ov `<x-ui.layout.page-header title="Pregled poslovanja">`) ga i dalje ima, samo u sadržaju, ne duplirano u headeru.
  2. Dodan `chevron-down` ikona odmah pored korisničkog imena u account dropdown trigeru.
  3. `resources/views/layouts/partials/sidebar.blade.php`: `<aside>` dobija `:inert="!isDesktop && !sidebarOpen"` — zatvoreni mobile drawer je sada stvarno izvan tab-redoslijeda (ne samo vizuelno sakriven), dok desktop sidebar (gdje je `isDesktop` tačno) ostaje uvijek dostupan bez obzira na `sidebarOpen`.
  4. `resources/views/layouts/admin.blade.php`: `<body x-data>` dobija `isDesktop` (iz `window.matchMedia('(min-width: 1024px)').matches`) i `init()` koji registruje `change` listener na taj media query — prelazak preko 1024px granice postavlja `isDesktop` i, ako postaje desktop, forsira `sidebarOpen = false`, što automatski resetuje overlay/focus-trap/scroll-lock (sve već vezano za `sidebarOpen`).
- **Obrazloženje:** Sve četiri ispravke koriste **isključivo postojeći Alpine.js** (uključujući Alpine-ov "focus" plugin koji `<x-modal>` već koristi) — nijedna nova JS biblioteka. Povratak fokusa na trigger dugme nakon zatvaranja drawera se već dešava automatski kroz postojeći `x-trap` mehanizam (ista logika kao `<x-modal>`) — nije trebalo dodatnog koda.
- **Posljedice:** `tests/Feature/Layout/ApplicationShellRefinementTest.php` (4 nova testa) potvrđuje markup prisustvo svih izmjena kroz pravi HTTP GET. Stvarno JS ponašanje pri promjeni veličine prozora (resize/rotacija) nije moguće automatizovano testirati u ovom okruženju — zahtijeva ručnu provjeru u browseru (vidi izvještaj §10).
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.1" §1, 26.12.2026.; `docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md` §9 (nalazi koje ova odluka rješava); `docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md` §3.

---

### D-030 — `x-ui.button` proširen opcionim `href` propom (link-stilizovano dugme)

- **Datum:** 26.12.2026.
- **Kontekst:** Nova "Pregled poslovanja" page-header akcija ("+ Nova inventura") i "Detalji" dugme u listi posljednjih inventura moraju navigirati na postojeću rutu (`inventories.create`/`inventory.show`), ali `x-ui.button` (iz 01.8.4-6) je uvijek renderovao `<button>` element, koji nema `href` ponašanje — ugnježđivanje `<a>` oko `<button>` bi bilo nevažeći/loš pristupačnosni HTML (ugnježdeni interaktivni elementi).
- **Odluka:** Dodan opcioni `href` prop u `resources/views/components/ui/button.blade.php` — kad je prisutan, komponenta renderuje `<a href="...">` sa identičnim klasama/varijantama umjesto `<button>`. Nijedan postojeći poziv `<x-ui.button>` (provjereno `grep` pretragom prije izmjene) ne prosljeđuje `href`, pa se ponašanje za sve postojeće pozive ne mijenja.
- **Obrazloženje:** Proširenje postojeće komponente (ne nova komponenta, ne duplikat) tačno prati princip iz `DESIGN_SYSTEM.md` §5.3 ("ponovo koristi ili proširi postojeće komponente gdje je to moguće").
- **Posljedice:** `DESIGN_SYSTEM.md` ažuriran (§5.1 opis komponente). `loading` prop nema efekta na `href` varijantu (ignorisan) — dokumentovano u komentaru komponente.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.1" §3/§5, 26.12.2026.; `resources/views/components/ui/button.blade.php`.

---

### D-031 — Products (`/products`) redizajniran bez izmjene `Index.php`; "Dodaj artikal" u headeru vodi na postojeću formu, ne na nov modal/toggle

- **Datum:** 26.12.2026.
- **Kontekst:** Phase 01.8.8.2 je tražila redizajn `/products` na isti standard kao Dashboard (01.8.8.1), uz eksplicitnu zabranu izmjene modela artikla, poslovne logike, `wire:model` bindinga, validacije i autorizacije. Postojeća forma za dodavanje artikla (`app/Livewire/Products/Index.php`) nikad nije koristila modal — uvijek je bila inline, trajno vidljiva Owneru (`@if($canManageProducts)`), bez tastera za otvaranje/zatvaranje.
- **Odluka:**
  1. `app/Livewire/Products/Index.php` **nije mijenjan ni u jednom retku** — identična svojstva, `save()`, `render()`, validacija, kolone upita. Redizajniran je isključivo `resources/views/livewire/products/index.blade.php`.
  2. Page-header akcija "+ Dodaj artikal" (vidljiva samo Owneru) je obična `<x-ui.button href="#dodaj-artikal">` — HTML anchor skok do postojeće, uvijek-vidljive forme ispod, ne toggle niti modal. Nije uvedeno novo klijentsko stanje (Alpine show/hide) niti ikakva nova Livewire akcija — forma se ponaša identično kao prije (uvijek renderovana za Ownera), samo je sada i direktno dostupna jednim klikom iz headera.
  3. `unit_type` vrijednosti (`piece`/`liter`) se u tabeli prikazuju kao `ui.data.badge` sa bosanskim nazivima ("Komad"/"Litar") — čisto prikazna transliteracija postojeće vrijednosti (forma za unos već koristi iste bosanske nazive u `<option>` elementima), ne nov atribut.
  4. Nije dodan nikakav status bedž (npr. "Aktivan") — `Product` model nema takvo polje (arhiviranje je Phase 04, nije započeto).
- **Obrazloženje:** Zadovoljava "zadrži postojeće: wire:model bindings, validation rules, conditional fields, unit type behavior, save actions, authorization, error handling" doslovno — nulta izmjena PHP poslovne logike, samo vizuelni sloj. Anchor-link pristup izbjegava uvođenje nove interakcije (toggle/modal) koja nije postojala niti je eksplicitno tražena, a opet zadovoljava "postojeća akcija dodavanja artikla u page header".
- **Posljedice:** Svih 5 postojećih testova u `tests/Feature/Tenancy/ProductAccessTest.php` prolazi bez izmjene (dokaz da ponašanje nije promijenjeno). Otvorena pitanja o modelu artikla (kategorija kao slobodan tekst, nema statusa/arhiviranja, tanka validacija, litraža/doziranje) dokumentovana za Phase 04/05 — vidi `docs/phases/PHASE_01_8_8_2_PRODUCTS_REPORT.md` §7, ne rješavana ovom fazom.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.2 — Products Page Redesign", 26.12.2026.; `resources/views/livewire/products/index.blade.php`; `docs/phases/PHASE_01_8_8_2_PRODUCTS_REPORT.md`.

---

### D-032 — Inventory Create (`/inventories/create`) redizajniran bez izmjene `Create.php`/`SaveInventory`; prethodno nevidljiva validacija sada prikazana, bez izmjene pravila

- **Datum:** 26.12.2026.
- **Kontekst:** Phase 01.8.8.3 je tražila redizajn ekrana za kreiranje inventure — "primarni operativni ekran aplikacije" — uz eksplicitnu zabranu izmjene `app/Livewire/Inventory/Create.php`, `app/Actions/Inventory/SaveInventory.php`, semantike količina/litraže i workflow-a spremanja. Analiza prije izmjene je otkrila dva pre-postojeća nalaza: (1) `SaveInventory::validatedQuantity()`/`validatedVolume()` bacaju `ValidationException` sa ključevima `quantities.{id}`/`volumes.{id}`, ali stari `create.blade.php` **nikad nije prikazivao** nijednu `@error` poruku za njih — korisnik koji unese npr. decimalnu vrijednost za komadni artikal nije dobijao nikakvu vidljivu povratnu informaciju o grešci; (2) `save()` postavlja `session()->flash('message', ...)` pa odmah radi `redirect()->route('inventory.dashboard')` — ni stari ni novi (01.8.8.1) `dashboard.blade.php` ne prikazuju `session('message')`, pa je ta poruka bila mrtav kod i prije i poslije ove faze.
- **Odluka:**
  1. `app/Livewire/Inventory/Create.php` i `app/Actions/Inventory/SaveInventory.php` **nisu mijenjani ni u jednom retku**. Redizajniran je isključivo `resources/views/livewire/inventory/create.blade.php`.
  2. **Nalaz (1) riješen vizuelno, ne logički:** dodan `<x-ui.forms.error :for="'quantities.'.$product->id" />` (odnosno `volumes.*`) ispod svakog stepper polja. Ovo ne mijenja nijedno validacijsko pravilo — isključivo renderuje poruku koja je oduvijek postojala u `$errors` bagu, a nikad nije bila prikazana. Potvrđeno testom (vidi izvještaj §8).
  3. **Nalaz (2) dokumentovan, ne rješavan:** `@if (session()->has('message'))` blok je zadržan (za slučaj da neka buduća ruta ikad postavi tu sesijsku poruku), ali je eksplicitno komentarisano da je u trenutnoj `redirect()`-baziranoj `save()` putanji neosvariv — ispravka bi zahtijevala izmjenu Dashboard-a (van opsega ove faze, koja je zaključena i vizuelno odobrena u 01.8.8.1) ili izmjenu `save()`-ovog workflow-a (eksplicitno zabranjeno zadatkom: "Ne mijenjaj postojeće ponašanje... način spremanja bez prethodnog odobrenja").
  4. Jedna nova Lucide ikona (`minus`), dodana istim ručnim postupkom kao D-018/D-020/D-030 (isti izvor, `lucide-static` v1.96.0), za simetričan +/- stepper par (postojao je samo `plus`).
  5. Nije dodan "prethodno stanje" niti bilo kakav status/smjena/vrijeme zaključavanja/draft indikator — `Create.php` ne učitava prethodno stanje uopšte (za razliku od `SaveInventory`, koje ga interno koristi samo za računanje `difference`, ali ga nikad ne vraća Livewire komponenti) — prikazivanje bilo čega od toga bi bilo izmišljanje podatka koji trenutno ne postoji na ovom ekranu.
  6. Dodan empty state (`ui.feedback.empty-state`) kad venue nema nijedan artikal — zamjenjuje prikaz prazne/beskorisne forme bez ijednog reda za unos.
- **Obrazloženje:** Zadatak eksplicitno traži "Jasna validacija" kao jedan od top-prioriteta dizajna (§1) i "Koristi... Postojeći validation feedback" (§6) — ali postojeći feedback je bio nevidljiv, ne nepostojeći; otkrivanje/prikazivanje već-postojeće poruke je čisto vizuelna ispravka, ne nova poslovna funkcionalnost ili pravilo.
- **Posljedice:** Svih 5 postojećih testova u `InventoryAccessTest.php`/`LivewireIsolationTest.php` koja koriste `Create::class` prolaze bez izmjene. `docs/phases/PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md` §7/§8 dokumentuje oba nalaza (dead flash message, sada-vidljiva validacija) i preostala otvorena pitanja za Phase 05.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.3 — Inventory Creation Page Redesign", 26.12.2026.; `resources/views/livewire/inventory/create.blade.php`; `docs/phases/PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md`.

---

### D-033 — Uklonjena "Vrijednost inventure" (danas-cijena-kao-historijska-vrijednost) sa Inventory Details ekrana za sve uloge

- **Datum:** 26.12.2026.
- **Kontekst:** Analiza `resources/views/livewire/inventory/show.blade.php` (prije izmjene) je otkrila da je "Vrijednost inventure" (i per-red "Vrijednost" kolona), vidljiva samo Owneru, računata kao `Σ(evidentirana_količina × $product->purchase_price)` — gdje je `purchase_price` **TRENUTNA (današnja)** nabavna cijena artikla, učitana uživo preko Eloquent relacije u trenutku pregleda, ne historijska cijena sačuvana u trenutku kad je ta konkretna inventura evidentirana (takva kolona/snapshot ne postoji u `inventory_items` tabeli). `PROJECT_SPECIFICATION.md` §9 eksplicitno zabranjuje upravo ovo: "Promjena cijene artikla ne smije retroaktivno mijenjati historijske finansijske rezultate." Trenutna implementacija čini tačno suprotno — otvaranje iste stare inventure prije i poslije promjene nabavne cijene artikla dalo bi **različit** "Vrijednost inventure" iznos za isti, nepromijenjeni historijski zapis.
- **Odluka:** Figura je **u potpunosti uklonjena** sa redizajniranog Details ekrana, za **obje uloge** (ne samo prebačena na uslov vidljivosti) — zamijenjena jednom neutralnom informativnom porukom (`ui.feedback.alert variant="info"`) koja objašnjava zašto, umjesto da se nepouzdan broj tiho izostavi bez objašnjenja. `app/Livewire/Inventory/Show.php` **nije mijenjan** osim jedne nepovezane, minimalne eager-load linije (vidi D-032-stil obrazloženje u izvještaju §2) — izračun vrijednosti je uvijek živio isključivo u Blade `@php` bloku, pa je uklanjanje bilo čisto vizuelna izmjena.
- **Obrazloženje:** Isti princip kao D-027 (Dashboard) — nepouzdan finansijski pokazatelj se uklanja, ne prenosi dalje uz kozmetičko upozorenje. Razlika od D-027 je da ovdje uzrok nije pogrešna metodologija poređenja dvije inventure, nego nedostatak historijskog price snapshot-a — ali posljedica (netačan, promjenjiv "historijski" broj) je podjednako neprihvatljiva.
- **Posljedice:** `tests/Feature/Tenancy/InventoryAccessTest.php` test "hides purchase price and stock value from employee..." je ažuriran (ne oslabljen) da provjeri da Owner **više ne vidi** izračunatu vrijednost (ranije je test eksplicitno očekivao da je vidi — to očekivanje je sada namjerno obrnuto, uz objašnjenje u komentaru testa). Preporuka za Phase 05: dodati historijski snapshot nabavne cijene po stavci (npr. `inventory_items.purchase_price_at_time`) prije nego se bilo kakva "vrijednost" ponovo prikaže na ovom ekranu.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.4 — Inventory History & Details Redesign" §3/§4, 26.12.2026.; `docs/PROJECT_SPECIFICATION.md` §9; `resources/views/livewire/inventory/show.blade.php`; `docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md` §4.

---

### D-034 — Evidentirane preporuke za buduće faze (smjer odobren, implementacija nije)

- **Datum:** 26.12.2026.
- **Kontekst:** Nakon vizuelnog pregleda Phase 01.8.8.1–01.8.8.3, vlasnik projekta je odobrio smjer za niz poboljšanja koja **ne pripadaju** ovoj podfazi. Ova odluka ih evidentira kao odobren pravac razvoja — **ne** kao finalizovanu poslovnu ili tehničku specifikaciju, i **ne** kao odobrenje za samostalnu implementaciju bilo koje od njih bez posebnog zadatka za tu konkretnu fazu.
- **Odluka — evidentirano po fazi (vidi `PROJECT_ROADMAP.md` za puni kontekst svake):**
  - **Phase 01.8.9:** optimizacija širine forme za unos inventure na velikim desktop ekranima (vizuelna dorada, ne funkcionalna izmjena); prikaz postojeće success flash poruke na dashboardu nakon spremanja inventure (rješava mrtav kod dokumentovan u D-032/`PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md` §7-8 — dirnulo bi već odobren Dashboard iz 01.8.8.1, zato odgođeno do verifikacione podfaze).
  - **Phase 04/05:** precizno definisanje jedinica mjere, litraže, pakovanja i doziranja (nadovezuje se na već evidentiran F-09 i otvorena pitanja iz `PHASE_01_8_8_2_PRODUCTS_REPORT.md` §7 i `PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md` §12).
  - **Phase 05:** prikaz prethodnog stanja artikla direktno na ekranu unosa inventure; brza pretraga artikala tokom inventure; brojač evidentiranih artikala; jasno razlikovanje evidentirane nule od artikla koji još nije evidentiran; vizuelna oznaka evidentiranih artikala. Sve se nadovezuje na već evidentirano u `PHASE_01_8_8_3_INVENTORY_CREATE_REPORT.md` §12 (prethodno stanje nije prikazano jer `Create.php` ga ne učitava).
  - **Phase 05/08:** stalno dostupna (sticky/fiksna) akcija spremanja inventure na mobilnim uređajima.
- **Obrazloženje:** Odvaja "šta želimo da uradimo" (odobreno sada, da se ne izgubi iz vida i da se ne mora ponovo raspravljati) od "kako će tačno biti implementirano" (ostaje za konkretnu fazu, sa punom analizom poslovnih pravila gdje je primjenjivo — posebno za Phase 05 stavke, koje dotiču obračun i prikaz podataka o zalihama).
- **Posljedice:** Nijedna od ovih stavki nije implementirana u ovoj podfazi — potvrđeno `git diff --stat` (izvještaj §9). `PROJECT_ROADMAP.md` i `PROJECT_STATUS.md` ažurirani da referenciraju ovu odluku kod odgovarajućih faza.
- **Status:** Usvojeno (smjer razvoja). Implementacija ostaje Planirano/Nije započeto za svaku navedenu fazu.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.4 — Inventory History & Details Redesign" §1, 26.12.2026.

---

### D-035 — Profil i autentifikacija (login/password/2FA/profil) redizajnirani preko restilizovanih zajedničkih Blade primitiva, uz prevod na bosanski

- **Datum:** 26.12.2026.
- **Kontekst:** Phase 01.8.8.5 je tražila redizajn svih reachable guest/autentifikacijskih ekrana (login, zaboravljena/reset/potvrda lozinke, obavezna promjena privremene lozinke, 2FA challenge, access-unavailable) i stranice `/user/profile` (Lični podaci, Promjena lozinke, Dvofaktorska autentifikacija, Aktivne sesije i uređaji, uz postojeću "Naziv objekta" karticu za Ownera) — bez diranja Fortify/Jetstream akcija, autentifikacijskog pipeline-a, middleware-a, Policy/Gate-ova ili bilo koje sigurnosne logike. Analiza prije izmjene je otkrila da je **cijela ova grupa ekrana i dalje bila na izvornom Jetstream/Breeze dizajnu** (stari Tailwind `gray-*`/`indigo-*` paleta, `font-sans`, Jetstream-ov zadani SVG logo, vanjski `fonts.bunny.net` Figtree font link) i da **svi ovi tekstovi uopšte nisu prevedeni** — `__('Profile Information')`, `__('Update Password')`, `__('Browser Sessions')` i sl. su se doslovno renderovali na engleskom jer u projektu ne postoji nijedan `lang/`/`resources/lang` fajl, dok je ostatak aplikacije (Dashboard, Artikli, Inventura, Historija) od 01.8.7 nadalje dosljedno na bosanskom.
- **Odluka:**
  1. **Zajednički Blade primitivi restilizovani kao tanki delegati na `ui/*` komponente**, umjesto ručnog prepisivanja svakog pojedinačnog ekrana: `components/label.blade.php`, `input.blade.php`, `input-error.blade.php`, `button.blade.php`, `secondary-button.blade.php`, `danger-button.blade.php`, `checkbox.blade.php` sada interno pozivaju `x-ui.forms.*`/`x-ui.button` sa identičnim propovima/slotovima kao prije — svaki pozivni sajt (profil forme, `confirms-password`, `teams/update-team-name-form`) nastavlja raditi bez izmjene. `components/form-section.blade.php` i `action-section.blade.php` prepravljeni iz stare dvokolonske Jetstream rešetke u jednu `ui.data.card` + `ui.layout.section-header` karticu po sekciji — ovo je mehanizam kojim je zadatak "grupiši u zasebne kartice" ispunjen bez izmjene nijednog pozivnog sajta. `components/dialog-modal.blade.php` sada delegira na `x-ui.overlays.modal` (koji i dalje omotava nepromijenjeni `x-modal` Alpine/`@entangle` mehanizam). `components/validation-errors.blade.php` i `action-message.blade.php` restilizovani na Design System tokene, isto ponašanje.
  2. **Tekst preveden na bosanski** na svakom pozivnom sajtu gdje se stvarno prikazuje (profil forme, login, zaboravljena/reset/potvrda lozinke, 2FA challenge, `confirms-password` pozivi unutar 2FA forme) — uključujući tačne nazive kartica iz zadatka: "Lični podaci", "Promjena lozinke", "Dvofaktorska autentifikacija", "Aktivne sesije i uređaji".
  3. **Jetstream-ov zadani SVG logo zamijenjen** istim "inventura." wordmark-om koji već koristi sidebar (`layouts/partials/sidebar.blade.php`), uz kratak opis "Evidencija zaliha i inventure" ispod njega — jedan identitet umjesto dva.
  4. **Obavezna promjena privremene lozinke** (`/change-password`) sada ima eksplicitno objašnjenje zašto (task §4) — generički tekst koji ne otkriva ko je lozinku postavio niti bilo koji drugi interni detalj.
  5. **`access-unavailable` poruka ostaje namjerno generička** (task §7) — restilizovana, ali bez otkrivanja stvarnog uzroka (nerazriješena tenant uloga, deaktiviran objekat, itd.), potvrđeno testom da se nijedna oznaka uloge ne pojavljuje na ovom ekranu.
  6. Dodano 6 novih Lucide ikona (`lock`, `shield`, `shield-check`, `smartphone`, `monitor`, `key-round`), istim ručnim postupkom kao D-018/D-020/D-030/D-032 (`lucide-static` v0.469.0).
  7. **Nijedna PHP klasa nije mijenjana ovom fazom** — ni Fortify/Jetstream akcije, ni `AccessController`, ni bilo koji Policy/Gate/middleware. Isključivo Blade view-ovi i dijeljene Blade komponente.
- **Obrazloženje:** Delegacija na `ui/*` kroz postojeće dijeljene primitive (umjesto prepisivanja svakog ekrana posebno) je nizak rizik — nijedan `wire:model`, `wire:click` ili CSRF-relevantan atribut se ne dira — i direktno ispunjava "koristi reusable ui/* komponente" za desetine pozivnih mjesta odjednom. Prevod je u skladu sa `AGENTS.md`/`CLAUDE.md` ("Jezik komunikacije i dokumentacije... bosanski") i uklanja upravo onu vrstu "zastarjelog Jetstream brandinga" (ovdje: needetektovani engleski tekst) koju je zadatak eksplicitno tražio da se ukloni.
- **Posljedice:** Puni test paket raste sa 257 na 274 (17 novih testova, `tests/Feature/AuthProfile/AuthProfileRedesignTest.php`), 0 neuspjelih, isti broj skipped (6). Nijedan postojeći test nije oslabljen; jedan postojeći string-zavisan test (`RegistrationDisabledTest.php`: `assertSee('Naziv objekta')`) i dalje prolazi bez izmjene jer `teams/update-team-name-form.blade.php` nije dirana. Preostali nalazi (generički "Laravel" browser title, i dalje učitan `purchase_price` za Ownera na Inventory Details iako se više ne prikazuje) evidentirani za Phase 01.8.9 — vidi D-036.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.5 — Profile & Authentication Redesign", 26.12.2026.; `docs/phases/PHASE_01_8_8_5_AUTH_PROFILE_REPORT.md`.

---

### D-036 — Evidentirane dorade za Phase 01.8.9 i otvoreno pitanje semantike razlike za Phase 05

- **Datum:** 26.12.2026.
- **Kontekst:** Zadatak za Phase 01.8.8.5 (§10) je eksplicitno tražio da se niz sitnih, van-opsega nalaza evidentira za verifikacionu podfazu (01.8.9) umjesto da se rješavaju sada, plus jedno pitanje za Phase 05.
- **Odluka — evidentirano, ne implementirano ovom fazom:**
  - **Generički "Laravel" browser title:** `config('app.name', 'Inventura')`/`config('app.name', 'Laravel')` (u `layouts/admin.blade.php` i `layouts/guest.blade.php`) nikad ne koriste svoj fallback jer je `.env` `APP_NAME=Laravel` eksplicitno postavljen (ovaj fajl se ne smije mijenjati bez odobrenja) — svaki interni i guest ekran trenutno ima `<title>` koji završava sa "— Laravel"/"Laravel". Rješenje (promjena `APP_NAME` u `.env`, uz odobrenje, ili hardkodiran "Inventura" u title tagovima) ostaje za 01.8.9.
  - **Uklanjanje "Phase 05" terminologije iz korisničkih poruka:** `resources/views/livewire/inventory/show.blade.php`-ov info alert ("...Čeka definisanje metodologije u Phase 05.") spominje internu fazu razvoja direktno krajnjem korisniku.
  - **Skraćivanje iste poruke** na kraći oblik koji je zadatak predložio ("Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane.").
  - **Nepotrebno učitavanje `purchase_price`:** `app/Livewire/Inventory/Show.php::mount()` i dalje uključuje `purchase_price` u `$productColumns` za Ownera (`canViewStockValuation`), iako redizajnirani view (D-033, Phase 01.8.8.4) tu vrijednost više nigdje ne prikazuje — podatak se i dalje učitava iz baze bez ikakve upotrebe. Ne uklonjeno ovom fazom jer dira `app/Livewire/Inventory/Show.php` izvan minimalnog, već-opravdanog jednog reda iz 01.8.8.4.
  - **Vizuelna provjera paginacije** i **ručna provjera mobilnih prikaza** svih ekrana redizajniranih u 01.8.8.1–01.8.8.5, u browseru.
  - **Provjera `<title>` elemenata** na svim internim ekranima (povezano sa prvom stavkom gore).
  - **Phase 05 — semantika razlike:** potrebno jasno definisati i vizuelno/tekstualno razlikovati predznak i značenje "Razlika" (prethodno stanje → evidentirano stanje) tako da korisnik ne pretpostavi obrnut smjer ili pogrešno poslovno značenje (manjak/višak/prodaja) prije nego metodologija iz Phase 05 to formalno odredi.
- **Obrazloženje:** Odvaja sitne, nisko-rizične dorade i jedno pojmovno pitanje od trenutnog, isključivo vizuelnog opsega — nijedna od ovih stavki ne zahtijeva izmjenu sigurnosne ili poslovne logike, ali bar jedna (`.env` APP_NAME) zahtijeva eksplicitno odobrenje van opsega ove sesije, a druga (`purchase_price` uklanjanje) dira kod izvan "samo Blade" principa ove faze.
- **Posljedice:** `PROJECT_ROADMAP.md`/`PROJECT_STATUS.md` ažurirani da referenciraju ove stavke kod Phase 01.8.9 i Phase 05. Nijedna nije implementirana — potvrđeno `git diff --stat` (izvještaj §9).
- **Status:** Usvojeno (evidentirano). Implementacija ostaje Planirano/Nije započeto.
- **Izvor:** Zadatak korisnika "Phase 01.8.8.5 — Profile & Authentication Redesign" §10, 26.12.2026.

---

### D-037 — Max-width na gusto popunjenim ekranima (Nova inventura, Moj profil)

- **Datum:** 27.12.2026.
- **Kontekst:** D-034 je evidentirala (ne implementirala) optimizaciju širine forme za unos inventure na velikim desktop ekranima — razmak između naziva artikla i kontrola za unos je postajao prevelik jer je red koristio punu širinu shell-a. Zadatak je dodatno zatražio i ograničenje širine `/user/profile` (~960px ili najbliža Tailwind vrijednost).
- **Odluka:** `resources/views/livewire/inventory/create.blade.php` ograničen na `max-w-3xl` (768px); `resources/views/profile/show.blade.php` ograničen na `max-w-4xl` (896px, najbliža postojeća Tailwind skala vrijednost traženom ~960px — razlika do 1024px/`max-w-5xl` je identična, 896px odabran jer zadatak eksplicitno traži izbjegavanje nepotrebno širokih kartica/inputa). Obje vrijednosti primijenjene direktno kao `max-w-* mx-auto w-full` klasa na postojeći korijenski `<div>` svakog ekrana — ne kroz `ui.layout.content-container` (koji bi dodao svoj vlastiti `px-4 sm:px-6 lg:px-8 py-8` padding, duplirajući padding koji `layouts/admin.blade.php`-ov `<main>` već daje). `max-w-3xl` za inventuru nije novi broj — identičan je postojećoj, do sada nekorištenoj `content-container width="narrow"` vrijednosti (vidi `docs/DESIGN_SYSTEM.md` §5.1), čime je ispunjen zahtjev "koristi postojeću Design System spacing/width skalu". Mobilni prikaz nepromijenjen — `max-w-*` nema efekta ispod te širine, isti responsive red/grid ostaje.
- **Obrazloženje:** Oba ekrana su forme/liste čiji sadržaj (jedna kolona unosa, kartice postavki) ne dobija ništa od pune širine na 1440px+ ekranima — samo razvlači razmak između labela i kontrola. Dashboard/Products/History namjerno ostaju bez max-width (D-027/D-031/D-033 kontekst — tabele sa više kolona imaju koristan razlog da koriste puni prostor).
- **Posljedice:** Čisto vizuelna izmjena, bez dirane poslovne logike/bindinga. Pokriveno `tests/Feature/FinalVerification/Phase0189VerificationTest.php` (provjera prisustva `max-w-3xl`/`max-w-4xl` klasa).
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.9 — Final Design System Verification & Polish" §2/§3, 27.12.2026.; D-034.

---

### D-038 — Browser title bez `.env` izmjene; pagination override (Livewire, ne Laravel namespace)

- **Datum:** 27.12.2026.
- **Kontekst:** D-036 je evidentirala generički "— Laravel" browser title (uzrok: `config('app.name', 'Inventura')`-ov fallback nikad ne okida jer `.env` eksplicitno postavlja `APP_NAME=Laravel`, van opsega za izmjenu) i zahtijevala provjeru paginacije. Provjera paginacije je otkrila dodatni, ranije neevidentiran nalaz: `Products\Index` i `Inventory\Date` (oba `use Livewire\WithPagination`) renderuju kroz Livewire-ovu **sopstvenu** `livewire::tailwind` pogled-namespace, ne kroz Laravel-ovu `pagination::tailwind` — ta druga se nigdje stvarno ne poziva u aplikaciji (potvrđeno `grep -rn "->paginate(" app/`, samo ta dva poziva, oba kroz `WithPagination`). Oba defaultna pogleda renderuju na engleskom (`__('pagination.previous')` i sl., iz framework-ovog ugrađenog `lang/en/pagination.php` fallback-a, pošto projekat nema vlastiti `lang/`) i starim `gray-*`/`blue-*` klasama.
- **Odluka:**
  1. **Title:** `layouts/admin.blade.php` i `layouts/guest.blade.php` hardkodiraju `$__appName = 'Inventura'` lokalno (po jedan `@php` blok, jedno mjesto po layoutu) umjesto `config('app.name', 'Inventura')`. `guest.blade.php` dobija isti per-route title mehanizam kao `admin.blade.php`-ov `$__pageMeta` (login → "Prijava", password.request → "Zaboravljena lozinka", password.reset → "Nova lozinka", password.confirm → "Potvrda lozinke", two-factor.login → "Dvofaktorska provjera", access.password → "Promjena lozinke", access.unavailable → "Pristup nedostupan") — ranije su svi guest ekrani dijelili identičan, generički naslov bez razlike po stranici.
  2. **Pagination:** napravljen **samo** `resources/views/vendor/livewire/tailwind.blade.php` (standardni Laravel/Livewire override-po-putanji mehanizam, bez izmjene service providera ili konfiguracije) — restilizovan na `ink`/`muted`/`line`/`primary`/`rounded-button` tokene, tekst preveden na bosanski ("Prethodna"/"Sljedeća"/"Prikazano X do Y od ukupno Z rezultata"/"Idi na stranicu N"). Isti `wire:click="previousPage/nextPage/gotoPage"`, `wire:loading.attr`, `wire:key` i `$paginator`/`$elements` API kao original — nijedna paginacijska/pretraga-filter logika dirana. Prvobitno kreiran i `resources/views/vendor/pagination/tailwind.blade.php` (Laravel-ov namespace) je naknadno obrisan pošto ništa u aplikaciji ne renderuje kroz njega — zadržan samo stvarno korišten override.
- **Obrazloženje:** `.env` izmjena zahtijeva posebno odobrenje van opsega ove sesije (AGENTS.md §4) — hardkodiran naziv u layout fajlovima postiže isti vidljiv rezultat bez tog rizika, i lako se zamijeni sa `config('app.name')` pozivom ako/kad se `.env` ikad zvanično izmijeni. Pagination nalaz nije bio u originalnom D-036 spisku jer zahtijeva stvarno renderovanje liste sa >1 stranicom da bi se primijetio — otkriven tek vizuelnom/HTML provjerom u ovoj podfazi.
- **Posljedice:** Pokriveno `tests/Feature/FinalVerification/Phase0189VerificationTest.php` (title na svakom redizajniranom ekranu, odsustvo "Laravel" bilo gdje, bosanski pagination tekst umjesto engleskog).
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.9 — Final Design System Verification & Polish" §6/§8, 27.12.2026.; D-036.

---

### D-039 — Uklanjanje `purchase_price` iz `Show.php`; premještanje success flash-a; tekstualne ispravke

- **Datum:** 27.12.2026.
- **Kontekst:** D-036 je evidentirala tri preostala nalaza: (1) `app/Livewire/Inventory/Show.php::mount()` i dalje učitava `purchase_price` za Ownera iako ga redizajnirani view (D-033) nigdje ne prikazuje; (2) info poruka na Inventory Details spominje "Phase 05" direktno krajnjem korisniku; (3) D-034 je evidentirala prikaz postojeće success flash poruke na dashboardu (rješava mrtav kod iz D-032 — `Create::save()`-ov `session()->flash('message', ...)` se postavlja prije redirekta na dashboard, ali se renderovao samo na `create.blade.php`, ekranu koji se nikad ponovo ne učitava sa tim flash-om setovanim).
- **Odluka:**
  1. `Show.php::mount()` — `$productColumns` uslovna grana (`['id','team_id','name','unit_type','purchase_price']` za Ownera) zamijenjena fiksnim `['id','team_id','name','unit_type']` za obje uloge. `$canViewStockValuation` property **zadržan nepromijenjen** (postoji test, `tests/Feature/Tenancy/InventoryAccessTest.php`, koji ga direktno provjerava za obje uloge preko `->get('canViewStockValuation')`) — samo više ništa ne grana na osnovu njega unutar `mount()`, pošto je ta grana bila jedino mjesto koje ga je koristilo za ovu svrhu.
  2. `dashboard.blade.php` dobija `@if (session()->has('message')) <x-ui.feedback.alert variant="success">...` (identičan blok koji je ranije besmisleno postojao na `create.blade.php`) — uklonjen sa `create.blade.php`, gdje je ostao trajno nedostižan i nakon ove izmjene (redirect cilj je dashboard, ne create). `Create.php`/`SaveInventory` nisu dirani.
  3. Inventory Details info poruka skraćena na "Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane." (tačan tekst iz zadatka), bez "Phase 05" spomena.
  4. `create.blade.php`-ov opis popravljen — `now()->format('d.m.Y.').'.'.` je proizvodio duplu tačku (`d.m.Y.` format već završava tačkom); uklonjen suvišan `.'.'.`.
- **Obrazloženje:** (1) i (3)/(4) su AGENTS.md §5-stil "ne učitavaj nepotrebne podatke" i čisto tekstualne ispravke; (2) premješta postojeći, već ispravan mehanizam na mjesto gdje je stvarno dostižan, bez izmjene `save()`/`SaveInventory` poslovne logike (D-034 eksplicitno nije tražila izmjenu workflow-a).
- **Posljedice:** Postojeći testovi (`InventoryAccessTest.php`) i dalje prolaze bez izmjene — `purchase_price` odsustvo je sada *jače* dokazano (nikad učitano, ne samo sakriveno). Novi testovi u `tests/Feature/FinalVerification/Phase0189VerificationTest.php` dokazuju sve četiri tačke eksplicitno.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Phase 01.8.9 — Final Design System Verification & Polish" §4/§5/§7, 27.12.2026.; D-034, D-036.

---

### D-040 — Formalno zatvaranje Phase 01; potvrda opsega Phase 04; dopuna zahtjeva Phase 05

- **Datum:** 27.12.2026.
- **Kontekst:** Vlasnik projekta je izvršio završni ručni pregled aplikacije (u browseru — izvan ove sesije) i odobrio trenutni dizajn i implementaciju. Nije prijavio nove funkcionalne regresije. Jedina preostala primjedba: inline forma za dodavanje artikala na `/products` je prevelika na desktop ekranima — rješenje je već predviđeno kao Phase 04 opseg (prelazak na modal), nije hitna ispravka.
- **Odluka — rezultat ručnog pregleda (evidentirano tačno onoliko koliko je eksplicitno potvrđeno, ne više):**
  - Vlasnik je pregledao aplikaciju u browseru i odobrio trenutni dizajn/implementaciju kompletnog Phase 01.8 rada (01.8.4–01.8.9).
  - Nisu prijavljene nove funkcionalne regresije.
  - Jedna preostala vizuelna primjedba: inline forma za dodavanje artikala (`/products`) prevelika na velikim ekranima — evidentirano kao Phase 04 stavka (vidi niže), ne ispravljeno sada (dira buduću arhitekturu forme, van opsega 01.8.9/zatvaranja).
  - **Eksplicitno NIJE evidentirano kao ručno provjereno:** pojedinačne rezolucije (1440/1920/768/390/320), specifični sigurnosni scenariji (tenant izolacija, autorizacija, 2FA i sl. uživo u browseru), ili specifični funkcionalni tokovi (npr. stvaran Employee nalog) — ništa od toga nije eksplicitno potvrđeno u ovom zadatku, pa se ne navodi kao ručno provjereno ni u jednom dokumentu. Ta ograničenja ostaju dokumentovana kao odgođena (vidi `PROJECT_STATUS.md` "Odgođeni zadaci"/"Otvoreni sigurnosni rizici", nepromijenjeno).
- **Odluka — potvrda opsega Phase 04 (`PROJECT_ROADMAP.md` dopunjen, ne nova faza):** vlasnik je potvrdio da Phase 04 ("Product Management") uključuje, pored već postojećeg opsega: listu artikala kao primarni sadržaj ekrana (ne inline forma); dodavanje artikala kroz modal (umjesto trenutne uvijek-vidljive inline forme — ne mijenja D-031, koja je bila opravdanje za 01.8.8.2 vizuelni opseg, ne arhitektonska odluka za Phase 04); uređivanje i arhiviranje (već postojalo u opsegu); upravljanje kategorijama (već postojalo); uslovan prikaz polja za doziranje/zapreminu (prikazati samo relevantna polja za odabrani `unit_type`, ne sva polja uvijek); validacija i formatiranje podataka (već postojalo kao "Validacija i testiranje", dopunjeno eksplicitnim spomenom formatiranja).
- **Odluka — dopuna zahtjeva Phase 05 (`PROJECT_ROADMAP.md`/D-034 dopunjeni, dvije odvojene liste statusa):**
  - **Dogovoreni zahtjevi** (isti status kao D-034 — smjer odobren, implementacija nije; nadograđuju već evidentirane D-034 stavke, ne zamjenjuju ih): prethodno stanje artikla prikazano kao diskretan informativni badge (ne puna tabela); odvojeno polje za trenutno stanje (unos ostaje zaseban od prikaza prethodnog stanja); brojač evidentiranih artikala; progress bar (**nova stavka**, nije bila u D-034); pretraga artikala tokom inventure (već u D-034, ovdje potvrđena ponovo); razlikovanje evidentirane nule od praznog/neevidentiranog unosa (već u D-034); vizuelna oznaka evidentiranog artikla (već u D-034).
  - **Prijedlozi za razradu i odobrenje** (niži status od "smjer odobren" — ovo su prijedlozi koje tek treba razraditi i posebno odobriti, ne odobren smjer): filteri (svi/evidentirani/preostali artikli); automatsko čuvanje draft inventure; način potvrđivanja prebrojanog artikla (npr. checkbox/tap-to-confirm — mehanizam nije odabran); nastavak prekinute inventure (zahtijeva prethodno postojanje draft/status koncepta iz Phase 05 same, pa je ovo djelimično zavisno od drugih stavki iste faze).
- **Odluka — formalno zatvaranje Phase 01:** Phase 01 (01.1–01.7, tehnički završena i commitovana u ranijem koraku; 01.8.1–01.8.9, Design System & Application Layout) se proglašava **formalno zatvorenom i odobrenom za nastavak razvoja**, nakon vlasnikovog ručnog pregleda i odobrenja. Svi dokumentovani nedostaci, odgođeni zadaci, otvoreni sigurnosni rizici i odgođene odluke (vidi `PROJECT_STATUS.md`) **ostaju na snazi i prenose se u naredne faze nepromijenjeni** — zatvaranje Phase 01 ih ne briše niti umanjuje njihovu težinu. **Aplikacija se eksplicitno NE proglašava production-ready** — to ostaje isključivo Phase 09/10 kriterij.
- **Obrazloženje:** Razdvaja "vlasnik je pregledao i odobrio" (opšta, stvarno data potvrda) od "svaka pojedinačna stavka je posebno provjerena" (nije data, pa se ne tvrdi) — u skladu sa eksplicitnom instrukcijom zadatka da se ne navode pojedinačne rezolucije/sigurnosni scenariji/funkcionalni testovi kao ručno provjereni bez eksplicitne potvrde. Phase 04/05 dopune evidentiraju novu informaciju o vlasnikovim namjerama bez da preskaču njihov vlastiti, zaseban implementacijski proces (AGENTS.md §3 — ne implementirati buduće faze samoinicijativno).
- **Posljedice:** `PROJECT_STATUS.md` (zatvaranje Phase 01, bez tvrdnje production-ready), `PROJECT_ROADMAP.md` (Phase 04/05 opseg dopunjen), `docs/phases/PHASE_01_8_9_FINAL_VERIFICATION.md` (dodana sekcija o vlasnikovom odobrenju) ažurirani. Git commit slijedi nakon ove odluke, u istoj sesiji.
- **Status:** Usvojeno.
- **Izvor:** Zadatak korisnika "Formalno zatvaranje Phase 01", 27.12.2026.

---

## Pregled po statusu

| Status | Odluke |
|---|---|
| Usvojeno | D-001, D-002, D-003, D-004, D-005, D-006, D-007, D-008 (dio), D-009, D-010, D-012, D-015, D-016 (dio — umetanje faze i opšti pravac), D-017 (dio — konkretan identitet i Figma-kao-referenca), D-018, D-019, D-020, D-021, D-022, D-023, D-024, D-025, D-026, D-027, D-028, D-029, D-030, D-031, D-032, D-033, D-034 (smjer, implementacija sada izvršena kroz D-037), D-035, D-036 (implementacija izvršena kroz D-037/D-038/D-039), D-037, D-038, D-039, D-040 |
| Predloženo | D-013, D-040 (dio — "Prijedlozi za razradu i odobrenje" Phase 05 stavke) |
| Otvoreno | D-008 (dio — status objekta/pretplate), D-011, D-013, D-014 |
| Zamijenjeno novom odlukom | D-016 (dio — konkretna primarna boja/font/ikone sada Usvojeno kroz D-017, ne više samo Predloženo), D-017 (dio — funkcionalne boje sada Usvojeno kroz D-019, ne više samo Predloženo) |
