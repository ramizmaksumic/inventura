<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

it('checks account status before consuming the second factor', function ($mode) {
    $otp = new Google2FA;
    $secret = $otp->generateSecretKey();
    $user = User::factory()->owner()->create([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
        'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['test-recovery'])),
        'two_factor_confirmed_at' => now(),
        'must_change_password' => $mode === 'temporary',
    ]);
    $this->withSession(['url.intended' => url('/admin')])
        ->postJson('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()->assertJson(['two_factor' => true]);
    $this->assertGuest();
    $challenge = '/two-factor-challenge';
    $recovery = ['recovery_code' => 'test-recovery'];
    if (in_array($mode, ['inactive', 'reset'], true)) {
        $user->forceFill($mode === 'inactive' ? ['is_active' => false] : ['password' => Hash::make('changed-password')])->save();
        $this->postJson($challenge, $recovery)->assertUnprocessable()->assertSessionMissing('login.id');
        $this->assertGuest();
        expect($user->fresh()->recoveryCodes())->toContain('test-recovery');

        return;
    }
    if ($mode === 'otp') {
        $this->postJson($challenge, ['code' => $otp->getCurrentOtp($secret)])
            ->assertNoContent()->assertHeader('Location', url('/inventory'));
    } else {
        $this->post($challenge, $recovery)->assertRedirect($mode === 'temporary' ? '/change-password' : '/inventory');
        expect($user->fresh()->recoveryCodes())->not->toContain('test-recovery');
    }
    $this->assertAuthenticatedAs($user);
})->with(['inactive', 'reset', 'temporary', 'otp', 'recovery']);

it('confines a temporary account to change and logout', function () {
    $user = User::factory()->owner()->create(['must_change_password' => true]);
    $this->withSession(['url.intended' => url('/inventory')])
        ->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/change-password');
    $this->get('/change-password')->assertOk();
    foreach (['/dashboard', '/admin', '/user/profile', '/inventory', '/products', '/access-unavailable'] as $url) {
        $this->get($url)->assertRedirect('/change-password');
    }
    $this->putJson('/user/password', [])->assertForbidden();
    $this->postJson('/livewire/update', [], ['X-Livewire' => 'true'])->assertForbidden();
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();
});

it('rejects invalid credentials without clearing the flag', function ($current, $new, $error) {
    $user = User::factory()->owner()->create(['must_change_password' => true]);
    $this->actingAs($user)->postJson('/change-password', [
        'current_password' => $current, 'password' => $new, 'password_confirmation' => $new,
    ])->assertUnprocessable()->assertJsonValidationErrors($error);
    expect($user->fresh()->must_change_password)->toBeTrue()
        ->and($user->fresh()->password)->toBe($user->password);
})->with([['wrong', 'new-password', 'current_password'], ['password', 'password', 'password']]);

it('changes credentials atomically and invalidates prior session fingerprints', function ($platform) {
    $user = ($platform ? User::factory() : User::factory()->owner())->create([
        'must_change_password' => true, 'is_super_admin' => $platform,
    ]);
    $user->createToken('old');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/change-password');
    $old = session('password_hash_web');
    $id = session()->getId();
    $target = $platform ? '/admin' : '/inventory';
    $this->post('/change-password', [
        'current_password' => 'password', 'password' => 'replacement-password',
        'password_confirmation' => 'replacement-password',
    ])->assertRedirect($target);
    $fresh = $user->fresh();
    expect(Hash::check('replacement-password', $fresh->password))->toBeTrue()
        ->and($fresh->must_change_password)->toBeFalse()
        ->and($fresh->tokens()->count())->toBe(0)
        ->and($fresh->getRememberToken())->not->toBe($user->getRememberToken())
        ->and(session()->getId())->not->toBe($id)
        ->and(session('password_hash_web'))->not->toBe($old);
    $this->get($target)->assertOk();
    $this->withSession(['password_hash_web' => $old])->get($target)->assertRedirect('/login');
    $this->assertGuest();
})->with([true, false]);

it('keeps reset independent of activation and mandatory change', function () {
    $user = User::factory()->owner()->create(['is_active' => false, 'must_change_password' => true]);
    $user->createToken('old');
    $this->post('/reset-password', [
        'token' => Password::broker()->createToken($user), 'email' => $user->email,
        'password' => 'reset-password', 'password_confirmation' => 'reset-password',
    ])->assertSessionHasNoErrors();
    $fresh = $user->fresh();
    expect($fresh->is_active)->toBeFalse()->and($fresh->must_change_password)->toBeTrue()
        ->and(Hash::check('reset-password', $fresh->password))->toBeTrue()
        ->and($fresh->tokens()->count())->toBe(0);
    $this->assertGuest();
});

it('returns a uniform reset link response', function () {
    $user = User::factory()->owner()->create();
    $known = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()->json();
    $this->postJson('/forgot-password', ['email' => 'unknown@example.test'])->assertOk()->assertExactJson($known);
});

it('does not distinguish invalid reset tokens from absent accounts', function () {
    $user = User::factory()->owner()->create();
    $data = ['token' => 'invalid', 'password' => 'synthetic-password'];
    $known = $this->postJson('/reset-password', $data + ['email' => $user->email])->assertUnprocessable()->json();
    $this->postJson('/reset-password', $data + ['email' => 'absent@example.test'])
        ->assertUnprocessable()->assertExactJson($known);
});
