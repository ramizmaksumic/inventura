# Inventura App — Project Roadmap

| Podatak | Vrijednost |
|---|---|
| Verzija dokumenta | 1.0.0 |
| Datum | 25.12.2026. |
| Povezani dokumenti | [PROJECT_SPECIFICATION.md](PROJECT_SPECIFICATION.md), [PROJECT_STATUS.md](PROJECT_STATUS.md), [DECISION_LOG.md](DECISION_LOG.md), [AGENTS.md](../AGENTS.md) |

Ovaj dokument definiše kompletan plan razvoja Inventura App-a od trenutnog stanja do komercijalnog izdanja v1.0. Redoslijed faza odražava zavisnosti: tenant arhitektura i sigurnost (Phase 01) moraju postojati prije punog Super Admin panela (Phase 02), koji mora postojati prije upravljanja zaposlenicima (Phase 03), itd.

**Ovaj roadmap je plan, ne odobrenje za automatsku implementaciju svih navedenih funkcionalnosti.** Svaka faza i podfaza zahtijeva zaseban implementacijski plan i eksplicitno odobrenje vlasnika projekta prije implementacije (vidi [AGENTS.md](../AGENTS.md) §8). Podfaze unutar faza su predložene i mogu biti preraspoređene ili revidirane kada se dođe do njih.

Za trenutni stvarni status pogledati [PROJECT_STATUS.md](PROJECT_STATUS.md) — ovaj dokument se ne ažurira na svaku podfazu, samo kada se mijenja sam plan.

---

## PHASE 00 — Technical Audit & Project Recovery

**Cilj.** Utvrditi stvarno stanje naslijeđene aplikacije i uspostaviti bezbjedno lokalno razvojno okruženje prije bilo kakvih izmjena.

**Opseg.** Tehnički i funkcionalni audit postojećeg koda, uspostava lokalnog okruženja, provjera postojeće baze i funkcionalnosti bez izmjena.

**Preduslovi.** Pristup postojećem kodu i produkcijskoj/razvojnoj bazi radi pregleda (read-only).

**Predložene podfaze.**
- Inicijalni tehnički i funkcionalni audit koda, arhitekture i sigurnosti.
- Uspostava lokalnog razvojnog okruženja.
- Vraćanje/provjera postojeće baze (backup i probni restore).
- Provjera postojeće funkcionalnosti bez izmjena koda.

**Očekivani rezultat.** Dokumentovan audit (`docs/analiza.md`) sa registrom nalaza (F-01 do F-17) i procjenom zrelosti MVP-a, funkcionalno lokalno okruženje.

**Kriteriji prihvatanja.** Audit dokument postoji i pokriva arhitekturu, sigurnost, poslovnu logiku i produkcijsku spremnost. Lokalno okruženje radi protiv kopije/stvarne baze bez izmjena podataka.

**Potrebna poslovna odobrenja.** Nema — isključivo analitička faza.

**Funkcionalnosti izvan opsega.** Bilo kakva izmjena koda ili podataka.

**Trenutni status.** **Završeno.** Audit postoji (`docs/analiza.md`, 938 linija, nalazi F-01–F-17), lokalno okruženje uspostavljeno, postojeća baza pregledana bez izmjena.

---

## PHASE 01 — Tenant Architecture & Security

**Cilj.** Uspostaviti jednoznačnu multi-tenant arhitekturu (jedan Team = jedan objekat), strogu serversku autorizaciju i zaštitu historijskih podataka, zatvarajući sve naslijeđene Jetstream tokove koji to narušavaju.

**Opseg.** `app/Tenancy/*`, `app/Policies/*`, `app/Enums/AccessRole.php`, autentifikacija i rute, DB ograničenja (UNIQUE/FK/CHECK), obrada naslijeđenih podataka u stvarnoj bazi.

**Preduslovi.** Phase 00 završen. Pristup stvarnoj bazi radi popisa i obrade konflikata vlasništva.

**Predložene podfaze.**
- 01.1 Testno okruženje i popis legacy podataka (SQLite izolacija testova, popis stvarnih veza bez izmjena).
- 01.2 Access roles i TenantContext (`AccessRole` enum, `ResolveTenant`, `TenantContext`, `is_super_admin`/`is_active`/`must_change_password`).
- 01.3 Zatvaranje naslijeđenih Jetstream tokova (registracija, pozivnice, switch tima, napuštanje, brisanje tima/korisnika).
- 01.4 Autentifikacija i kontrola pristupa (jedinstvena login/redirect logika po ulozi, status računa, obavezna promjena lozinke).
- 01.5 Policies i izolacija poslovnih podataka (`ProductPolicy`, `InventoryPolicy`, `InventoryItemPolicy`, serverska projekcija cijena po ulozi).
- 01.6 Legacy migracija i DB ograničenja (razrješenje konflikta vlasništva, UNIQUE/FK/CHECK migracije, aktivacija stroge autorizacije kao jedinog ponašanja).
- 01.7 Završna verifikacija (regresija Phase 01 kao cjeline, sign-off, prvi stvarni Git commit).

**Očekivani rezultat.** Svaki aktivni poslovni račun ima tačno jednu valjanu tenant vezu; Super Admin nema automatski pristup poslovnim podacima; sve poslovne operacije su autorizovane na serveru nezavisno od UI-ja; historijski podaci zaštićeni od kaskadnog brisanja.

**Kriteriji prihvatanja.** Svi stavovi iz `docs/phases/PHASE_01_IMPLEMENTATION_PLAN.md` poglavlje 10.2 (jednoznačna veza, zatvoreni legacy tokovi, autorizacija na svim površinama, DB ograničenja provjerena, testovi zeleni).

**Potrebna poslovna odobrenja.** Razrješenje konflikta vlasništva nad legacy objektima (ko zadržava koji objekat), identitet prvog Super Admina, mapiranje naslijeđenih uloga.

**Funkcionalnosti izvan opsega.** Puni Super Admin panel (→ Phase 02), upravljanje zaposlenicima od strane vlasnika (→ Phase 03), bilo kakva izmjena finansijskih formula (→ Phase 05).

**Trenutni status.** Tehnički završeno, spremno za Git commit. Podfaze 01.1-01.7 implementirane i verifikovane. 01.7 nije pronašla P0/P1 nalaze; obje predložene P2 korekcije izvršene su 26.12.2026. uz prethodni backup — vidi docs/phases/PHASE_01_7_VERIFICATION.md §16. Prvi Git commit čeka samo odobrenje za sam čin commit-a. Detalji u PROJECT_STATUS.md.

---

## PHASE 01.8 — Design System & Application Layout

**Cilj.** Definisati profesionalan, moderan i dosljedan vizuelni identitet aplikacije prije razvoja Super Admin panela (Phase 02) i narednih funkcionalnosti, kako se Phase 02+ ne bi gradila na izgledu koji će uskoro biti zamijenjen.

**Opseg.** Isključivo vizuelni sloj: inspiracija i smjernice, dizajnerski prijedlozi, design system dokumentacija, Tailwind design tokens, reusable Blade komponente, sidebar/header/responsive layout, prilagođavanje postojećih ekrana novom izgledu, vizuelna i funkcionalna verifikacija.

**Preduslovi.** Phase 01 tehnički završena (01.1-01.7).

**Predložene podfaze.**
- 01.8.1 Vizuelni identitet i inspiracija.
- 01.8.2 Dizajnerski prijedlozi u Figmi.
- 01.8.3 Odabir i odobrenje dizajna.
- 01.8.4 Design system i dokumentacija (docs/DESIGN_SYSTEM.md).
- 01.8.5 Tailwind design tokens.
- 01.8.6 Reusable Blade komponente.
- 01.8.7 Sidebar, header i responsive layout.
- 01.8.8 Prilagođavanje postojećih ekrana.
- 01.8.9 Vizuelna i funkcionalna verifikacija.

**Odobreni vizuelni pravac** (vidi DECISION_LOG.md D-016): moderan, minimalistički SaaS dizajn; svijetlo sučelje s plavim akcentima kao primarna boja akcija; neutralne pozadine; dosljedna tipografija; jasna vizuelna hijerarhija; suptilni borderi i minimalne sjene; responsive i mobile-first pristup; pristupačnost; reusable Blade komponente.

**Predloženo, još nije konačno odobreno** (čeka 01.8.3, nakon pregleda Figma prijedloga): primary blue #2563EB, font Inter, Lucide ikone, konkretan raspored elemenata.

**Očekivani rezultat.** Dosljedan, dokumentovan design system koji sve naredne faze (počevši od Phase 02) koriste umjesto ad-hoc stilizacije.

**Kriteriji prihvatanja.** docs/DESIGN_SYSTEM.md postoji i odobren je od vlasnika; Tailwind tokens i reusable komponente postoje i koriste se dosljedno; postojeći ekrani prilagođeni bez promjene poslovne logike ili autorizacije; ručna vizuelna i funkcionalna verifikacija potvrđuje da nijedna sigurnosna/poslovna provjera iz Phase 01 nije regresirala.

**Potrebna poslovna odobrenja.** Odabir konačnog dizajna u 01.8.3 (nakon pregleda Figma prijedloga); konačna potvrda konkretnih tokena (boja/font/ikone) prije 01.8.5.

**Funkcionalnosti izvan opsega.** Bilo kakva izmjena tenant arhitekture, autorizacije, korisničkih uloga, finansijskih formula, poslovne logike ili historijskih podataka — ovo je isključivo vizuelna faza.

**Trenutni status.** Planirano. Implementacija nije započeta — ova faza je samo umetnuta u roadmap 26.12.2026. (vidi DECISION_LOG.md D-016). Sljedeći korak je 01.8.1.

---

## PHASE 02 — Super Admin & Client Activation

**Cilj.** Omogućiti Super Adminu da kompletno upravlja aktivacijom klijenata (objekata i vlasničkih računa) bez pristupa njihovim poslovnim podacima.

**Opseg.** Super Admin panel (`/admin`), kreiranje objekta i vlasnika, upravljanje statusom, reset pristupnih podataka, audit log administrativnih akcija.

**Preduslovi.** Phase 01 završen u cijelosti (uključujući 01.7). `AccessRole::SuperAdmin` i strog `TenantContext` moraju biti aktivni. Prema `DECISION_LOG.md` D-016, Phase 02 ne počinje prije nego što Phase 01.8 da barem usvojen design system (ne nužno sve ekrane prilagođene) — kako se Super Admin panel ne bi gradio na izgledu koji se odmah zatim mijenja.

**Predložene podfaze.**
- Arhitektura Super Admin panela (rute, middleware, layout, odvojen od tenant konteksta).
- Dashboard platforme (pregled svih objekata, pretplata, osnovni brojevi).
- Pregled i pretraga objekata (lista, filteri, detalji objekta).
- Kreiranje objekta i vlasničkog računa (administrativni tok, bez samoregistracije).
- Upravljanje statusom objekta i vlasnika (aktivacija/deaktivacija, odvojeno jedno od drugog — vidi `PROJECT_SPECIFICATION.md` §6.1).
- Reset pristupnih podataka (generisanje nove privremene lozinke, `must_change_password`).
- Evidencija administrativnih aktivnosti (audit log ko je šta uradio i kada).
- Testiranje (automatizovano + ručno).

**Očekivani rezultat.** Super Admin može samostalno onboard-ovati novog klijenta (objekat + vlasnik) i upravljati statusom postojećih, bez direktnog SQL pristupa.

**Kriteriji prihvatanja.** Kreiranje objekta/vlasnika radi end-to-end; deaktivacija objekta i deaktivacija vlasničkog računa su nezavisne operacije; sve akcije su evidentirane; Super Admin i dalje nema pristup tenant poslovnim podacima bez posebne odluke (vidi otvoreno pitanje #8 u specifikaciji).

**Potrebna poslovna odobrenja.** Tačan sadržaj i format audit loga; da li deaktivacija objekta briše/skriva podatke ili samo blokira pristup; konačna odluka o pitanju #8 (pristup Super Admina poslovnim podacima) ako se želi riješiti u ovoj fazi.

**Funkcionalnosti izvan opsega.** Automatska naplata (ostaje ručna evidencija, → Phase 07), javna samostalna registracija (izvan MVP-a).

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 03 — Employee Management

**Cilj.** Omogućiti vlasniku da samostalno upravlja računima zaposlenika svog objekta, bez email pozivnica.

**Opseg.** Ekran upravljanja zaposlenicima u vlasničkom panelu, direktno kreiranje računa, reset/deaktivacija/reaktivacija.

**Preduslovi.** Phase 01 završen (tenant/role osnova). Phase 02 nije striktan blokirajući preduslov, ali dijeli obrasce (privremena lozinka, `must_change_password`) sa Phase 02 i treba ih ponovo iskoristiti, ne izmišljati novi mehanizam.

**Predložene podfaze.**
- Lista zaposlenika objekta (vlasnički prikaz).
- Kreiranje računa zaposlenika (ime, email, privremena lozinka, uloga — uvijek `employee`).
- Automatska dodjela zaposlenika objektu vlasnika koji ga kreira (bez biranja objekta).
- Privremene lozinke i obavezna promjena pri prvoj prijavi.
- Uređivanje osnovnih podataka zaposlenika.
- Deaktivacija i reaktivacija računa.
- Reset lozinke i opoziv aktivnih sesija.
- Očuvanje historijskih podataka (inventure kreirane od deaktiviranog zaposlenika ostaju vidljive i netaknute).
- Testiranje.

**Očekivani rezultat.** Vlasnik može dodati, urediti, deaktivirati i reaktivirati zaposlenika bez intervencije Super Admina ili direktnog pristupa bazi.

**Kriteriji prihvatanja.** Novi zaposlenik ima pristup isključivo objektu vlasnika koji ga je kreirao; deaktivacija odmah prekida pristup (uključujući aktivne sesije) ali ne uklanja njegove historijske inventure; reaktivacija vraća pristup bez gubitka historije.

**Potrebna poslovna odobrenja.** Ima li ograničenje broja zaposlenika po objektu (vidi otvoreno pitanje #2); način dostave privremene lozinke zaposleniku.

**Funkcionalnosti izvan opsega.** Uloge osim `employee` (npr. menadžer) — nisu dio MVP-a prema planu Phase 01.

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 04 — Product Management

**Cilj.** Zaokružiti upravljanje katalogom artikala sa punom validacijom, kategorijama i podrškom za pakovanja/zapremine/doze.

**Opseg.** Model artikla, CRUD ekrani, kategorije, jedinice mjere, cijene, arhiviranje.

**Preduslovi.** Phase 01 završen (ProductPolicy i tenant izolacija već postoje iz 01.5). Audit nalazi F-09 (obračun litara) i F-16 (nema uređivanja/arhiviranja) adresiraju se ovdje.

**Predložene podfaze.**
- Specifikacija modela artikla (polja, tipovi, obavezna/opciona).
- Kategorije artikala.
- Jedinice mjere (komad vs. zapremina).
- Pakovanja, zapremine i doze (ispravka F-09 — osnovica cijene za litarske artikle).
- Nabavne i prodajne cijene (vidljivost po ulozi već postoji iz Phase 01.5, ovdje se dodaje upravljanje).
- Kreiranje i uređivanje artikla.
- Arhiviranje artikla (umjesto fizičkog brisanja, radi očuvanja historije stavki).
- Pretraga i filteri u katalogu.
- Validacija i testiranje (ispravka F-06 — nedostaje serverska validacija vrijednosti).

**Očekivani rezultat.** Vlasnik ima pouzdan, validiran katalog artikala sa ispravnom osnovicom cijene za sve tipove pakovanja, bez mogućnosti da arhiviranje/brisanje uništi historijske stavke inventure.

**Kriteriji prihvatanja.** Artikal se ne može fizički obrisati ako postoje historijske stavke koje ga referenciraju (RESTRICT već uveden u 01.6); arhiviran artikal se ne prikazuje u novim inventurama ali ostaje u historijskim; validacija odbija nevalidne vrijednosti cijena/zapremina.

**Potrebna poslovna odobrenja.** Tačna pravila osnovice cijene za pakovanja/zapremine/doze (vidi `docs/analiza.md` §10.2); da li su kategorije fiksne ili korisnički definisane.

**Funkcionalnosti izvan opsega.** Skeniranje barkoda (izvan MVP-a — vidi §8 ovog dokumenta).

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 05 — Inventory Workflow & Business Logic

**Cilj.** Implementirati ispravnu, revizibilnu poslovnu logiku inventure: ulaz robe, otpis, obračun potrošnje i procijenjenog prometa, uz historijski snapshot cijena.

**Opseg.** `app/Actions/Inventory/*`, Draft/Final statusi, obračun razlike, historijski snapshot, kontrolisane korekcije.

**Preduslovi.** Phase 01 (tenant/autorizacija), Phase 04 (stabilan katalog artikala sa ispravnom osnovicom cijene). Ovo je faza koja adresira najveći broj P0 nalaza iz audita (F-01, F-02, F-03, F-05, F-09, F-10, F-17).

**Predložene podfaze.**
- Detaljna poslovna specifikacija obračuna (preduslov za implementaciju — vidi VAŽNO ispod).
- Početno i prethodno stanje inventure.
- Ulaz robe (trenutno ne postoji — F-12).
- Otpis i druge korekcije.
- Draft inventura (F-11 — trenutno nema statusa).
- Unos količina i zapremina (sa preciznošću iz Phase 04).
- Obračun potrošnje (ispravka F-02 — svako smanjenje zaliha pogrešno se tretira kao prodaja).
- Obračun procijenjenog prometa (jasno odvojen od stvarno ostvarenog prometa — vidi `PROJECT_SPECIFICATION.md` §9).
- Finalizacija inventure (Final status, zaključavanje).
- Historijski snapshot artikala i cijena u trenutku inventure (ispravka F-03).
- Evidencija autora i vremena kreiranja/završetka.
- Kontrolisane korekcije već završenih inventura (umjesto proizvoljne izmjene).
- Transakcije i idempotentnost spremanja (ispravka F-05).
- Testiranje poslovnih scenarija.

**VAŽNO.** Tačne formule, pravila otpisa, ulaza robe, korekcija i finansijskih rezultata **moraju biti zasebno odobrene prije implementacije** — ovo nije samo implementacijski detalj nego poslovna odluka (otvorena pitanja #4, #5, #6 u specifikaciji). **Ne izjednačavati automatski obračunatu potrošnju sa stvarnom prodajom ili manjkom** — ovo je eksplicitno pravilo iz `PROJECT_SPECIFICATION.md` §9 i mora ostati vidljivo kroz cijelu implementaciju (npr. jasna oznaka "procijenjeno" u UI-ju).

**Očekivani rezultat.** Inventura se može kreirati, popuniti, finalizovati i korigovati na način koji je finansijski konzistentan, revizibilan i otporan na promjene cijena/artikala nakon finalizacije.

**Kriteriji prihvatanja.** Svaka finalizovana inventura čuva snapshot cijena iz trenutka finalizacije; razlika između dvije inventure je matematički tačna i jasno označena kao procjena; spremanje je transakciono (sve ili ništa); korekcija završene inventure ostavlja trag (ko, kada, šta je promijenjeno).

**Potrebna poslovna odobrenja.** Kompletna metodologija obračuna (pitanje #4), proces ulaza robe i otpisa (pitanje #5), pravila korekcije završenih inventura (pitanje #6) — sve prije pisanja koda, ne tokom.

**Funkcionalnosti izvan opsega.** Napredna poslovna analitika i predikcije (izvan MVP-a).

**Trenutni status.** Planirano. Nije započeto. Poslovna metodologija (preduslov) još nije odobrena.

---

## PHASE 06 — Dashboard & Reporting

**Cilj.** Pružiti vlasniku i konobaru tačne, po ulozi prilagođene preglede poslovnih rezultata i historije, uz mogućnost PDF izvještaja.

**Opseg.** Dashboard komponente, historija inventura, detalji, finansijski prikazi, PDF generisanje, optimizacija upita.

**Preduslovi.** Phase 05 završen (ispravna poslovna logika mora postojati prije nego što se gradi izvještavanje na njoj — izvještaj izgrađen na pogrešnoj logici je gori od nepostojećeg).

**Predložene podfaze.**
- Dashboard vlasnika (puni finansijski pregled, vrijednost zaliha).
- Dashboard konobara (operativni prikaz bez nabavnih podataka, u skladu sa Phase 01.5 projekcijom).
- Historija inventura (ispravka F-10, F-15 — prva inventura i N+1 u historiji).
- Detalji inventure (sa historijskim snapshot cijenama iz Phase 05).
- Operativni finansijski rezultati po inventuri (dostupni i konobaru prema `PROJECT_SPECIFICATION.md` §4.4).
- Nabavna vrijednost zaliha — dostupna isključivo vlasniku.
- Pregledi po periodima.
- PDF izvještaji.
- Optimizacija upita (ispravka F-15 N+1 problema).
- Testiranje.

**Očekivani rezultat.** Vlasnik i konobar imaju jasan, brz i tačan uvid u poslovne rezultate u granicama svoje uloge.

**Kriteriji prihvatanja.** Konobar nikad ne vidi nabavne podatke ni u dashboardu ni u izvještajima; prva inventura prikazuje ispravnu (ne nultu) vrijednost; upiti nemaju N+1 probleme; PDF izvještaj je čitljiv i tačan.

**Potrebna poslovna odobrenja.** Format i sadržaj PDF izvještaja (pitanje #7); koji periodi su podrazumijevani (dnevno/sedmično/mjesečno).

**Funkcionalnosti izvan opsega.** Napredna poslovna analitika (trendovi, predikcije — izvan MVP-a).

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 07 — Subscription Management

**Cilj.** Omogućiti Super Adminu da upravlja pretplatama po objektu uz ručnu evidenciju uplata, bez automatske online naplate.

**Opseg.** Model pretplate, ručna evidencija uplata, aktivacija/produženje, kontrola pristupa po statusu pretplate.

**Preduslovi.** Phase 02 (Super Admin panel) mora postojati kao mjesto gdje se pretplate upravljaju.

**Predložene podfaze.**
- Pretplata po objektu (jedna pretplata = jedan objekat, prema `PROJECT_SPECIFICATION.md` §7.1).
- Ručna evidencija uplata.
- Aktivacija i produženje pretplate.
- Status i datum isteka.
- Kontrola pristupa prema statusu (šta se dešava kad pretplata istekne).
- Pregled pretplate za vlasnika (status, datum isteka).
- Obavijesti o skorom isteku.
- Testiranje.

**Očekivani rezultat.** Super Admin ručno evidentira uplate i produžava pretplate; vlasnik vidi status svoje pretplate; istek pretplate ne briše podatke, samo (prema odobrenom pravilu) ograničava dalje poslovne izmjene.

**Kriteriji prihvatanja.** Istek pretplate nikad ne pokreće brisanje podataka (već usvojeno u `PROJECT_SPECIFICATION.md` §7.1); ponašanje nakon isteka tačno odgovara odobrenom pravilu, ne pretpostavci.

**Potrebna poslovna odobrenja.** Konačna cijena pretplate (pitanje #1); ograničenja broja zaposlenika/artikala/inventura (pitanje #2); tačan režim pristupa nakon isteka (pitanje #3) — sve iz `PROJECT_SPECIFICATION.md` §7.3, trenutno samo predloženo, ne usvojeno.

**Funkcionalnosti izvan opsega.** Automatsko online plaćanje (izvan MVP-a — vidi §8 ovog dokumenta).

**Trenutni status.** Planirano. Nije započeto. Cijena i pravila nakon isteka su otvorena poslovna pitanja — moraju se riješiti prije implementacije kontrole pristupa.

---

## PHASE 08 — UX, Mobile & Landing Page

**Cilj.** Dovesti korisničko iskustvo (posebno mobilni unos inventure) i javnu prezentaciju aplikacije na nivo spreman za stvarne korisnike.

**Opseg.** UI audit i standardizacija, mobilni inventurni tok, landing page, kontakt forma, pravni dokumenti.

**Preduslovi.** Phase 03–06 završene (da bi se radio UX audit nad stabilnim, funkcionalno kompletnim ekranima, a ne nad ekranima koji će se značajno mijenjati).

**Predložene podfaze.**
- Audit korisničkog sučelja (nadovezuje se na `docs/analiza.md` §18).
- Standardizacija komponenti.
- Mobile-first inventurni proces (prioritet — inventura se radi na terenu).
- Optimizacija brzine unosa.
- Loading, empty i error stanja (ispravka nalaza iz audita §18.7).
- Onboarding i upute za nove korisnike.
- Landing page (kontrolisana registracija prema `PROJECT_SPECIFICATION.md` §5, bez linka na javnu registraciju).
- Kontakt forma (prvi korak kontrolisane aktivacije klijenta).
- SEO osnove.
- Privatnost i uslovi korištenja.
- Ručno UX testiranje (desktop + mobilni, sve tri uloge).

**Očekivani rezultat.** Aplikacija je brza i jasna za upotrebu na mobilnom uređaju tokom stvarne inventure; landing page generiše kvalifikovane upite kroz kontakt formu.

**Kriteriji prihvatanja.** Inventura se može kompletno unijeti na mobilnom uređaju bez frustracije (ručno verifikovano); landing page nema nijedan link ka javnoj registraciji; postoje privatnost i uslovi korištenja.

**Potrebna poslovna odobrenja.** Sadržaj i ton landing page teksta; pravni tekst privatnosti/uslova (po potrebi uz pravni savjet van ovog projekta).

**Funkcionalnosti izvan opsega.** Javna samostalna registracija (kontakt forma ostaje jedini javni ulaz).

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 09 — Quality Assurance & Security Audit

**Cilj.** Potvrditi da je cijela aplikacija (sve prethodne faze zajedno) sigurna, ispravna i spremna za produkciju prije pilot lansiranja.

**Opseg.** Regresija, MySQL integracijski testovi, sigurnosni i dependency audit, performanse, backup/restore, end-to-end testiranje.

**Preduslovi.** Phase 01–08 završene. Ovo je kontrolna tačka prije Phase 10, ne mjesto za novu funkcionalnost.

**Predložene podfaze.**
- Regresijski testovi cijele aplikacije.
- MySQL integracijski testovi (na odobrenoj zasebnoj test bazi, nikad na `inventura`).
- Konkurentni upisi (poznat otvoren rizik iz Phase 01.5/01.6 — konkurentno spremanje inventure).
- Tenant izolacija (ponovna, cjelovita provjera).
- Sigurnosni audit (ponovni pregled nakon audit nalaza iz `docs/analiza.md` §15).
- Audit dependencies (Composer/NPM poznate ranjivosti).
- Performanse i optimizacija.
- Backup i restore (potvrda procedure, ne samo postojanje).
- End-to-end testiranje (sve tri uloge, kompletni tokovi).
- Production readiness kontrolna lista (`docs/analiza.md` §20.1 kao polazna tačka).

**Očekivani rezultat.** Dokumentovana potvrda da aplikacija zadovoljava sigurnosne, funkcionalne i performansne kriterije za stvarne korisnike i stvarni novac.

**Kriteriji prihvatanja.** Nema otvorenih P0 sigurnosnih nalaza; backup/restore procedura je testirana, ne samo opisana; konkurentno spremanje je ili riješeno ili eksplicitno prihvaćeno kao poznat rizik uz plan.

**Potrebna poslovna odobrenja.** Prihvatanje preostalog rizika (ako bilo šta ostane neriješeno prije pilot lansiranja, mora biti eksplicitno prihvaćeno, ne prećutano).

**Funkcionalnosti izvan opsega.** Nova poslovna funkcionalnost — ovo je isključivo verifikaciona faza.

**Trenutni status.** Planirano. Nije započeto.

---

## PHASE 10 — Production & Pilot Launch

**Cilj.** Pokrenuti aplikaciju u produkcijskom okruženju sa stvarnim pilot klijentima i stići do komercijalnog izdanja v1.0.

**Opseg.** Produkcijska infrastruktura, deployment, monitoring, pilot program, komercijalno izdanje.

**Preduslovi.** Phase 09 završen bez otvorenih P0 nalaza.

**Predložene podfaze.**
- Produkcijsko okruženje (hosting, domena).
- Deployment proces.
- Produkcijska konfiguracija (`.env`, cache, optimizacije).
- SSL, email, scheduler i queue konfiguracija.
- Automatski backup.
- Monitoring i error logging.
- Produkcijski Super Admin nalog.
- Pilot korisnici (prvi stvarni klijenti).
- Prikupljanje povratnih informacija.
- Korekcije na osnovu pilot iskustva.
- Komercijalno izdanje v1.0.

**Očekivani rezultat.** Aplikacija radi u produkciji sa stvarnim klijentima, uz monitoring i backup, i dostiže status komercijalno dostupnog proizvoda.

**Kriteriji prihvatanja.** Produkcijsko okruženje je stabilno; automatski backup je potvrđeno funkcionalan; barem jedan pilot klijent uspješno koristi aplikaciju kroz najmanje jedan pun inventurni ciklus; v1.0 je označeno tek nakon toga.

**Potrebna poslovna odobrenja.** Izbor pilot klijenata; tačan datum/kriterij za proglašenje v1.0; budžet za produkcijsku infrastrukturu.

**Funkcionalnosti izvan opsega.** Sve iz §8 ovog dokumenta (izvan MVP opsega) — pilot ne čeka te funkcionalnosti.

**Trenutni status.** Planirano. Nije započeto.

---

## Napomena o redoslijedu

Faze su poredane po zavisnosti, ne nužno po tome da će svaka biti u potpunosti završena prije početka sljedeće. Manja preklapanja su moguća (npr. dio Phase 08 UX rada može početi dok se Phase 05/06 još dovršavaju), ali svako takvo preklapanje zahtijeva eksplicitnu odluku, ne podrazumijevano paralelno izvršavanje.
