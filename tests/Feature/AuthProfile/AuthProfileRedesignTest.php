<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.5 — Profile & Authentication Redesign.
 *
 * Every screen tested here is rendered via a real HTTP GET, consistent with
 * the established lesson (Phase 01.8 Foundation Finalization's
 * MissingLayoutException) that Livewire::test()/direct-action tests do not
 * catch real rendering/layout bugs. None of Fortify's actions, the
 * AccessController, EnsureAccountAccess/RejectInactiveAccount middleware,
 * or any Policy/Gate/tenant code were touched this phase — only Blade
 * views and a handful of shared Blade components were restyled, so these
 * tests focus on what actually changed: the rendered output.
 */

// --- Login -----------------------------------------------------------------

it('renders the redesigned login screen', function () {
    $response = $this->get('/login');

    $response->assertOk();
    $response->assertSee('Prijava u aplikaciju');
    $response->assertSee('Email adresa');
    $response->assertSee('Lozinka');
    $response->assertSee('Zapamti me');
    $response->assertSee(route('password.request'));
    $response->assertDontSee('/register');
});

it('still authenticates and redirects by role through the redesigned login form', function () {
    $user = User::factory()->owner()->create();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('inventory.dashboard'));
});

// --- Forgot / reset password -------------------------------------------------

it('renders the redesigned forgot-password screen', function () {
    $response = $this->get('/forgot-password');

    $response->assertOk();
    $response->assertSee('Zaboravljena lozinka');
    $response->assertSee('Email adresa');
});

it('renders the redesigned reset-password screen with a valid token', function () {
    Notification::fake();
    $user = User::factory()->owner()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);
        $response->assertOk();
        $response->assertSee('Resetovanje lozinke');
        $response->assertSee('Nova lozinka');
        $response->assertSee('Potvrdite novu lozinku');

        return true;
    });
});

it('still resets the password through the redesigned form', function () {
    $user = User::factory()->owner()->create();
    $token = Password::broker()->createToken($user);

    $this->post('/reset-password', [
        'token' => $token, 'email' => $user->email,
        'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password',
    ])->assertSessionHasNoErrors();

    $this->post('/login', ['email' => $user->email, 'password' => 'brand-new-password'])
        ->assertRedirect(route('inventory.dashboard'));
});

// --- Confirm password --------------------------------------------------------

it('renders the redesigned confirm-password screen', function () {
    $user = User::factory()->owner()->create();

    $response = $this->actingAs($user)->get('/user/confirm-password');

    $response->assertOk();
    $response->assertSee('Potvrda lozinke');
});

// --- Two-factor challenge (existing login 2FA workflow) ----------------------

it('renders the redesigned two-factor challenge screen for a pending login', function () {
    $otp = new Google2FA;
    $secret = $otp->generateSecretKey();
    $user = User::factory()->owner()->create([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $response = $this->get('/two-factor-challenge');

    $response->assertOk();
    $response->assertSee('Dvofaktorska provjera');
    $response->assertSee('Kod');
    $response->assertSee('Koristi kod za oporavak');
    $this->assertGuest();
});

it('still completes two-factor login through the redesigned challenge form', function () {
    $otp = new Google2FA;
    $secret = $otp->generateSecretKey();
    $user = User::factory()->owner()->create([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post('/two-factor-challenge', ['code' => $otp->getCurrentOtp($secret)])
        ->assertRedirect(route('inventory.dashboard'));
    $this->assertAuthenticatedAs($user);
});

// --- Forced temporary-password change -----------------------------------------

it('renders the redesigned forced-password-change screen with an explanation', function () {
    $user = User::factory()->owner()->create(['must_change_password' => true]);

    $response = $this->actingAs($user)->get('/change-password');

    $response->assertOk();
    $response->assertSee('Promijenite privremenu lozinku');
    $response->assertSee('privremenu lozinku');
    $response->assertSee('Trenutna lozinka');
    $response->assertSee('Odjava');
});

it('still blocks every other route while a password change is pending', function () {
    $user = User::factory()->owner()->create(['must_change_password' => true]);
    $this->actingAs($user);

    foreach (['/dashboard', '/inventory', '/user/profile'] as $url) {
        $this->get($url)->assertRedirect('/change-password');
    }
});

// --- Access unavailable --------------------------------------------------------

it('renders the redesigned access-unavailable screen without revealing the underlying reason', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/access-unavailable');
    $response = $this->get('/access-unavailable');

    $response->assertOk();
    $response->assertSee('Pristup trenutno nije dostupan');
    $response->assertSee('Odjava');
    // No role label or internal cause leaks onto this deliberately generic
    // screen (task §7: "bez otkrivanja osjetljivih podataka").
    $response->assertDontSee('Vlasnik')->assertDontSee('Zaposlenik')->assertDontSee('Super Admin');
});

// --- Profile page: Owner / Employee / Super Admin -----------------------------

it('renders the redesigned profile page for an owner with every authorized card', function () {
    $venue = TenantFixtures::venue();

    $response = $this->actingAs($venue['owner'])->get('/user/profile');

    $response->assertOk();
    $response->assertSee('Moj profil');
    $response->assertSee('Lični podaci');
    $response->assertSee('Promjena lozinke');
    $response->assertSee('Dvofaktorska autentifikacija');
    $response->assertSee('Aktivne sesije i uređaji');
    $response->assertSee('Naziv objekta');
    $response->assertSeeLivewire('profile.update-profile-information-form');
    $response->assertSeeLivewire('profile.update-password-form');
    $response->assertSeeLivewire('profile.two-factor-authentication-form');
    $response->assertSeeLivewire('profile.logout-other-browser-sessions-form');
    $response->assertSeeLivewire('teams.update-team-name-form');
});

it('renders the redesigned profile page for an employee without the venue card', function () {
    $venue = TenantFixtures::venue();

    $response = $this->actingAs($venue['employee'])->get('/user/profile');

    $response->assertOk();
    $response->assertSee('Moj profil');
    $response->assertSee('Lični podaci');
    $response->assertSee('Aktivne sesije i uređaji');
    $response->assertDontSee('Naziv objekta');
    $response->assertDontSeeLivewire('teams.update-team-name-form');
});

it('renders the redesigned profile page for a super admin, who is authorized for it like any user', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $response = $this->actingAs($admin)->get('/user/profile');

    $response->assertOk();
    $response->assertSee('Moj profil');
    $response->assertSee('Lični podaci');
    $response->assertDontSee('Naziv objekta');
});

it('shows the active two-factor state once it is actually confirmed', function () {
    $otp = new Google2FA;
    $secret = $otp->generateSecretKey();
    $user = User::factory()->owner()->create([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $response = $this->actingAs($user)->get('/user/profile');

    $response->assertOk()->assertSee('Dvofaktorska autentifikacija je aktivna.');
});

it('never renders any blocked Jetstream team-management UI on the profile page', function () {
    $venue = TenantFixtures::venue();

    $response = $this->actingAs($venue['owner'])->get('/user/profile');

    $response->assertOk();
    $response->assertDontSeeLivewire('teams.create-team-form');
    $response->assertDontSeeLivewire('teams.team-member-manager');
    $response->assertDontSeeLivewire('profile.delete-user-form');
});

it('keeps public registration disabled on every redesigned screen', function () {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/login')->assertOk()->assertDontSee('/register');
    $this->get('/forgot-password')->assertOk()->assertDontSee('/register');
});
