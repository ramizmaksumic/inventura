# Inventura App – Project Specification

| Podatak | Vrijednost |
|---|---|
| Verzija | 0.1.0 |
| Datum | 25.12.2026. |
| Status | MVP – aktivni razvoj |

Dokument definiše ciljno ponašanje MVP-a. Stanje postojeće implementacije opisano je u [tehničkom i funkcionalnom auditu](analiza.md).

**Povezani dokumenti.** Ovaj dokument je izvor poslovnih pravila. Redoslijed i opseg razvojnih faza definiše [PROJECT_ROADMAP.md](PROJECT_ROADMAP.md) (kompletan plan do v1.0, poglavlje 11 ovog dokumenta daje samo kratak pregled). Stvarno trenutno stanje projekta definiše [PROJECT_STATUS.md](PROJECT_STATUS.md). Usvojene i otvorene poslovne/tehničke odluke evidentira [DECISION_LOG.md](DECISION_LOG.md). Zajednička pravila rada za AI agente definiše [AGENTS.md](../AGENTS.md).

| Oznaka | Značenje |
|---|---|
| Usvojeno | Odluka koja usmjerava razvoj MVP-a. Važi za zahtjeve koji nisu označeni kao prijedlog ili otvoreno pitanje. |
| Predloženo | Pravilo koje zahtijeva potvrdu prije usvajanja. |
| Otvoreno | Odluka koju tek treba donijeti. Otvorena pitanja objedinjena su u poglavlju 14. |

## 1. Vizija i cilj projekta

Inventura App je SaaS aplikacija za ugostiteljske objekte, prvenstveno kafiće i barove. Cilj je digitalizovati i pojednostaviti inventuru, evidenciju potrošnje artikala i obračun procijenjenog pazara. Aplikacija treba pratiti postojeću poslovnu praksu objekata i izbjegavati nepotrebno složene postupke.

Prioriteti su jednostavno korištenje, brz unos inventure, pouzdani finansijski obračuni, transparentnost i odgovornost zaposlenika, sigurnost i izolacija podataka te prilagođenost mobilnim uređajima.

## 2. Tehnološka arhitektura

Zadržava se postojeći tehnološki stack. Ne planiraju se nepotrebne migracije na druge frameworke.

| Oblast | Tehnologije |
|---|---|
| Aplikacijski framework | Laravel 12 |
| Korisnički računi, autentifikacija i timovi | Laravel Jetstream, Laravel Fortify |
| Interaktivne komponente | Livewire 3, Alpine.js |
| Stilovi | Tailwind CSS |
| Baza podataka | MySQL |
| Priprema frontend resursa | Vite |

## 3. Multi-tenant arhitektura

**Usvojeno. Jedan Jetstream Team predstavlja jedan ugostiteljski objekat i jednu pretplatničku jedinicu.**

- Vlasnički nalog može imati samo jedan objekat. Svaki objekat ima jednog vlasnika.
- Objekat može imati više zaposlenika. Svaki zaposlenik pripada samo jednom objektu.
- Podaci različitih objekata moraju biti strogo izolovani.
- Vlasnik i konobar nakon prijave automatski ulaze u svoj objekat. Ne mogu samostalno kreirati dodatne objekte.
- Korisničko sučelje koristi naziv **Objekat** umjesto **Team**. Prekidač za promjenu tima (Team Switcher) nije potreban.
- Backend mora provoditi sva ograničenja nezavisno od prikaza u korisničkom sučelju.

Postojeća arhitektura Jetstream Teams ostaje u upotrebi. Interni nazivi modela i tabela zadržavaju se gdje je to opravdano.

## 4. Korisničke uloge

### 4.1. Super Admin

Super Admin administrira SaaS platformu. Kreira objekte i vlasničke račune, aktivira i deaktivira objekte, upravlja pretplatama, evidentira uplate, pregleda korisnike platforme i upravlja statusom njihovih računa.

Super Admin nije obični član objekta. Administratorska uloga ne daje automatski pristup poslovnim podacima klijenata. Pravila takvog pristupa ostaju otvorena.

### 4.2. Vlasnik

Vlasnik upravlja vlastitim objektom, zaposlenicima, artiklima te nabavnim i prodajnim cijenama. Kreira i završava inventure, pregleda sve inventure objekta, finansijske rezultate, vrijednost zaliha, poslovnu analitiku i status pretplate. Napredna poslovna analitika je izvan MVP-a.

### 4.3. Konobar

Konobar pregleda artikle i prodajne cijene, kreira inventuru, unosi trenutno stanje i završava inventuru. Može pregledati finansijski rezultat inventure i historiju inventura vlastitog objekta.

Nema pristup nabavnim cijenama ni dugoročnoj poslovnoj finansijskoj analitici. Ne može kreirati ni mijenjati artikle, upravljati zaposlenicima ili pretplatom, kreirati dodatne objekte niti pristupati drugim objektima.

### 4.4. Tabela korisničkih ovlaštenja

Ovlaštenja vlasnika i konobara važe isključivo u njihovom objektu. Oznaka **Zasebno** znači da Super Admin nema automatski pristup i da pravilo zahtijeva posebnu odluku. Crtica označava da ovlaštenje nije dodijeljeno ovom specifikacijom.

| Operacija | Super Admin | Vlasnik | Konobar |
|---|---|---|---|
| Kreiranje objekata i vlasničkih računa | Da | Ne | Ne |
| Aktivacija i deaktivacija objekata | Da | Ne | Ne |
| Pregled korisnika platforme i upravljanje statusom računa | Da | Ne | Ne |
| Upravljanje pretplatama i evidencija uplata | Da | Ne | Ne |
| Pregled statusa pretplate objekta | Da | Da | — |
| Upravljanje postavkama vlastitog objekta | — | Da | Ne |
| Kreiranje i upravljanje zaposlenicima objekta | — | Da | Ne |
| Pregled artikala i prodajnih cijena | Zasebno | Da | Da |
| Kreiranje, izmjena i arhiviranje artikala | — | Da | Ne |
| Upravljanje nabavnim i prodajnim cijenama | — | Da | Ne |
| Pregled nabavnih cijena | Zasebno | Da | Ne |
| Kreiranje inventure, unos stanja i završavanje | — | Da | Da |
| Pregled historije inventura | Zasebno | Da | Da |
| Pregled finansijskog rezultata inventure | Zasebno | Da | Da |
| Pregled vrijednosti zaliha | Zasebno | Da | — |
| Pregled dugoročne finansijske analitike | Zasebno | Da | Ne |

## 5. Registracija i aktivacija klijenata

MVP koristi kontrolisanu registraciju. Javna registracija vlasnika nije dostupna.

1. Potencijalni klijent posjećuje landing page.
2. Klijent šalje upit putem kontakt forme.
3. Administrator kontaktira klijenta.
4. Klijent izvršava uplatu.
5. Super Admin kreira objekat i vlasnički račun.
6. Super Admin aktivira pretplatu.
7. Vlasnik dobija početne pristupne podatke.
8. Vlasnik pri prvoj prijavi obavezno mijenja privremenu lozinku.
9. Vlasnik unosi artikle i kreira račune zaposlenika.

Način dostave pristupnih podataka ostaje otvoren. Arhitektura treba omogućiti kasnije uvođenje samostalne registracije i automatizovane naplate.

## 6. Upravljanje zaposlenicima

Vlasnik direktno kreira zaseban korisnički račun za svakog zaposlenika. Unosi ime i prezime, email adresu, privremenu lozinku i korisničku ulogu.

- U MVP-u se za registraciju zaposlenika ne koriste email pozivnice.
- Aplikacija automatski dodjeljuje zaposlenika objektu vlasnika.
- Zaposlenik mora promijeniti privremenu lozinku pri prvoj prijavi.
- Vlasnik može resetovati pristup, deaktivirati račun i ponovo ga aktivirati.
- Deaktivacija mora onemogućiti daljnji pristup aplikaciji i sačuvati historijske inventure zaposlenika.
- Lozinke se ne smiju čuvati niti naknadno prikazivati u čitljivom obliku.

### 6.1. Status vlasnika i objekta

Status korisničkog računa odvojen je od statusa objekta i pretplate. Deaktivacija vlasničkog računa onemogućava rad tog vlasnika, uključujući dodjelu zaposlenika. Aktivni zaposlenici zadržavaju pristup ako objekat ima postojećeg vlasnika bez dodatnih objekata, konfliktnih članstava i globalne administratorske oznake. Pravila statusa objekta i pretplate uvode se kasnije.

## 7. Poslovni model i pretplate

### 7.1. Usvojeno

Svaki objekat ima jednu pretplatu. Super Admin ručno evidentira uplate, aktivira i produžava pretplatu. MVP ne uključuje integraciju s platnim servisom. Istek pretplate ne pokreće automatsko brisanje podataka.

### 7.2. Predloženo — potrebna potvrda

- Neograničen broj zaposlenika po objektu.
- Neograničen broj artikala i inventura po objektu.
- Nakon isteka pretplate dozvoliti pregled historijskih podataka, a onemogućiti poslovne izmjene i kreiranje novih inventura.

### 7.3. Otvoreno

Konačna cijena pretplate još nije definisana. Ograničenja i režim pristupa nakon isteka čekaju potvrdu.

## 8. Struktura aplikacije

| Dio aplikacije | Stranice i funkcionalnosti |
|---|---|
| Javni dio | Landing page, prezentacija aplikacije, funkcionalnosti, cijena, kontakt forma, prijava |
| Super Admin panel | Dashboard, objekti, korisnici, pretplate, evidencija uplata, upiti |
| Korisnički panel | Dashboard, artikli, nova inventura, historija inventura, izvještaji, zaposlenici, postavke objekta, korisnički profil |

Korisnička uloga određuje vidljivost i pravo pristupa pojedinim funkcionalnostima. Backend provjerava ovlaštenja i kada korisnik pristupa direktno.

## 9. Integritet poslovnih podataka

- Sačuvati historijske inventure čak i nakon brisanja korisnika ili artikla.
- Evidentirati ko je kreirao i ko je završio inventuru, kao i vrijeme oba događaja.
- Promjena cijene artikla ne smije retroaktivno mijenjati historijske finansijske rezultate.
- Završene inventure ne smiju se proizvoljno mijenjati.
- Finansijski obračuni moraju biti konzistentni i provjerljivi.

**Razlika između dvije inventure ne predstavlja automatski ostvareni promet ili manjak.** Procijenjeni pazar treba razlikovati od ostvarenog prometa.

Precizna pravila obračuna inventure, ulaza robe, otpisa, potrošnje, pazara i korekcija bit će definisana u posebnoj razvojnoj fazi.

## 10. Sigurnosni zahtjevi

- Strogo izolovati podatke objekata i pri svakom pristupu provjeriti pripadnost podataka i korisnikova ovlaštenja za objekat.
- Na serveru autorizovati sve poslovne operacije, uključujući direktne URL-ove i Livewire zahtjeve.
- Zasebno autorizovati funkcionalnosti Super Admina.
- Validirati korisničke unose i sigurno upravljati lozinkama.
- Automatizovanim testovima provjeravati izolaciju podataka i korisnička ovlaštenja.
- Očuvati historijske poslovne podatke u skladu s poglavljem 9.

## 11. Razvojne faze

| Faza | Naziv | Status |
|---|---|---|
| Phase 00 | Technical Audit & Local Environment | Završeno |
| Phase 01 | Tenant Architecture & User Roles | U toku |
| Phase 02 | Super Admin & Client Activation | Planirano |
| Phase 03 | Employee Management | Planirano |
| Phase 04 | Product Management | Planirano |
| Phase 05 | Inventory Workflow & Business Logic | Planirano |
| Phase 06 | Dashboard & Financial Reports | Planirano |
| Phase 07 | Subscription Management | Planirano |
| Phase 08 | UX, Responsive Design & Landing Page | Planirano |
| Phase 09 | Security & Functional Verification | Planirano |
| Phase 10 | Production Deployment & Pilot Clients | Planirano |

Sigurnosne i funkcionalne testove provoditi tokom svake razvojne faze.

## 12. Izvan trenutnog MVP opsega

- Automatska online naplata.
- Javna samostalna registracija vlasnika.
- Upravljanje većim brojem objekata kroz jedan vlasnički račun.
- POS integracije.
- Napredna poslovna analitika.
- AI funkcionalnosti.
- Skeniranje barkodova.
- Napredne integracije i API za treće strane.

Nijedna od ovih funkcionalnosti nije automatski odobrena za implementaciju time što je ovdje spomenuta — svaka zahtijeva zaseban implementacijski plan i poslovno odobrenje kada/ako bude aktuelna.

## 13. Standard razvoja

Za svaku razvojnu fazu primjenjuje se sljedeći redoslijed rada.

1. Analizirati postojeću implementaciju.
2. Definisati precizan opseg izmjena.
3. Sačuvati postojeće podatke.
4. Implementirati funkcionalnost.
5. Napisati i izvršiti relevantne testove.
6. Dokumentovati izvršene izmjene.
7. Izvršiti ručnu funkcionalnu provjeru.
8. Nakon odobrenja pripremiti zaseban Git commit.

**Destruktivne migracije ne izvršavati bez eksplicitnog odobrenja.**

## 14. Otvorena poslovna pitanja

| Br. | Pitanje za odluku |
|---|---|
| 1 | Kolika je konačna cijena pretplate po objektu? |
| 2 | Da li će broj zaposlenika, artikala i inventura biti neograničen ili će postojati ograničenja? |
| 3 | Koji pristup ostaje dostupan nakon isteka pretplate? |
| 4 | Kojom metodologijom obračunavati potrošnju, procijenjeni pazar i ostale finansijske rezultate? |
| 5 | Kako evidentirati ulaz robe i otpis i kako ih uključiti u obračun? |
| 6 | Kako provoditi korekcije zaključenih inventura? |
| 7 | Koji format koristiti za finansijske izvještaje? |
| 8 | Pod kojim uslovima Super Admin može pristupiti poslovnim podacima klijenata? |
| 9 | Kako dostavljati početne pristupne podatke? |
| 10 | Kako postojeće korisnike i timove uskladiti s novim poslovnim pravilima uz očuvanje podataka? |

## Change Log

| Verzija | Datum | Izmjena |
|---|---|---|
| 0.1.0 | 25.12.2026. | Početna specifikacija MVP-a. Definisani su opseg, arhitektura, uloge, poslovni procesi, razvojne faze i otvorena pitanja. |
| 0.1.0 | 25.12.2026. | Phase 01.3 – Razdvojeni status vlasničkog računa i pristup aktivnih zaposlenika. |
