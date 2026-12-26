# AGENTS.md — Zajednička pravila rada za AI agente

Ovaj dokument definiše obavezna pravila rada za sve AI coding agente (Codex, Claude Code i druge) koji učestvuju u razvoju Inventura App-a. Cilj je omogućiti kontinuitet razvoja između različitih agenata i sesija, bez oslanjanja na historiju pojedinačnog razgovora.

Ovaj dokument je zajednička osnova. Alat-specifične instrukcije (npr. za Claude Code) nalaze se u zasebnim fajlovima koji referenciraju ovaj dokument i ne smiju duplicirati njegov sadržaj.

## 1. Dokumenti koje treba pročitati prije rada

Prije bilo kakve implementacije, agent mora pročitati:

1. `docs/PROJECT_SPECIFICATION.md` — izvor poslovnih pravila.
2. `docs/PROJECT_ROADMAP.md` — redoslijed i opseg razvojnih faza.
3. `docs/PROJECT_STATUS.md` — trenutno stanje projekta.
4. `docs/DECISION_LOG.md` — usvojene poslovne i tehničke odluke.
5. Relevantne dokumente iz `docs/phases/` (implementacijski planovi i verifikacijski izvještaji) za fazu na kojoj se radi.

Dokumentacija je izvor konteksta, ne zamjena za stvarni kod. Agent mora provjeriti stvarni kod i rezultate testova prije nego što povjeruje da je nešto implementirano onako kako dokument opisuje.

## 2. Hijerarhija izvora istine

- **PROJECT_SPECIFICATION.md** je izvor poslovnih pravila (šta aplikacija treba raditi).
- **PROJECT_ROADMAP.md** definiše redoslijed razvoja (kojim redom se gradi).
- **PROJECT_STATUS.md** definiše trenutno stvarno stanje (šta je zaista gotovo).
- **DECISION_LOG.md** evidentira usvojene odluke (zašto je nešto odlučeno tako kako jeste).
- Verifikacijski izvještaji u `docs/phases/` dokumentuju izvršeni rad po podfazama.

U slučaju konflikta između dokumentacije i stvarnog koda ili ponašanja aplikacije, agent mora **prijaviti konflikt vlasniku projekta prije nastavka implementacije**, a ne samostalno odlučiti koji izvor vrijedi.

## 3. Opseg rada

- Raditi isključivo na fazi/podfazi koja je eksplicitno odobrena za trenutnu sesiju.
- Ne implementirati buduće faze ili podfaze samoinicijativno, čak i ako djeluju kao logičan sljedeći korak.
- Ne donositi nova poslovna pravila bez odobrenja vlasnika projekta. Otvorena poslovna pitanja (vidi `PROJECT_SPECIFICATION.md` §14 i `DECISION_LOG.md`) ostaju otvorena dok se eksplicitno ne odluče.
- Ne uvoditi nove dependencies (Composer/NPM pakete) bez jasnog opravdanja i eksplicitnog odobrenja.
- Ne mijenjati fajlove u `vendor/`.

## 4. Zaštita podataka, tajni i okruženja

- Ne prikazivati pristupne podatke, lozinke, tokene niti druge tajne u odgovorima, komentarima ili dokumentaciji.
- Ne mijenjati originalni `.env` bez eksplicitnog odobrenja.
- Ne izvršavati destruktivne operacije nad bazom podataka (brisanje, masovne izmjene, DROP) bez eksplicitnog odobrenja za tačno tu operaciju.
- Ne izvršavati MySQL migracije nad razvojnom ili produkcijskom bazom bez eksplicitnog odobrenja za tačno tu migraciju.
- Ne koristiti razvojnu ili produkcijsku bazu za automatizovane testove.
- Poštovati postojeću SQLite izolaciju automatizovanih testova (`:memory:`, `phpunit.xml`, `tests/TestCase.php`) — ovaj mehanizam se ne smije slabiti ili zaobilaziti.
- MySQL-specifične testove (FK ponašanje, UNIQUE konflikti, konkurentnost) izvršavati isključivo na zasebnoj, eksplicitno odobrenoj potrošnoj test bazi — nikad na stvarnoj `inventura` bazi ili bilo kojoj njenoj kopiji namijenjenoj poređenju/backupu.

## 5. Poslovna i sigurnosna pravila

- Tenant izolacija je obavezna — podaci različitih objekata (teams) moraju ostati strogo odvojeni u svakom upitu, prikazu i akciji.
- Serverska autorizacija je obavezna za sve poslovne operacije, uključujući direktne URL-ove i Livewire pozive — provjera na frontend/Blade nivou nije dovoljna.
- Historijski poslovni podaci (inventure, stavke, cijene u vrijeme transakcije) moraju biti očuvani — brisanje korisnika, artikla ili objekta ne smije ukloniti historijske zapise.
- Ne mijenjati finansijske formule (obračun potrošnje, procijenjenog prometa, manjka/viška) bez posebnog poslovnog odobrenja — ove formule nisu još konačno usvojene (vidi `PROJECT_SPECIFICATION.md` §9, §14 i `docs/analiza.md`).
- Ne izjednačavati automatsku promjenu zaliha (razliku između dvije inventure) sa stvarnom prodajom ili manjkom dok metodologija obračuna nije posebno odobrena.

## 6. Testovi i kvalitet

- Ne uklanjati testove radi prolaska testnog paketa. Ako test više nema smisla zbog namjerne promjene ponašanja, zamijeniti ga ekvivalentnim ili jačim dokazom i to eksplicitno dokumentovati.
- Ne preskakati niti markirati kao "skipped" neuspjele sigurnosne testove radi zelenog izvještaja.

## 7. Git

- Ne izvršavati Git commit ili push bez eksplicitnog odobrenja vlasnika projekta za taj konkretan commit/push.
- Ne poništavati postojeće korisničke izmjene (git reset --hard, checkout koji briše izmjene, force push) bez eksplicitnog odobrenja.

## 8. Standardni workflow svake faze/podfaze

1. Analiza postojećeg stanja (kod, podaci, dokumentacija).
2. Izrada implementacijskog plana za tu fazu/podfazu.
3. Odobrenje vlasnika projekta prije bilo kakve izmjene koda, baze ili konfiguracije.
4. Implementacija u odobrenom opsegu.
5. Automatizovani testovi (SQLite za standardne testove, odobrena zasebna MySQL baza samo gdje je nužno).
6. Ručna verifikacija gdje je primjenjivo (UI, tok kroz browser, ponašanje sa stvarnim/sintetičkim podacima).
7. Verifikacijski izvještaj u `docs/phases/` koji dokumentuje šta je urađeno, testirano i provjereno, te šta je odgođeno.
8. Ažuriranje `docs/PROJECT_STATUS.md` da odražava stvarno novo stanje.
9. Evidentiranje svake nove odobrene odluke u `docs/DECISION_LOG.md`.
10. Git commit tek nakon odobrenja (korak 7 iz Git pravila).

Ovaj redoslijed se ne smije skraćivati ni preskakati, čak ni za male izmjene, osim ako vlasnik projekta eksplicitno kaže drugačije za tu konkretnu sesiju.
