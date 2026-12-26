<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\CreatesTeams;

test('owners cannot create an additional venue', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)->get('/teams/create')->assertNotFound();
    expect($owner->can('create', Team::class))->toBeFalse()
        ->and(fn () => app(CreatesTeams::class)->create($owner, ['name' => 'Extra']))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('teams', 1);
});
