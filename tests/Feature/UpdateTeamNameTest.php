<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\UpdatesTeamNames;
use Laravel\Jetstream\Http\Livewire\UpdateTeamNameForm;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

test('an active owner can update only the name of their own venue', function () {
    $this->actingAs($user = User::factory()->owner()->create());
    Livewire::test(UpdateTeamNameForm::class, ['team' => $user->currentTeam])
        ->set('state.name', 'Novi naziv')->call('updateTeamName')->assertHasNoErrors();
    expect($user->ownedTeams()->sole()->name)->toBe('Novi naziv');
});

test('employees and unrelated owners cannot rename the venue', function () {
    $venue = TenantFixtures::venue();
    $team = $venue['owner']->currentTeam;
    foreach ([$venue['employee'], User::factory()->owner()->create()] as $user) {
        expect(fn () => app(UpdatesTeamNames::class)->update($user, $team, ['name' => 'No']))
            ->toThrow(AuthorizationException::class);
        $this->actingAs($user)->get('/user/profile')->assertOk();
        Livewire::test(UpdateTeamNameForm::class, ['team' => $team])->assertForbidden();
    }
    expect($team->fresh()->name)->toBe($team->name);
});
