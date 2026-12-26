<?php

use Laravel\Fortify\Features;

test('registration is disabled in Fortify', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();
});

test('the registration screen is unavailable', function () {
    $this->get('/register')->assertNotFound();
});

test('a valid public registration cannot create a user or personal team', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'fixture@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('teams', 0);
});
