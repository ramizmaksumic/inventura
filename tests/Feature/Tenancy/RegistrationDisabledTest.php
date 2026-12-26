<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\CreatesNewUsers;

it('blocks the direct registration action and its Fortify binding', function () {
    foreach ([CreatesNewUsers::class, CreateNewUser::class] as $action) {
        expect(fn () => app($action)->create(['name' => 'Guest', 'email' => 'guest@example.test']))
            ->toThrow(AuthorizationException::class);
    }

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('teams', 0);
});

it('renders the landing and authentication pages without registration', function () {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/')->assertOk()->assertSee(route('login'))->assertDontSee('/register');
    $this->get('/login')->assertOk()->assertSee(route('password.request'))->assertDontSee('/register');
});

it('keeps the named routes used by the active pages and login throttling', function () {
    foreach ([
        'landing', 'dashboard', 'profile.show', 'login', 'logout', 'two-factor.login',
        'password.confirm', 'password.request', 'password.email', 'password.update',
        'password.reset', 'products.index', 'inventory.dashboard', 'inventories.create',
        'inventories.date', 'inventory.show',
    ] as $route) {
        expect(Route::has($route))->toBeTrue();
    }

    $login = ['email' => 'limited@example.test', 'password' => 'wrong-password'];
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/login', $login)->assertUnprocessable();
    }
    $this->postJson('/login', $login)->assertTooManyRequests();
});

it('preserves login destination, profile and logout', function () {
    $user = User::factory()->owner()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('inventory.dashboard'));
    $this->get('/dashboard')->assertRedirect('/inventory');
    $this->get('/inventory')->assertOk()->assertDontSee('/teams/');
    $this->get(route('profile.show'))->assertOk()->assertSee('Naziv objekta')
        ->assertSeeLivewire('profile.update-password-form')
        ->assertSeeLivewire('profile.two-factor-authentication-form')
        ->assertSeeLivewire('profile.logout-other-browser-sessions-form')
        ->assertDontSeeLivewire('profile.delete-user-form');
    $this->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});
