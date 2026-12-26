<?php

use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\DeletesUsers;
use Laravel\Jetstream\Features;
use Tests\Support\TenantFixtures;

test('account deletion is disabled before any team is detached', function (string $actor) {
    $venue = TenantFixtures::venue();
    $user = $venue[$actor];
    expect(Features::hasAccountDeletionFeatures())->toBeFalse()
        ->and(fn () => app(DeletesUsers::class)->delete($user))->toThrow(AuthorizationException::class)
        ->and(fn () => $user->delete())->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('users', 2);
    $this->assertDatabaseCount('teams', 1);
    $this->assertDatabaseCount('team_user', 1);
})->with(['owner', 'employee']);

test('even a correct password cannot enable the deletion form', function (string $password) {
    $this->actingAs(TenantFixtures::venue()['owner']);
    $this->delete('/user', ['password' => $password])->assertNotFound();
    $this->assertDatabaseCount('users', 2);
})->with(['password', 'wrong-password']);
