<?php

use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\RemovesTeamMembers;
use Tests\Support\TenantFixtures;

test('neither owner nor employee can leave a venue', function (string $role) {
    $venue = TenantFixtures::venue();
    $actor = $venue[$role];
    expect(fn () => app(RemovesTeamMembers::class)->remove($actor, $actor->currentTeam, $actor))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('team_user', 1);
    expect($actor->fresh()->current_team_id)->toBe($actor->current_team_id);
})->with(['owner', 'employee']);
