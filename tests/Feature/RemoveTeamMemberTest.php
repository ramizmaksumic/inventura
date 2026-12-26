<?php

use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\RemovesTeamMembers;
use Tests\Support\TenantFixtures;

test('legacy removal preserves membership for owner and non-owner requests', function (string $role) {
    ['owner' => $owner, 'employee' => $member] = $venue = TenantFixtures::venue();
    $team = $owner->currentTeam;
    expect($venue[$role]->can('removeTeamMember', $team))->toBeFalse()
        ->and(fn () => app(RemovesTeamMembers::class)->remove($venue[$role], $team, $member))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $team->removeUser($member))->toThrow(AuthorizationException::class);
    $this->assertDatabaseHas('team_user', ['team_id' => $team->id, 'user_id' => $member->id]);
})->with(['owner', 'employee']);
