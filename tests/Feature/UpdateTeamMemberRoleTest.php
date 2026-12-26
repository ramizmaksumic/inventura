<?php

use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Actions\UpdateTeamMemberRole;
use Tests\Support\TenantFixtures;

test('generic role updates cannot change privileges', function (string $actor) {
    $venue = TenantFixtures::venue();
    $team = $venue['owner']->currentTeam;
    $member = $venue['employee'];
    expect(fn () => app(UpdateTeamMemberRole::class)->update($venue[$actor], $team, $member->id, 'admin'))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseHas('team_user', [
        'user_id' => $member->id, 'team_id' => $team->id, 'role' => 'employee',
    ]);
})->with(['owner', 'employee']);
