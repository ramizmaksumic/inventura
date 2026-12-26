# Inventura App – Phase 01.3 – Disable Legacy Jetstream Flows

**25.12.2026.** Implementacija i automatizovana provjera završene su u izolovanom SQLite okruženju.

Polazište su [specifikacija](../PROJECT_SPECIFICATION.md), [plan](PHASE_01_IMPLEMENTATION_PLAN.md), [naslijeđeni podaci](PHASE_01_LEGACY_DATA_REPORT.md) te provjere [01.1](PHASE_01_1_VERIFICATION.md) i [01.2](PHASE_01_2_VERIFICATION.md).

## 1. Status računa i objekta

Odluka iz poglavlja 6.1 specifikacije zamjenjuje strožu pretpostavku iz 01.2. Deaktivacija vlasnika ne deaktivira objekat. Aktivni Employee zadržava kontekst ako vlasnik postoji, posjeduje samo taj objekat, nema konfliktno članstvo i nije Super Admin. Deaktivirani zaposlenik i dalje nema kontekst.

ResolveTenant provjerava strukturu vlasništva odvojeno od aktivnosti zaposlenika. ValidateAssignment kod nove dodjele zaposlenika posebno provjerava aktivnost zaključanog vlasničkog reda. Generičko dodavanje je svakako zabranjeno. Status objekta, pretplata i kontrolisano kreiranje zaposlenika nisu implementirani.

Uski web middleware RejectInactiveAccount odbija zahtjev sa 403 kad autentificirani račun ima eksplicitno is_active=false, osim javne početne stranice i odjave. Ne provjerava TenantContext i ne mijenja odredište prijave. Potpuna kontrola prijave, opoziv sesija, API tokeni i obavezna promjena lozinke ostaju za 01.4.

## 2. Rute i zaštita na serveru

| Površina | Rezultat |
|---|---|
| GET i POST /register | Fortify registracija isključena, obje rute vraćaju 404. CreateNewUser i vezani ugovor odbijaju poziv prije kreiranja korisnika ili ličnog tima. |
| GET /teams/create, GET /teams/{team}, PUT /current-team | Jetstream::ignoreRoutes() sprečava automatsku registraciju. Nema birača ni alternativnog switchTeam upisa. |
| GET /team-invitations/{invitation} | Potpisani URL više nema rutu. Direktni poziv kontrolera za prihvat završava odbijanjem dodavanja prije brisanja pozivnice. |
| GET /user/profile | Eksplicitno vraćena profile.show sa auth i Jetstream auth_session. |
| Fortify i poslovne rute | Sačuvani login, logout, reset, potvrda i promjena lozinke, 2FA, ograničenje pokušaja, dashboard i poslovne rute. Odredište prijave ostaje /dashboard. |

TeamPolicy odbija generičko kreiranje, upravljanje članstvom i ulogama te brisanje. Vlasnička izmjena provjerava svježu dodjelu i ID objekta. Jetstream UpdateTeamMemberRole koristi tu politiku. CreateTeam, AddTeamMember, InviteTeamMember, RemoveTeamMember, DeleteTeam i DeleteUser odmah prijavljuju zabranu. Tako su pokriveni i samostalni izlazak i direktni pozivi prije odvajanja veza. SwitchTeam vraća false. CurrentTeam čita postojeći pokazivač bez automatskog odabira i upisa ličnog tima.

Isključeni su invitations i accountDeletion. Livewire provjere na mount i hydrate zaustavljaju generičke komponente kreiranja, članstva, brisanja objekta i brisanja računa, uključujući prethodno izdano stanje. Time je pokriveno i otkazivanje pozivnice bez poziva Jetstream akcije. Modeli odbijaju brisanje kroz Eloquent događaj, a Team odbija purge i removeUser prije promjene veza.

## 3. Navigacija i landing

Desktop i mobilna navigacija više ne nude Team Switcher, Create Team ni generičke postavke. Na profilu su zadržani podaci računa, lozinka, 2FA, sesije i ovlaštena forma „Naziv objekta“. Preimenovanje provjerava ovlaštenje pri prikazu, obnovi Livewire stanja i akciji. Poslovni meni vodi na profil i zadržava odjavu.

Uklonjeni su pozivi route('register') iz predložaka. Dupli CTA linkovi su uklonjeni, preostali vode na prijavu. Uklonjeno je prazno dugme Kontakt i prilagođen tekst o početku rada. Nema nove forme ni redizajna. Stari nedostupni predlošci za registraciju, pozivnicu, birač i generičke stranice timova prekidaju prikaz sa 404.

## 4. Fajlovi ove faze

**Kreirani**

- `app/Http/Middleware/RejectInactiveAccount.php`
- `tests/Feature/Tenancy/BlockedTeamFlowsTest.php`
- `tests/Feature/Tenancy/RegistrationDisabledTest.php`
- `docs/phases/PHASE_01_3_VERIFICATION.md`

**Izmijenjeni** (neki su u Gitu još nepraćeni iz prethodnih faza)

- `app/Tenancy/ResolveTenant.php`, `app/Tenancy/ValidateAssignment.php`, `app/Models/User.php`, `app/Models/Team.php`, `app/Policies/TeamPolicy.php`
- `app/Providers/JetstreamServiceProvider.php`, `bootstrap/app.php`, `config/fortify.php`, `config/jetstream.php`, `routes/web.php`
- `app/Actions/Fortify/CreateNewUser.php` i `app/Actions/Jetstream/` — AddTeamMember, CreateTeam, DeleteTeam, DeleteUser, InviteTeamMember, RemoveTeamMember (PHP)
- `database/factories/UserFactory.php` postavlja testni pokazivač direktno pri sintetičkom kreiranju bez javnog switchTeam toka.
- `resources/views/` — Blade predlošci auth/register, components/switchable-team, emails/team-invitation, landing, layouts/admin, navigation-menu, profile/show, teams/create, teams/show, teams/update-team-name-form i welcome
- `tests/Feature/` — CreateTeamTest, DeleteAccountTest, DeleteTeamTest, InviteTeamMemberTest, LeaveTeamTest, RegistrationTest, RemoveTeamMemberTest, UpdateTeamMemberRoleTest, UpdateTeamNameTest i Tenancy/ResolveTenantTest
- `docs/PROJECT_SPECIFICATION.md` — pravilo statusa i Change Log

## 5. Provjera

Prije testova potvrđeni su testing, isključivo sqlite, :memory: i main bez datoteke. Zaštita iz 01.1 ostala je aktivna. Pokrenut je kompletan paket `php vendor/bin/pest --colors=never --compact --display-skipped`.

| Paket | Uspješni | Neuspješni | Preskočeni | Assertions |
|---|---:|---:|---:|---:|
| Početni 01.2 | 80 | 0 | 7 | 245 |
| Završni 01.3 | 99 | 0 | 6 | 368 |

Tri preskakanja odnose se na isključenu Jetstream API podršku i tri na isključenu verifikaciju emaila. Test zabrane registracije sada se izvršava. Nema novih preskočenih sigurnosnih testova.

Provjereni su direktni ugovori, rute, ranije potpisana pozivnica, generičke komponente, očuvanje članstava i inventurnih zapisa, nepromijenjen pokazivač, preimenovanje i opoziv pristupa otvorenoj formi, pristup zaposlenika, profil, sesije, login, logout, ograničenje pokušaja, reset, potvrda i promjena lozinke, 2FA i imenovane rute aktivnih stranica. Tokom razvoja ispravljena je priprema sintetičkog Livewire stanja kako bi zahtjev prošao provjeru metapodataka i dokazao upravo 403 prije otkazivanja pozivnice.

## 6. Ograničenja i Phase 01.4

- Nema utvrđene regresije u završnom testnom paketu. Vizuelna provjera u browseru i MySQL izvršavanje nisu provedeni.
- Dok se migracija iz 01.2 posebno ne odobri i primijeni, stari redovi nemaju oznaku aktivnosti. Web kontrola blokira samo eksplicitno deaktivirane račune, a preimenovanje zahtijeva potvrđenu aktivnu Owner ulogu. Korisnik 1 s dvostrukim vlasništvom ne zadovoljava taj uslov.
- Zaštita modelskih događaja ne zamjenjuje DB ograničenja. Direktni SQL i masovno brisanje bez događaja nisu zaštićeni ovom fazom. Historijske kaskade ostaju do 01.6.
- Poslovni ekrani još koriste current_team_id. Nakon uklanjanja automatskog izbora, stari računi bez pokazivača mogu ostati bez očekivane relacije. Prema posljednjem odobrenom pregledu oba postojeća pokazivača su popunjena. U 01.4 obraditi nedostajuće i konfliktne veze bez automatskog upisa ili prebacivanja.
- Sljedeći korak je objediniti kontrolu aktivnosti, prijavu i 2FA, odrediti odredišta po ulozi i kontrolisati postojeće sesije. Prije stvarnog uključivanja stroge provjere razriješiti dvostruko vlasništvo prema odobrenom postupku. Nijedna MySQL baza nije korištena ili mijenjana. Objekat 1, članstva i pozivnice ostali su sačuvani.
