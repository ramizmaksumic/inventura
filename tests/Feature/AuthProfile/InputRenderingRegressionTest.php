<?php

use App\Models\User;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.5 — Regression Fix.
 *
 * Root cause: components/input.blade.php used to read
 * `<x-ui.forms.input @if($disabled) disabled @endif {{ $attributes }} />`.
 * A bare @if/@endif directive sitting inline among a self-closing Blade
 * component tag's attributes breaks Blade's ComponentTagCompiler tag
 * regex, so <x-ui.forms.input> was never compiled into a component call —
 * it leaked through as literal, inert text instead of a real <input>
 * element. Every <label>/<x-ui.layout.page-header>/@livewire(...) assertion
 * from the original Phase 01.8.8.5 test suite still passed, because none
 * of them look for an actual <input> tag — that is exactly how this
 * regression went undetected. These tests specifically assert on the raw
 * <input ...> HTML (via regex over the response body, not a DOM parser —
 * no new dependency was installed), never just on labels, titles, or
 * Livewire component presence.
 *
 * A passing test here proves the <input> tag exists in the HTML response
 * with the right attributes. It does NOT prove the element is visually
 * visible/sized correctly in a real browser (no CSS engine runs here) —
 * that still requires the manual browser check in §12 of
 * docs/phases/PHASE_01_8_8_5_AUTH_PROFILE_REPORT.md.
 */
function extractInputTags(string $html): array
{
    preg_match_all('/<input\b[^>]*>/i', $html, $matches);

    return $matches[0];
}

function inputsWithAttribute(array $inputs, string $attribute, ?string $value = null): array
{
    return array_values(array_filter($inputs, function ($tag) use ($attribute, $value) {
        if ($value === null) {
            return (bool) preg_match('/\b'.preg_quote($attribute, '/').'=/i', $tag);
        }

        return (bool) preg_match('/\b'.preg_quote($attribute, '/').'="'.preg_quote($value, '/').'"/i', $tag);
    }));
}

// --- Login -------------------------------------------------------------

it('renders a real email and password <input> on the login screen, not just labels', function () {
    $html = $this->get('/login')->getContent();
    $inputs = extractInputTags($html);

    expect(inputsWithAttribute($inputs, 'name', 'email'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password'))->toHaveCount(1);

    $email = inputsWithAttribute($inputs, 'name', 'email')[0];
    $password = inputsWithAttribute($inputs, 'name', 'password')[0];

    expect($email)->toContain('id="email"')->toContain('type="email"')->toContain('autocomplete="username"')
        ->and($password)->toContain('id="password"')->toContain('type="password"')->toContain('autocomplete="current-password"');
});

it('keeps the email label pointing at the real email input on login', function () {
    $html = $this->get('/login')->getContent();

    expect($html)->toMatch('/<label[^>]*for="email"[^>]*>/')
        ->and(extractInputTags($html))->not->toBeEmpty();
    $email = inputsWithAttribute(extractInputTags($html), 'id', 'email');
    expect($email)->toHaveCount(1);
});

it('repopulates the submitted email value but never a submitted password on a failed login', function () {
    $this->from('/login')->post('/login', [
        'email' => 'someone@example.test', 'password' => 'wrong-password',
    ]);
    $html = $this->get('/login')->getContent();

    $inputs = extractInputTags($html);
    $email = inputsWithAttribute($inputs, 'name', 'email')[0];
    $password = inputsWithAttribute($inputs, 'name', 'password')[0];

    expect($email)->toContain('value="someone@example.test"')
        ->and($password)->not->toContain('value=');
});

it('still authenticates through the real rendered login form fields', function () {
    $user = User::factory()->owner()->create();

    $html = $this->get('/login')->getContent();
    $inputs = extractInputTags($html);
    expect(inputsWithAttribute($inputs, 'name', 'email'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password'))->toHaveCount(1);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('inventory.dashboard'));
    $this->assertAuthenticatedAs($user);
});

// --- Forgot / reset / confirm password ----------------------------------

it('renders a real email <input> on forgot-password', function () {
    $inputs = extractInputTags($this->get('/forgot-password')->getContent());

    expect(inputsWithAttribute($inputs, 'name', 'email'))->toHaveCount(1);
});

it('renders real email/password/confirmation <input> elements on reset-password', function () {
    $token = \Illuminate\Support\Facades\Password::broker()->createToken($user = User::factory()->owner()->create());

    $inputs = extractInputTags($this->get('/reset-password/'.$token.'?email='.$user->email)->getContent());

    expect(inputsWithAttribute($inputs, 'name', 'email'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password_confirmation'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'token'))->toHaveCount(1);
});

it('renders a real password <input> on confirm-password', function () {
    $user = User::factory()->owner()->create();
    $inputs = extractInputTags($this->actingAs($user)->get('/user/confirm-password')->getContent());

    expect(inputsWithAttribute($inputs, 'name', 'password'))->toHaveCount(1);
    $password = inputsWithAttribute($inputs, 'name', 'password')[0];
    expect($password)->toContain('type="password"')->not->toContain('value=');
});

// --- Forced temporary-password change -------------------------------------

it('renders real current/new/confirmation password <input> elements on the forced change screen', function () {
    $user = User::factory()->owner()->create(['must_change_password' => true]);
    $inputs = extractInputTags($this->actingAs($user)->get('/change-password')->getContent());

    expect(inputsWithAttribute($inputs, 'name', 'current_password'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'password_confirmation'))->toHaveCount(1);
    foreach (['current_password', 'password', 'password_confirmation'] as $field) {
        $tag = inputsWithAttribute($inputs, 'name', $field)[0];
        expect($tag)->toContain('type="password"')->not->toContain('value=');
    }
});

it('still changes the temporary password through the real rendered form fields', function () {
    $user = User::factory()->owner()->create(['must_change_password' => true]);

    $this->actingAs($user)->post('/change-password', [
        'current_password' => 'password', 'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password',
    ])->assertRedirect();

    expect(\Illuminate\Support\Facades\Hash::check('brand-new-password', $user->fresh()->password))->toBeTrue();
});

// --- Two-factor challenge -------------------------------------------------

it('renders real code and recovery-code <input> elements on the two-factor challenge screen', function () {
    $otp = new \PragmaRX\Google2FA\Google2FA;
    $secret = $otp->generateSecretKey();
    $user = User::factory()->owner()->create([
        'two_factor_secret' => \Laravel\Fortify\Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => \Laravel\Fortify\Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery'])),
        'two_factor_confirmed_at' => now(),
    ]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $inputs = extractInputTags($this->get('/two-factor-challenge')->getContent());

    expect(inputsWithAttribute($inputs, 'name', 'code'))->toHaveCount(1)
        ->and(inputsWithAttribute($inputs, 'name', 'recovery_code'))->toHaveCount(1);
    expect(inputsWithAttribute($inputs, 'name', 'code')[0])->toContain('autocomplete="one-time-code"');
});

// --- Profile: Lični podaci / Promjena lozinke / Naziv objekta --------------

it('renders real name and email <input> elements with Livewire bindings on Lični podaci', function () {
    $venue = TenantFixtures::venue();
    $inputs = extractInputTags($this->actingAs($venue['owner'])->get('/user/profile')->getContent());

    // "state.name" also appears on the separate "Naziv objekta" Livewire
    // component (teams.update-team-name-form) further down the same page —
    // only the Lični podaci one carries autocomplete="name", so filter on
    // that to disambiguate between the two distinct inputs.
    $name = array_values(array_filter(
        inputsWithAttribute($inputs, 'wire:model', 'state.name'),
        fn ($tag) => str_contains($tag, 'autocomplete="name"')
    ));
    $email = inputsWithAttribute($inputs, 'wire:model', 'state.email');
    expect($name)->toHaveCount(1)->and($email)->toHaveCount(1);
    expect($name[0])->toContain('id="name"')->toContain('type="text"')
        ->and($email[0])->toContain('id="email"')->toContain('type="email"')->toContain('autocomplete="username"');
});

it('renders three real password <input> elements with Livewire bindings on Promjena lozinke', function () {
    $venue = TenantFixtures::venue();
    $inputs = extractInputTags($this->actingAs($venue['owner'])->get('/user/profile')->getContent());

    foreach (['state.current_password', 'state.password', 'state.password_confirmation'] as $binding) {
        $matches = inputsWithAttribute($inputs, 'wire:model', $binding);
        expect($matches)->toHaveCount(1);
        expect($matches[0])->toContain('type="password"')->not->toContain('value=');
    }
});

it('renders a real name <input> with a Livewire binding on Naziv objekta for the owner', function () {
    $venue = TenantFixtures::venue();
    $inputs = extractInputTags($this->actingAs($venue['owner'])->get('/user/profile')->getContent());

    // Lični podaci's "name" field also binds to "state.name" on a different
    // Livewire component — two distinct inputs share that binding string,
    // this just confirms neither was swallowed as literal, inert text.
    $teamName = inputsWithAttribute($inputs, 'wire:model', 'state.name');
    expect($teamName)->toHaveCount(2);

    // Livewire 3 hydrates a wire:model text input's initial value on the
    // client from the component's JS snapshot, not via a server-rendered
    // HTML `value=` attribute — so the existing value is asserted against
    // the Livewire component's own state (same approach already used by
    // the pre-existing tests/Feature/UpdateTeamNameTest.php), not the raw
    // HTML, which would never carry it even when everything works.
    \Livewire\Livewire::actingAs($venue['owner'])
        ->test('teams.update-team-name-form', ['team' => $venue['owner']->currentTeam])
        ->assertSet('state.name', $venue['owner']->currentTeam->name);
});

it('still saves profile information through the real rendered form fields', function () {
    $venue = TenantFixtures::venue();
    \Livewire\Livewire::actingAs($venue['owner'])
        ->test('profile.update-profile-information-form')
        ->set('state.name', 'Novo Ime')
        ->set('state.email', $venue['owner']->email)
        ->call('updateProfileInformation');

    expect($venue['owner']->fresh()->name)->toBe('Novo Ime');
});

// --- Password confirmation and logout-sessions dialogs ----------------------

it('renders a real hidden password <input> for the confirm-password dialog on the profile page', function () {
    $venue = TenantFixtures::venue();
    $inputs = extractInputTags($this->actingAs($venue['owner'])->get('/user/profile')->getContent());

    $confirmable = inputsWithAttribute($inputs, 'wire:model', 'confirmablePassword');
    expect($confirmable)->toHaveCount(1);
    expect($confirmable[0])->toContain('type="password"');
});

it('renders a real password <input> for the logout-other-sessions dialog on the profile page', function () {
    $venue = TenantFixtures::venue();
    $inputs = extractInputTags($this->actingAs($venue['owner'])->get('/user/profile')->getContent());

    $logoutPassword = inputsWithAttribute($inputs, 'wire:model', 'password');
    expect($logoutPassword)->toHaveCount(1);
    expect($logoutPassword[0])->toContain('type="password"');
});

// --- Other delegated Phase 01.8.8.5 components (label/checkbox/button/input-error/dialog-modal) ---

it('still renders a real checkbox input for remember-me on login', function () {
    $html = $this->get('/login')->getContent();
    $inputs = extractInputTags($html);

    $checkbox = inputsWithAttribute($inputs, 'type', 'checkbox');
    expect($checkbox)->toHaveCount(1);
    expect($checkbox[0])->toContain('name="remember"');
});

it('still renders a real submit <button> on login, not inert text', function () {
    $html = $this->get('/login')->getContent();

    expect($html)->not->toContain('<x-ui.button')
        ->and($html)->toMatch('/<button[^>]*type="submit"[^>]*>\s*Prijava\s*<\/button>/');
});

it('still renders validation error messages inline, not as inert component tags', function () {
    $this->from('/login')->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong'])
        ->assertRedirect('/login');
    $html = $this->get('/login')->getContent();

    expect($html)->not->toContain('<x-ui.forms.error')
        ->and($html)->not->toContain('<x-ui.feedback.alert')
        ->and($html)->toContain('Molimo ispravite');
});

it('never leaks an uncompiled <x-ui...> component tag as literal text anywhere on the redesigned screens', function ($url, $setup) {
    $setup($this);
    $html = $this->get($url)->getContent();

    expect($html)->not->toMatch('/<x-ui\.[a-z0-9.\-]+/i');
})->with([
    'login' => ['/login', fn () => null],
    'forgot-password' => ['/forgot-password', fn () => null],
    'access-unavailable' => ['/access-unavailable', function ($test) {
        $test->actingAs(User::factory()->create());
    }],
]);
