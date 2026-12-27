# Inventura App – Phase 01.8.8.5 – Profile & Authentication Redesign

**26.12.2026. · Implementirano i provjereno u izolovanom okruženju. Ne mijenja tenant arhitekturu, autorizaciju, Policies, Gates, middleware, Fortify/Jetstream akcije, autentifikacijski pipeline, korisničke uloge, šemu baze, pravila sigurnosti lozinke/sesije niti logiku aktivacije naloga — potvrđeno u §8.**

**26.12.2026. (Regression Fix, isti dan) · Ručna browser provjera je otkrila da input polja nisu bila vidljiva na nekoliko ekrana — vidi §13 za potpunu analizu, ispravku i novi regresijski test paket. Ova faza i dalje čeka vizuelno odobrenje.**

Osnova: [PROJECT_SPECIFICATION.md](../PROJECT_SPECIFICATION.md), [PROJECT_ROADMAP.md](../PROJECT_ROADMAP.md) (Phase 01.8.8.5, Phase 01.8.9, Phase 05), [PROJECT_STATUS.md](../PROJECT_STATUS.md), [DECISION_LOG.md](../DECISION_LOG.md) D-035/D-036 (nadovezuje se na D-025/D-026), [DESIGN_SYSTEM.md](../DESIGN_SYSTEM.md) §15, [PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md](PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md).

## 0. Sažetak

Posljednja od pet 01.8.8.x podfaza (D-026) redizajnira sve preostale reachable guest/autentifikacijske ekrane (login, zaboravljena/reset/potvrda lozinke, 2FA challenge, obavezna promjena privremene lozinke, access-unavailable) i `/user/profile` (Lični podaci, Promjena lozinke, Dvofaktorska autentifikacija, Aktivne sesije i uređaji, plus postojeća "Naziv objekta" kartica za Ownera). **Nijedna PHP klasa nije mijenjana ovom fazom** — ni Fortify/Jetstream akcije (`app/Actions/Fortify/*`), ni `AccessController`, ni middleware (`EnsureAccountAccess`/`RejectInactiveAccount`), ni Policy/Gate. Redizajn je ispunjen isključivo kroz Blade view-ove, plus restilizovanje postojećih zajedničkih Blade primitiva (`x-label`, `x-input`, `x-button` i sličnih) kao tankih delegata na `ui/*` komponente — isti propovi/slotovi kao prije, zero izmjena na desetinama pozivnih mjesta koja ih koriste.

Analiza prije izmjene je otkrila da je cijela ova grupa ekrana bila na izvornom, **neprevedenom** Jetstream engleskom tekstu (projekat nema nijedan `lang/` fajl) i na zadanom Jetstream vizuelnom identitetu (SVG logo, `gray-*`/`indigo-*` paleta, vanjski Figtree font) — dok je ostatak aplikacije od Phase 01.8.7 nadalje dosljedno na bosanskom/Inter/Design System tokenima. Oboje je ispravljeno. Nema novih dependency-ja, migracija, izmjena baze, `.env` ili vendor fajlova. Nije pokrenuta Phase 01.8.9.

**Regression Fix (isti dan):** ručna browser provjera je otkrila da input polja nisu vidljiva u "Lični podaci", "Promjena lozinke" i "Naziv objekta" (i, kako je ovaj dodatak otkrio, zapravo na **svim** ekranima koji koriste `<x-input>`, uključujući login i password ekrane). Uzrok, ispravka, puni regresijski audit i novi testovi su dokumentovani u §13. Puni test paket nakon ispravke: **296 passed, 0 failed, 6 skipped, 1210 assertions** (17 testova iz originalnog redizajna + 22 nova regresijska testa, 257/1046 prije cijele podfaze).

## 1. Pregled prije implementacije

| Nalaz | Detalj |
|---|---|
| `app/Providers/FortifyServiceProvider.php` / `JetstreamServiceProvider.php` | Nijedan custom `Fortify::loginView()`/`registerView()` i sl. registrovan — Fortify/Jetstream koriste svoje konvencionalne view nazive (`auth.login`, `auth.forgot-password`, ...), koji se razrešavaju na postojeće `resources/views/auth/*.blade.php` fajlove (publikovane prilikom Jetstream instalacije, ne vendor fajlovi). `Jetstream::ignoreRoutes()` + Livewire `mount`/`hydrate` guard (abort 403 za `CreateTeamForm`/`DeleteTeamForm`/`DeleteUserForm`/`TeamMemberManager`, Gate-provjera za `UpdateTeamNameForm`) — potvrđeno, nepromijenjeno, nije dirano. |
| `config/fortify.php` | `Features::registration()` **nije** u listi — javna registracija je već onemogućena (potvrđeno `Route::has('register')` === false). `resetPasswords()`, `updateProfileInformation()`, `updatePasswords()`, `twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])` aktivni. `emailVerification()` zakomentarisan — neaktivan. |
| `config/jetstream.php` | `teams(['invitations' => false])` aktivan (potreban za `currentTeam`/tenant model), `profilePhotos()`/`api()`/`termsAndPrivacyPolicy()` neaktivni. |
| `routes/access.php` | `/change-password` (GET/POST), `/access-unavailable`, `/admin`, `/dashboard` — sve `auth`-middleware, nepromijenjeno. |
| `app/Http/Controllers/AccessController.php` | `password()`/`update()` — provjerava `must_change_password`, validira `current_password`/`password`, rotira `remember_token`, briše sve API tokene, `logoutOtherDevices()`, regeneriše sesiju. Nepromijenjeno, nedirano. |
| `app/Http/Middleware/EnsureAccountAccess.php` / `RejectInactiveAccount.php` | Server-side provjere `must_change_password`/`is_active`/tenant-resolucije za svaku rutu. Nepromijenjeno, nedirano. |
| Stari `resources/views/auth/*.blade.php` | `<x-guest-layout>` + `<x-authentication-card>` (Jetstream default: `bg-gray-100`, zadani SVG logo), `<x-validation-errors>` (generički "Whoops!" blok), `<x-label>`/`<x-input>`/`<x-button>`/`<x-checkbox>` (stare `indigo-*`/`gray-*` klase), svi tekstovi na engleskom (`__('Email')`, `__('Password')`, ...) jer nema prevoda. |
| Stari `resources/views/profile/*.blade.php` | `<x-form-section>`/`<x-action-section>` (dvokolonska Jetstream rešetka, `bg-white shadow sm:rounded-lg`), svi naslovi/opisi na engleskom ("Profile Information", "Update Password", "Two Factor Authentication", "Browser Sessions"), inline SVG ikone za uređaje (desktop/mobile) sa `text-gray-500`, "This device" zeleni tekst. |
| `resources/views/profile/show.blade.php` | `<x-app-layout>` (već pokazuje na `layouts.admin` shell, D-023), stari `<x-slot name="header">` **mrtav kod** — `layouts/admin.blade.php` više ne čita `$header` slot (uklonjeno u D-029/01.8.8.1). `teams/update-team-name-form.blade.php` ("Naziv objekta") — **već bila na bosanskom**, pre-postojeća autorizovana funkcionalnost (Owner mijenja naziv objekta), zadržana nepromijenjena. |
| `layouts/guest.blade.php` | `<title>{{ config('app.name', 'Laravel') }}</title>`, vanjski `fonts.bunny.net` Figtree link, `font-sans text-gray-900` body klase — jedini ekran u aplikaciji koji nije bio migriran na Inter/`font-ui` (D-025, "još nije odlučeno"). |
| `App\Models\User::ownedTeams()`/role | `/user/profile` route (`routes/web.php`) nema `RequireTenant`/role middleware — samo `auth` + `AuthenticateSession`. Super Admin je time **implicitno autorizovan** za ovu stranicu (nepromijenjeno, potvrđeno prije dizajna) — nema Policy/Gate koji ga blokira. |
| Postojeći testovi | `RegistrationDisabledTest.php` (`assertSee('Naziv objekta')`, `assertSeeLivewire(...)` za 4 komponente), `BlockedTeamFlowsTest.php` (`assertDontSee('Naziv objekta')` za Employee), `AccountAccessTest.php` (`assertSee('Odjava')` na access-unavailable), `CredentialFlowTest.php` (puni 2FA/temp-password/reset flow preko real HTTP) — svi provjereni prije izmjene da se zna šta ne smije pući. |

## 2. Implementirane izmjene — pregled fajlova

```
Zajednički Blade primitivi (restilizovani kao delegati na ui/*, isti propovi/slotovi):
resources/views/components/label.blade.php                 IZMIJENJEN
resources/views/components/input.blade.php                 IZMIJENJEN
resources/views/components/input-error.blade.php           IZMIJENJEN
resources/views/components/button.blade.php                IZMIJENJEN
resources/views/components/secondary-button.blade.php      IZMIJENJEN
resources/views/components/danger-button.blade.php         IZMIJENJEN
resources/views/components/checkbox.blade.php              IZMIJENJEN
resources/views/components/validation-errors.blade.php     IZMIJENJEN
resources/views/components/action-message.blade.php        IZMIJENJEN
resources/views/components/form-section.blade.php          IZMIJENJEN — sada jedna ui.data.card po sekciji
resources/views/components/action-section.blade.php        IZMIJENJEN — sada jedna ui.data.card po sekciji
resources/views/components/dialog-modal.blade.php          IZMIJENJEN — delegira na ui.overlays.modal
resources/views/components/authentication-card.blade.php       IZMIJENJEN
resources/views/components/authentication-card-logo.blade.php  IZMIJENJEN — Inventura wordmark

Guest layout:
resources/views/layouts/guest.blade.php                    IZMIJENJEN — Inter/font-ui, uklonjen vanjski font link

Auth ekrani (redizajnirani + prevedeni):
resources/views/auth/login.blade.php                        IZMIJENJEN
resources/views/auth/forgot-password.blade.php               IZMIJENJEN
resources/views/auth/reset-password.blade.php                IZMIJENJEN
resources/views/auth/confirm-password.blade.php              IZMIJENJEN
resources/views/auth/two-factor-challenge.blade.php          IZMIJENJEN
resources/views/auth/change-temporary-password.blade.php     IZMIJENJEN — dodato objašnjenje
resources/views/auth/access-unavailable.blade.php            IZMIJENJEN

Profil ekrani (redizajnirani + prevedeni):
resources/views/profile/show.blade.php                               IZMIJENJEN
resources/views/profile/update-profile-information-form.blade.php    IZMIJENJEN (samo tekst/klase)
resources/views/profile/update-password-form.blade.php               IZMIJENJEN (samo tekst)
resources/views/profile/two-factor-authentication-form.blade.php     IZMIJENJEN
resources/views/profile/logout-other-browser-sessions-form.blade.php IZMIJENJEN

Ikonografija:
resources/views/components/ui/icon.blade.php                IZMIJENJEN — 6 novih ikona

Testovi:
tests/Feature/AuthProfile/AuthProfileRedesignTest.php       NOV — 17 testova

Dokumentacija:
docs/phases/PHASE_01_8_8_5_AUTH_PROFILE_REPORT.md            NOV — ovaj izvještaj
```

**Nedirano u ovoj fazi (potvrđeno `git diff --stat`, §9.4):** `app/Actions/Fortify/*`, `app/Actions/Jetstream/*`, `app/Http/Controllers/AccessController.php`, `app/Http/Middleware/*`, `config/fortify.php`, `config/jetstream.php`, `routes/*`, sve migracije, `.env`, `resources/views/teams/update-team-name-form.blade.php`, `resources/views/components/confirms-password.blade.php`, `resources/views/components/modal.blade.php`.

## 3. Design Principles i mehanizam redizajna (§1 zadatka)

**Mehanizam:** umjesto prepisivanja svakog pojedinačnog ekrana (desetine pozivnih mjesta), zajednički Blade primitivi iz `resources/views/components/*.blade.php` su pretvoreni u tanke delegate na odgovarajuće `ui/*` komponente — isti nazivi, propovi i slotovi kao prije, pa svaki pozivni sajt (profil forme, `confirms-password.blade.php`, `teams/update-team-name-form.blade.php`) nastavlja raditi bez ijedne izmjene:

| Stari primitiv | Novi delegat | Call site-ovi (nepromijenjeni) |
|---|---|---|
| `<x-label>` | `<x-ui.forms.label>` | Svi formular ekrani. |
| `<x-input>` | `<x-ui.forms.input>` | Svi formular ekrani. |
| `<x-input-error>` | `<x-ui.forms.error>` | Svi formular ekrani. |
| `<x-button>` | `<x-ui.button variant="primary">` | Svi formular ekrani. |
| `<x-secondary-button>` | `<x-ui.button variant="secondary">` | 2FA forma, logout-sesije dialog, profile photo (neaktivno). |
| `<x-danger-button>` | `<x-ui.button variant="danger">` | 2FA "Deaktiviraj". |
| `<x-checkbox>` | `<x-ui.forms.checkbox>` | Login "Zapamti me". |
| `<x-validation-errors>` | `ui.feedback.alert variant="danger"` | Login/forgot/reset/confirm/2FA challenge. |
| `<x-action-message>` | Restilizovan (text-success + check ikona) | Profil forme (saved/done feedback). |
| `<x-form-section>` | Jedna `ui.data.card` + `ui.layout.section-header` | Lični podaci, Promjena lozinke, Naziv objekta. |
| `<x-action-section>` | Jedna `ui.data.card` + `ui.layout.section-header` | Dvofaktorska autentifikacija, Aktivne sesije. |
| `<x-dialog-modal>` | `<x-ui.overlays.modal>` (koji i dalje omotava nepromijenjeni `<x-modal>`) | Potvrda lozinke (2FA), potvrda odjave ostalih sesija. |

**Dizajn principi primijenjeni:**

| Princip (zadatak §1/§2) | Primjena |
|---|---|
| Inter font, semantic tokens | Preko gornjih delegata + `layouts/guest.blade.php` migracija (§5). |
| Reusable `ui/*` komponente | Doslovna delegacija, ne kopiranje klasa — jedan izvor istine. |
| Lucide ikone | 6 novih ikona (§6). |
| Inventura wordmark | `authentication-card-logo.blade.php`, isti markup kao sidebar. |
| Neutralna pozadina, bijele kartice, diskretne granice, plava primary dugmad, dosljedan razmak | Naslijeđeno iz `ui.data.card`/`ui.button`/`ui.forms.*` tokena, ništa novo definisano. |
| Ukloni zastarjeli Reunion/Laravel/Jetstream branding i stare fontove | Jetstream SVG logo uklonjen; `fonts.bunny.net` Figtree link uklonjen; nijedan trag "Reunion" brandinga nije pronađen u ovoj grupi ekrana (provjereno `grep`, nula pogodaka) — vjerovatno već uklonjen u Phase 00/01, zato nema šta uklanjati ovdje. |

## 4. Authentication Layout (§2 zadatka)

`components/authentication-card.blade.php`: `bg-canvas` pozadina (neutralna, isti token kao svaki drugi ekran), centrirana kolona (`flex min-h-screen flex-col items-center justify-center`), Inventura wordmark + diskretan opis ("Evidencija zaliha i inventure", ista rečenica kao sidebar) iznad bijele kartice (`bg-surface border-line rounded-card shadow-card`), optimalna širina (`max-w-md` — ista skala kao ostatak Design Systema, ne proizvoljna vrijednost). Bez dekorativnih ilustracija, bez novih animacija/biblioteka — isti Alpine mehanizmi (recovery-kod toggle na 2FA challenge, photo-preview na profile forma) kao prije, samo restilizovani. Landing stranica (`resources/views/landing.blade.php`) **nije dirana** — ostaje Phase 08, kako je eksplicitno traženo.

## 5. Login, Password ekrani, 2FA (§3/§4/§5 zadatka)

- **Login:** naslov "Prijava u aplikaciju" (eksplicitno traženo). Email/Lozinka/Zapamti me/Zaboravljena lozinka?/Prijava dugme — identična polja i `name="email"`/`name="password"`/`name="remember"` atributi kao prije, isti `action="{{ route('login') }}"`, isti CSRF. **Fortify login pipeline, rate limiting (`RateLimiter::for('login', ...)`), remember-me ponašanje, session handling, role-based redirect (`AuthenticatedRedirect`), account access provjere — nijedno od ovoga nije dirano.** Nema linka za registraciju niti social login (potvrđeno testom).
- **Forgot/Reset/Confirm password:** ista polja, isti `route()` pozivi, isti CSRF, validacijski zahtjevi nepromijenjeni (`PasswordValidationRules`). Prevedeno na bosanski.
- **Change temporary password (`/change-password`):** dodano eksplicitno objašnjenje (`ui.feedback.alert variant="warning"`) **zašto** je promjena obavezna — generički tekst ("Vaš nalog koristi privremenu lozinku...") koji ne otkriva ko ju je postavio niti bilo koji drugi interni detalj. Polja/validacija/CSRF/`AccessController::update()` (password reset tokens, session invalidation, remember-token rotation preko `Str::random(60)`, API token revocation preko `$user->tokens()->delete()`, `must_change_password` provjere, redirect ponašanje) — **sve nepromijenjeno**, potvrđeno testom i čitanjem `AccessController.php` (§1).
- **2FA (challenge, recovery-kod unos, QR kod prikaz, aktivacija/deaktivacija, confirmation dialog):** `two-factor-challenge.blade.php` restilizovan (naslov "Dvofaktorska provjera", recovery-kod toggle nepromijenjen Alpine mehanizam). `profile/two-factor-authentication-form.blade.php` restilizovan — QR kod prikaz, setup ključ, recovery kodovi, enable/disable/confirm dugmad identični propi/akcije (`enableTwoFactorAuthentication`, `confirmTwoFactorAuthentication`, `regenerateRecoveryCodes`, `disableTwoFactorAuthentication`), `<x-confirms-password>` pozivi dobijaju Bosanske `title`/`content`/`button` propove (postojeći, podržani propovi — ne nova funkcionalnost). **Način generisanja/pohrane/provjere sigurnosnih kodova nije dirano** — sve ide kroz nepromijenjene Fortify/Jetstream Livewire klase. Nijedna trenutno onemogućena funkcionalnost (profile photos, API tokens, email verification, team invitations) nije aktivirana.

## 6. Profile Page (§6 zadatka)

`/user/profile` koristi `<x-app-layout>` (već pokazuje na `layouts.admin` shell, D-023) + `<x-ui.layout.page-header title="Moj profil" description="...">` — stari, mrtvi `<x-slot name="header">` uklonjen (layout ga od D-029/01.8.8.1 nadalje i ne čita). Funkcionalnosti grupisane u kartice **tačno kako ih je zadatak imenovao**:

1. **Lični podaci** — ime, email (identični `wire:model="state.name"`/`state.email"`, `UpdateUserProfileInformation` akcija nepromijenjena).
2. **Promjena lozinke** — trenutna/nova/potvrda lozinke (identičan `wire:model="state.current_password"` itd., `UpdateUserPassword` akcija nepromijenjena).
3. **Dvofaktorska autentifikacija** — vidi §5.
4. **Aktivne sesije i uređaji** — lista sesija (ikone `monitor`/`smartphone` po `$session->agent->isDesktop()`), "Ovaj uređaj" bedž, odjava ostalih sesija (identična `confirmLogout`/`logoutOtherBrowserSessions` akcija).

Plus postojeća **"Naziv objekta"** kartica (samo Owner, `@if ($venue && auth()->user()->can('update', $venue))`, nepromijenjen uslov) — ovo je **pre-postojeća, već autorizovana funkcionalnost** (Owner uređuje naziv svog objekta), ne nova "upravljanje objektom" stavka koju zadatak eksplicitno isključuje; zadržana nepromijenjena i netaknuta (`teams/update-team-name-form.blade.php` nije ni otvoren za izmjenu).

**Ne vraćeno** (potvrđeno da i dalje ne postoji, nedirano): brisanje računa (`profile.delete-user-form` i dalje blokiran 403 na mount, nikad ni pozivan iz `show.blade.php`), kreiranje timova, team switching, team invitations, Jetstream membership management. **Nije dodano** upravljanje objektom/zaposlenicima/pretplatom.

**Testirano za sve autorizovane uloge:** Owner (sve kartice + Naziv objekta), Employee (sve osim Naziv objekta), Super Admin (implicitno autorizovan za ovu rutu — nema Policy/Gate koji ga blokira, nepromijenjeno — vidi sve kartice osim Naziv objekta, jer nema vlastiti objekat).

## 7. Access Unavailable & Error States (§7 zadatka)

`auth/access-unavailable.blade.php` restilizovan (ikona `lock` u `warning`-obojenom krugu). Poruka ostaje namjerno generička: "Pristup trenutno nije dostupan" / "Vaš nalog trenutno nema pristup nijednom dijelu aplikacije. Za pomoć se obratite podršci." — ne otkriva stvarni uzrok (nerazriješena tenant uloga, ambiguozno članstvo, deaktiviran objekat...), potvrđeno testom da se nijedna oznaka uloge ("Vlasnik"/"Zaposlenik"/"Super Admin") ne pojavljuje na ovom ekranu. "Odjava" dugme zadržava identičan tekst (testom zahtijevano — `AccountAccessTest.php`). HTTP status kodovi, autorizacija i redirect ponašanje (`EnsureAccountAccess::refuse()`) nisu dirani — nijedan kontroler/middleware fajl nije otvoren za izmjenu.

## 8. Responsive, Accessibility i Security Boundaries (§8/§9 zadatka)

| Stavka | Status |
|---|---|
| Širina formi | `max-w-md` kartica (guest ekrani), prirodan `flex flex-col gap-*` stek polja (bez fiksne širine koja bi curila van kartice). |
| Autofill/password manager/autocomplete | Svi postojeći `autocomplete="username"/"current-password"/"new-password"/"one-time-code"` atributi **zadržani identični** na svakom inputu — nijedan uklonjen niti promijenjen. |
| Tastaturna navigacija/focus states | `ui.forms.input`/`ui.button` već nose `focus:ring-2 focus:ring-primary` (naslijeđeno iz Foundation faze), ništa novo potrebno. |
| Prikaz validacijskih grešaka | Generički `ui.feedback.alert variant="danger"` summary (restilizovan `<x-validation-errors>`, isti `$errors->any()` uslov) **plus** inline `ui.forms.error` ispod svakog relevantnog polja (email/password/code/recovery_code) na guest ekranima — WCAG-preporučen obrazac (summary + inline), ne samo kozmetička izmjena. |
| Jedan responsive DOM | Nijedan ekran ne duplicira formu za desktop/mobile — isti `<form>`/Livewire komponenta za svaku širinu, samo Tailwind responsive klase gdje je primjenjivo. |
| Tenant arhitektura / Policies / Gates / middleware / Fortify akcije / autentifikacijski pipeline / korisničke uloge / šema baze / pravila sigurnosti lozinke i sesije / logika aktivacije naloga | **Nedirano** — potvrđeno `git diff --stat` (§9.4), nijedna PHP klasa izmijenjena ovom fazom. |

## 9. Rezultati testova i builda

### 9.1. Novi testovi (`tests/Feature/AuthProfile/AuthProfileRedesignTest.php`, 17 testova)

Real HTTP render: login (naslov, polja, link, odsustvo registracije), forgot-password, reset-password (sa stvarnim tokenom), confirm-password, 2FA challenge (sa stvarnim pending-login stanjem), forced password change (sa objašnjenjem), access-unavailable (bez otkrivanja uzroka), profile za Owner/Employee/Super Admin (sve kartice, `assertSeeLivewire`/`assertDontSeeLivewire` za tačne komponente), aktivno 2FA stanje na profilu, odsustvo blokiranih Jetstream Livewire komponenti (`teams.create-team-form`, `teams.team-member-manager`, `profile.delete-user-form`) na profil stranici, odsustvo javne registracije. Plus tri end-to-end regresijska testa (login→redirect, reset-password→login, 2FA challenge→redirect) koja potvrđuju da redizajn nije pokvario postojeće sigurnosne tokove, ne samo njihov vizuelni prikaz.

**Napomena (vidi §13):** ovaj test paket je prošao u potpunosti i prije i poslije regresije opisane u §13, jer ni jedan test u njemu nije provjeravao stvaran `<input>` HTML element — samo labele, naslove i prisustvo Livewire komponenti. Dodatni, strože usmjereni testovi su dodani u §13.4.

### 9.2. Postojeći testovi

`RegistrationDisabledTest.php`, `BlockedTeamFlowsTest.php`, `AccountAccessTest.php`, `CredentialFlowTest.php`, `AuthenticationTest.php`, `ProfileInformationTest.php`, `UpdatePasswordTest.php`, `TwoFactorAuthenticationSettingsTest.php`, `PasswordResetTest.php`, `PasswordConfirmationTest.php`, `BrowserSessionsTest.php`, `UpdateTeamNameTest.php` i svi ostali — **nijedan nije mijenjan**, svi prolaze bez izmjene.

### 9.3. Kompletan test paket, build, diff (nakon Regression Fix-a, §13)

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**296 passed, 0 failed, 6 skipped, 1210 assertions** (257/1046 prije cijele podfaze + 17 iz originalnog redizajna + 22 nova regresijska testa iz §13.4). Identičnih 6 skip-ova (API tokeni, email verifikacija — nepovezano, postojalo i prije). Svi testni upisi idu kroz izolovanu SQLite `:memory:` bazu (`tests/TestCase.php`).

```
npm run build
```

Uspješan, nepromijenjen od Regression Fix-a (ispravka je čisto Blade, bez novih CSS klasa): `app-*.css` 84.13kB/gzip 14.02kB, `app-*.js` nepromijenjen (37.17kB).

```
git diff --check
```

Čisto.

### 9.4. Potvrda odsustva izmjena van opsega

```
git diff --stat app/Tenancy app/Policies app/Http/Middleware app/Providers database/ config/ .env app/Enums app/Actions app/Models app/Livewire
```

Jedine dvije stavke su `app/Livewire/Inventory/Dashboard.php` i `Show.php` — **obje su izmjene iz prethodnih faza** (01.8.8.1 odnosno 01.8.8.4), potvrđeno da nijedna nova linija nije dodana u ovoj fazi. `composer.json`/`composer.lock`/`package.json`/`package-lock.json` bez izmjena (nema novih dependency-ja).

## 10. Poznati nedostaci

- **Regresija pronađena i ispravljena isti dan** — vidi §13. Razlog zašto nije otkrivena automatizovanim testovima prije ručne provjere je dokumentovan u §13.2/§13.4 (nijedan originalni test nije provjeravao stvaran `<input>` HTML element).
- **Nema automatizovane provjere stvarnog CSS layouta u browseru** (isti strukturni limit kao prethodne faze) — posebno mobilni prikaz 2FA QR koda i recovery kodova grida. Vidi §12/§13.6 za ručnu provjeru.
- **"Aktivne sesije i uređaji" neispravno-prazna lista je jedino stanje koje se može automatski testirati** — `LogoutOtherBrowserSessionsForm::getSessionsProperty()` (Jetstream, nepromijenjeno) vraća praznu kolekciju kad `SESSION_DRIVER` nije `database` — a `SESSION_DRIVER=file` je i u `.env` (produkcija) i u testnom okruženju, pa je prikaz popunjene liste (monitor/smartphone ikone, "Ovaj uređaj" bedž) trenutno **nedostupan kod u oba okruženja**, ne samo u testovima — pre-postojeće Jetstream ponašanje, nepromijenjeno ovom fazom, čisto informativna napomena.
- **D-036 nalazi** (§10 zadatka) — generički "Laravel" browser title, "Phase 05" spomen u korisničkoj poruci, nepotrebno učitan `purchase_price`, ručna provjera paginacije/mobilnih prikaza — evidentirani, ne rješavani ovom fazom.

## 11. Evidentirano za Phase 01.8.9 i Phase 05 (D-036 — dokumentovano, NE rješavano ovom fazom)

| Nalaz | Detalj | Ciljna faza |
|---|---|---|
| Generički "Laravel" browser title | `config('app.name', 'Inventura')`/`'Laravel'` fallback-ovi nikad ne okidaju jer `.env` `APP_NAME=Laravel` eksplicitno postavljen — svaki `<title>` u aplikaciji (guest i admin shell) trenutno sadrži "Laravel". Rješenje zahtijeva ili odobrenje za `.env` izmjenu, ili hardkodiran "Inventura" naziv u title tagovima (bez oslanjanja na `config('app.name')`). | 01.8.9 |
| "Phase 05" terminologija u korisničkoj poruci | `resources/views/livewire/inventory/show.blade.php`-ov info alert spominje internu fazu razvoja direktno krajnjem korisniku. | 01.8.9 |
| Skraćivanje iste poruke | Zadatak predlaže kraću verziju ("Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane."). | 01.8.9 |
| Nepotrebno učitan `purchase_price` | `app/Livewire/Inventory/Show.php::mount()` i dalje uključuje `purchase_price` u `$productColumns` za Ownera, iako ga redizajnirani view (D-033) više nigdje ne prikazuje — dira kod van minimalnog, već opravdanog opsega ove faze. | 01.8.9 |
| Vizuelna provjera paginacije; ručna provjera mobilnih prikaza | Svih redizajniranih ekrana (01.8.8.1–01.8.8.5), u stvarnom browseru. | 01.8.9 |
| Semantika predznaka "Razlika" | Potrebno formalno definisati značenje i predznak razlike (prethodno → evidentirano stanje) prije nego se bilo šta poslovno (manjak/višak/prodaja) na nju oslanja. | Phase 05 |

Nijedno od gore navedenog nije implementirano u ovoj fazi — eksplicitno zabranjeno zadatkom ("Ne implementiraj poslovne obračune sada").

## 12. Instrukcije za ručnu browser provjeru

**Napomena:** koraci 1/3/5 ispod su upravo oni koji su otkrili regresiju iz §13 — pri ponovnoj provjeri posebno obratiti pažnju da su input polja sada stvarno vidljiva (ne samo labele), standardne visine/širine, sa vidljivim borderom i focus prstenom.

1. **Login (`/login`):** provjeriti naslov "Prijava u aplikaciju", Inventura wordmark iznad kartice, Email/Lozinka/Zapamti me/Zaboravljena lozinka?/Prijava, netačna lozinka prikazuje grešku i u summary alertu i ispod polja. **Provjeriti da su email i lozinka input polja vidljiva, standardne visine, sa borderom.**
2. **Zaboravljena/reset lozinka:** poslati link na test email (ili provjeriti preko loga), otvoriti reset link, postaviti novu lozinku, prijaviti se njome.
3. **Obavezna promjena lozinke:** sa korisnikom koji ima `must_change_password=true`, prijaviti se → provjeriti da se odmah prikazuje `/change-password` sa objašnjenjem zašto, **da su sva tri input polja (trenutna/nova/potvrda lozinke) vidljiva**, ispuniti formu, provjeriti redirekciju na dashboard/admin prema ulozi.
4. **2FA:** sa Owner korisnikom, na profilu aktivirati 2FA (potvrditi lozinku u dijalogu — **provjeriti da je input polje za lozinku u dijalogu vidljivo**, skenirati QR kod ili unijeti ključ, potvrditi kod), odjaviti se, ponovo se prijaviti i provjeriti da se traži 2FA kod ("Dvofaktorska provjera", **input polje vidljivo**), isprobati "Koristi kod za oporavak" link, zatim na profilu deaktivirati 2FA (ponovo kroz potvrdu lozinke).
5. **Profil — Owner:** `/user/profile` → provjeriti sve četiri tražene kartice + "Naziv objekta", **provjeriti da su SVA input polja vidljiva** (ime/email u "Lični podaci"; tri polja u "Promjena lozinke"; naziv objekta), izmijeniti ime, sačuvati, provjeriti "Sačuvano." poruku; promijeniti lozinku; odjaviti ostale sesije (provjeriti dialog za potvrdu lozinke — input vidljiv).
6. **Profil — Employee:** `/user/profile` → provjeriti da "Naziv objekta" kartica NIJE prisutna, sve ostalo jeste, sva input polja vidljiva.
7. **Profil — Super Admin:** `/user/profile` → provjeriti da stranica radi (implicitno autorizovan), bez "Naziv objekta", input polja vidljiva.
8. **Access unavailable:** sa korisnikom bez razriješene uloge, prijaviti se → provjeriti generičku poruku i "Odjava" dugme.
9. **Mobilni prikaz (< 768px):** svi gore navedeni ekrani → provjeriti da se kartica ne širi van ekrana, da su dugmad dovoljno velika za prst, da QR kod/recovery kodovi grid ne izazivaju horizontalni scroll stranice, da su input polja i dalje vidljiva i dovoljno velika za unos na dodirnom ekranu.
10. **Tastaturna navigacija i password manager:** Tab kroz login formu, provjeriti da browser/password manager i dalje prepoznaje email/password polja (autocomplete atributi nepromijenjeni) i nudi auto-popunjavanje — ovo zahtijeva da polje stvarno postoji u DOM-u kao `<input>`, što je upravo ono što je regresija iz §13 pokvarila.

## 13. Regression Fix (isti dan, 26.12.2026.)

### 13.1. Prijavljen problem

Ručnom browser provjerom (korak 5 iznad) otkriveno je da se labele prikazuju, ali input polja **nisu vidljiva** u "Lični podaci" (ime, email), "Promjena lozinke" (sva tri polja) i "Naziv objekta". Phase 01.8.8.5 nije vizuelno odobrena.

### 13.2. Root cause analiza

Analizirani fajlovi: `resources/views/components/input.blade.php`, `resources/views/components/ui/forms/input.blade.php`, `resources/views/components/form-section.blade.php`.

**Metod:** umjesto pretpostavke, stvaran renderovani HTTP odgovor je dumpovan (`$this->get('/user/profile')->getContent()`) i direktno pregledan. Nalaz: na mjestu gdje je očekivan `<input ...>` element, HTML je sadržavao **doslovan, nekompajliran tekst** `<x-ui.forms.input id="email" ... />` — sam Blade component tag, ne stvaran HTML element. Browser ignoriše nepoznat custom element kao `<x-ui.forms.input>` (ne baca grešku, prosto ga ne prikazuje kao input kontrolu) — otuda "labela se vidi, input ne".

**Potvrda uzroka** (`Illuminate\Support\Facades\Blade::compileString()` na sadržaj `components/input.blade.php`):

```
<x-ui.forms.input <?php if($disabled): ?> disabled <?php endif; ?> <?php echo e($attributes); ?> />
```

Blade-ov `ComponentTagCompiler` **nije uopšte prepoznao `<x-ui.forms.input ... />` kao component tag** — kompajlirao je samo `@if`/`@endif`/`{{ }}` direktive unutar njega, ali je sam tag ostavio kao literalan tekst. Uzrok: `components/input.blade.php` je sadržavao

```blade
<x-ui.forms.input @if($disabled) disabled @endif {{ $attributes }} />
```

— goli `@if(...) ... @endif` direktivni blok, bez navodnika, umetnut direktno među atribute samozatvarajućeg (`/>`) component taga. Ovo razbija regex kojim `ComponentTagCompiler` prepoznaje granicu/atribute component taga, pa ga Blade uopšte ne kompajlira u stvaran poziv komponente — tag ostaje kao mrtav tekst u finalnom HTML-u.

**Zašto su labele radile, a input nije:** `components/label.blade.php` koristi identičan delegacijski princip (`<x-ui.forms.label :value="$value" {{ $attributes }}>{{ $slot }}</x-ui.forms.label>`), ali **nema** goli `@if`/`@endif` direktivno umetnut među atribute — koristi samo `:value=""` (citirano) i `{{ }}` (interpolacija), što `ComponentTagCompiler` ispravno prepoznaje. Potvrđeno da je `components/input.blade.php` **jedino** mjesto u cijelom projektu sa ovim obrascem (`grep` na `^\s*<x-[\w.-]+\s+@if\(` kroz `resources/views` — tačno jedan pogodak).

**Utvrđeno (zadatak §1, tačno kako je traženo):**
- Input elementi **nisu uopšte renderovani kao HTML** — ostali su kao mrtav, nekompajliran Blade tekst (ne "renderovani ali nevidljivi zbog CSS-a", ne "renderovani sa pogrešnim atributima").
- `$attributes` prosljeđivanje, propovi, `wire:model`, `id`/`name`, `type`/`autocomplete`, CSS klase — sve je bilo ispravno NAPISANO u izvoru, ali nikad nije dospjelo u finalni HTML jer sam tag nikad nije kompajliran.
- Nema naming konflikta component tagova (`x-input` vs `x-ui.forms.input` su različita, ispravno razrješena imena) — problem je isključivo u Blade-ovoj regex-baziranoj detekciji granice taga kad direktiva bez navodnika sjedi među atributima.

### 13.3. Implementirana ispravka

**`resources/views/components/input.blade.php`** — zamijenjen goli `@if/@endif` direktivni blok dinamičkim atributom koji ne sadrži nijednu direktivu unutar taga:

```blade
@props(['disabled' => false])

<x-ui.forms.input :disabled="$disabled" {{ $attributes }} />
```

`:disabled="$disabled"` se ponaša identično originalnoj namjeri — Laravel-ov `ComponentAttributeBag::__toString()` (provjereno direktno u `vendor/laravel/framework/.../ComponentAttributeBag.php`) već eksplicitno izostavlja atribut kad je vrijednost `false`/`null`, a renderuje ga kao goli atribut kad je `true` — isto ponašanje kao stari `@if($disabled) disabled @endif`, samo bez direktive unutar taga koja je razbijala kompajler.

**Preferirano ispravljena zajednička komponenta, ne workaround po formi** — ispravljen je tačno jedan fajl (`components/input.blade.php`); nijedan pozivni sajt (login, profil forme, `teams/update-team-name-form.blade.php`, dijalozi) nije dirana, jer je problem bio isključivo unutar ovog jednog delegata.

**Potvrđeno nakon ispravke** (`Blade::compileString()` + stvaran render): `<x-ui.forms.input>` se sada kompajlira u stvaran poziv komponente; stvaran `<input>` element se pojavljuje u HTML-u sa svim očekivanim atributima (`id`, `name`, `class`, `type`, `wire:model`, `autocomplete`, `required` itd.); `disabled="true"` renderuje `disabled="disabled"` (funkcionalno identično golom `disabled`), `disabled="false"` ne renderuje atribut uopšte.

### 13.4. Regression Audit — ostale delegirane komponente i ekrani

**Metod:** `Blade::compileString()` pozvan direktno na izvorni kod svake od preostalih delegiranih komponenti iz Phase 01.8.8.5, plus `grep` potraga kroz cijeli `resources/views` za isti anti-obrazac (goli direktiva-blok unutar samozatvarajućeg component taga).

| Komponenta | Rezultat |
|---|---|
| `components/label.blade.php` | Kompajlira ispravno (nema golu direktivu u tagu). |
| `components/checkbox.blade.php` | Kompajlira ispravno. |
| `components/input-error.blade.php` | Kompajlira ispravno. |
| `components/button.blade.php` | Kompajlira ispravno. |
| `components/secondary-button.blade.php` | Kompajlira ispravno. |
| `components/danger-button.blade.php` | Kompajlira ispravno. |
| `components/dialog-modal.blade.php` | Kompajlira ispravno (uključujući ugniježđene `<x-slot>` blokove). |
| `components/validation-errors.blade.php` | Kompajlira ispravno. |
| `components/action-message.blade.php` | Kompajlira ispravno. |
| `components/form-section.blade.php` | Kompajlira ispravno. |
| `components/action-section.blade.php` | Kompajlira ispravno. |
| `components/authentication-card.blade.php` / `authentication-card-logo.blade.php` | Kompajliraju ispravno. |

**Zaključak:** `components/input.blade.php` je bio **jedini** zahvaćen fajl u cijelom projektu. `grep -rn '^\s*<x-[\w.-]+\s+@if\(' resources/views` sada vraća nula pogodaka.

**Ekrani provjereni stvarnim HTTP renderom (§3 zadatka — svi, bez izuzetka):** Login, Forgot password, Reset password, Confirm password, Forced password change, Two-factor challenge, Profile information (Lični podaci), Update password (Promjena lozinke), Update team name (Naziv objekta), Password confirmation dialog (`confirms-password`), Logout other sessions dialog — svih 11 sada renderuje stvarne `<input>` elemente sa ispravnim `type`/`name`/`id`/`wire:model`/`autocomplete` atributima, potvrđeno novim testovima (ispod). **Nijedan drugi ekran nije bio pogođen van onoga što `<x-input>` koristi** — `<x-label>`/`<x-checkbox>`/`<x-button>`/`<x-input-error>`/`<x-dialog-modal>` nisu gubili atribute, slotove niti funkcionalnost ni prije ni poslije ove ispravke.

### 13.5. Novi regresijski testovi (`tests/Feature/AuthProfile/InputRenderingRegressionTest.php`, 22 testa)

Za razliku od originalnog 01.8.8.5 test paketa (koji je provjeravao labele/naslove/`assertSeeLivewire` i **nikad nije otkrio ovu regresiju**), ovi testovi direktno parsiraju stvaran HTML odgovor regex-om (`preg_match_all('/<input\b[^>]*>/i', ...)` — DOM/HTML provjera bez instalacije novog paketa, npr. `symfony/dom-crawler` koji nije instaliran) i provjeravaju:

- **Postojanje** stvarnog `<input>` elementa (ne samo teksta/labele) na svih 11 ekrana/dijaloga iz §13.4.
- **Ispravne `type` atribute** (email/password/text/checkbox/hidden gdje je primjenjivo).
- **Ispravne `wire:model` bindinge** na svim Livewire-pogonjenim poljima (profil forme, `confirmablePassword`, logout-sessions `password`), uključujući razlikovanje dva polja koja dijele isti binding string (`state.name` na Lični podaci vs. na Naziv objekta — dva odvojena, ispravno renderovana inputa, ne jedan progutan).
- **Ispravne `name`/`id` atribute** na plain-HTTP (ne-Livewire) formama (login, password ekrani, 2FA challenge, reset-password uključujući skriveni `token` input).
- **Povezanost labela i inputa** (`for="email"` ↔ `id="email"`).
- **Očuvan `autocomplete`** na svakom relevantnom polju.
- **Ispravno renderovanje postojećih vrijednosti** — login-ov `old('email')` se ponovo prikazuje nakon neuspješne prijave, dok lozinka **ostaje prazna** (nikad `value=`). Za Livewire `wire:model` polja (npr. "Naziv objekta"), vrijednost se namjerno provjerava preko `Livewire::test()->assertSet(...)`, ne preko HTML `value=` atributa — Livewire 3 hidrira početnu vrijednost na klijentu iz JS snapshot-a, ne preko server-renderovanog `value=` atributa, pa bi provjera `value=` na takvom polju bila lažno orijentisan test čak i kad sve radi ispravno (dokumentovano u komentaru testa).
- **Očuvanje funkcionalnosti spremanja** — tri end-to-end testa (login, promjena privremene lozinke preko stvarno renderovanih polja, spremanje profila preko `Livewire::test()`) potvrđuju da ispravka nije samo vizuelna nego da forme i dalje stvarno rade.
- **Eksplicitna provjera protiv regresije** — tri testa direktno provjeravaju da se `<x-ui.` tag **nigdje** ne pojavljuje kao literalan tekst u HTML-u (login, forgot-password, access-unavailable), plus da su `<x-ui.forms.error>`/`<x-ui.feedback.alert>`/`<x-ui.button>` tagovi uvijek kompajlirani (nikad vidljivi kao tekst).

**Eksplicitna napomena u samom test fajlu** (zadatak §4: "Ne predstavljaj HTML test kao dokaz stvarne CSS vidljivosti u browseru"): ovi testovi dokazuju da `<input>` tag postoji u HTML odgovoru sa ispravnim atributima — **ne** dokazuju da je element vizuelno vidljiv/ispravne veličine u stvarnom browseru (ovdje se ne izvršava CSS/JS engine). Ručna provjera iz §12 ostaje neophodna za to.

### 13.6. Verifikacija

```
php vendor/bin/pest --colors=never --compact --display-skipped
```

**296 passed, 0 failed, 6 skipped, 1210 assertions.** Svih 17 originalnih 01.8.8.5 testova i dalje prolazi (nisu oslabljeni), plus 22 nova regresijska testa, plus svi testovi od ranije (257).

```
npm run build
```

Uspješan, nepromijenjen (ispravka je jedna linija Blade koda, bez CSS/JS uticaja).

```
git diff --check
```

Čisto.

```
git status
```

Jedina izmjena van dokumentacije i novog test fajla: `resources/views/components/input.blade.php` (ispravka). `git diff --stat` na zaštićenim putanjama (`app/Tenancy`, `app/Policies`, `app/Http/Middleware`, `app/Providers`, `database/`, `config/`, `.env`, `app/Enums`, `app/Actions`, `app/Models`, `app/Livewire`) pokazuje samo iste dvije pred-postojeće stavke iz 01.8.8.1/01.8.8.4 — nijedna nova linija ove ispravke nije u njima (ispravka je isključivo Blade, van ovih direktorija).

### 13.7. Instrukcije za ponovnu ručnu provjeru

Ponoviti korake §12 u cjelini, sa posebnim fokusom na:

1. **Lični podaci:** ime i email polja su sada vidljiva pravougaona polja sa sivim borderom, ~44px visine, plavim focus prstenom pri kliku.
2. **Promjena lozinke:** sva tri polja (trenutna/nova/potvrda) vidljiva, prazna pri učitavanju, lozinka se ne vidi kao plain text.
3. **Naziv objekta:** polje vidljivo, pre-popunjeno trenutnim nazivom objekta (nakon što se stranica učita u browseru i Livewire/Alpine JS hidrira vrijednost — vidi §13.5 napomenu o `value=` atributu).
4. **Login/password/2FA ekrani:** ponovo provjeriti da input polja nisu nestala (regresija je pogađala i njih, ne samo profil).

Nakon vizuelnog pregleda, javiti povratnu informaciju. **Phase 01.8.9 i dalje nije započeta.**

Nakon vizuelnog pregleda, javiti povratnu informaciju. **Phase 01.8.9 (Vizuelna i funkcionalna verifikacija) nije započeta** — čeka se vizuelno odobrenje ove podfaze. Time je implementaciono završena cijela Phase 01.8.8 (svih pet podfaza po ekranu, D-026).
