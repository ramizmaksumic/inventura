<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Laravel\Jetstream\Contracts\InvitesTeamMembers;
use Laravel\Jetstream\Features;
use Tests\Support\TenantFixtures;

test('owners cannot invite members', function () {
    Mail::fake();
    $owner = TenantFixtures::venue()['owner'];
    expect(Features::sendsTeamInvitations())->toBeFalse()
        ->and(fn () => app(InvitesTeamMembers::class)->invite($owner, $owner->currentTeam, 'invite@example.test', 'admin'))
        ->toThrow(AuthorizationException::class);
    Mail::assertNothingSent();
    $this->assertDatabaseCount('team_invitations', 0);
});

test('the legacy cancellation endpoint cannot remove existing invitations', function () {
    $owner = TenantFixtures::venue()['owner'];
    $invite = $owner->currentTeam->teamInvitations()->create(['email' => 'invite@example.test']);
    $this->actingAs($owner)->delete('/team-invitations/'.$invite->id)->assertNotFound();
    $this->assertDatabaseHas('team_invitations', ['id' => $invite->id]);
});
