<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\DeletesTeams;

test('personal and regular venues cannot be deleted or purged', function (bool $personal) {
    $owner = ($personal ? User::factory()->withPersonalTeam() : User::factory()->owner())->create();
    $team = $owner->ownedTeams()->sole();
    expect($owner->can('delete', $team))->toBeFalse()
        ->and(fn () => app(DeletesTeams::class)->delete($team))->toThrow(AuthorizationException::class)
        ->and(fn () => $team->purge())->toThrow(AuthorizationException::class)
        ->and(fn () => $team->delete())->toThrow(AuthorizationException::class);
    $this->assertDatabaseHas('teams', ['id' => $team->id]);
})->with([true, false]);
