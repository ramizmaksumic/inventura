<?php

use App\Models\User;
use Tests\Support\TenantFixtures;

it('creates two independent venues with one owner and one employee each', function () {
    [$a, $b] = TenantFixtures::independentVenues();

    foreach ([[$a, $b], [$b, $a]] as [$local, $other]) {
        $owner = $local['owner'];
        $employee = $local['employee'];
        $team = $owner->currentTeam;

        expect($owner->ownedTeams)->toHaveCount(1)
            ->and($owner->teams)->toBeEmpty()
            ->and($team->personal_team)->toBeFalse()
            ->and($employee->ownedTeams)->toBeEmpty()
            ->and($employee->teams)->toHaveCount(1)
            ->and($employee->current_team_id)->toBe($team->id)
            ->and($employee->belongsToTeam($other['owner']->currentTeam))->toBeFalse();

        $this->assertDatabaseHas('team_user', [
            'user_id' => $employee->id, 'team_id' => $team->id, 'role' => 'employee',
        ]);
    }
});

it('represents a user without any team', function () {
    $user = User::factory()->withoutTeam()->create();
    expect($user->current_team_id)->toBeNull()->and($user->allTeams())->toBeEmpty();
});

// "represents legacy ownership of a personal team and a selected venue"
// (dual ownership of real users 1 — Kafe Ramiz + Test kafe) was removed in
// Phase 01.6: the real conflict was resolved (Kafe Ramiz deleted) and
// UNIQUE(teams.user_id) now makes that state impossible to construct at
// all. See tests\Feature\Tenancy\ResolveTenantTest.php for the test that
// the database itself rejects it.
