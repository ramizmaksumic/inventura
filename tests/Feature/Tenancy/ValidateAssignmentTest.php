<?php

use App\Enums\AccessRole;
use App\Models\Team;
use App\Models\User;
use App\Tenancy\ValidateAssignment;
use Illuminate\Support\Facades\DB;
use Tests\Support\TenantFixtures;

it('allows an eligible first assignment without writing it', function (AccessRole $role) {
    $user = User::factory()->withoutTeam()->create();
    $teamId = $role === AccessRole::Employee ? User::factory()->owner()->create()->current_team_id : null;
    DB::transaction(fn () => app(ValidateAssignment::class)->assertAssignable($user, $role, $teamId));
    expect($user->fresh()->allTeams())->toBeEmpty()->and($user->fresh()->is_super_admin)->toBeFalse();
})->with(AccessRole::cases());

it('rejects conflicting assignments even for stale user models', function (AccessRole $role) {
    $venue = TenantFixtures::venue();
    $teamId = $role === AccessRole::Employee ? $venue['owner']->current_team_id : null;
    $admin = User::factory()->create();
    DB::table('users')->where('id', $admin->id)->update(['is_super_admin' => true]);
    foreach ([$venue['owner'], $venue['employee'], $admin, User::factory()->create(['is_active' => false])] as $user) {
        expect(fn () => app(ValidateAssignment::class)->assertAssignable($user, $role, $teamId))
            ->toThrow(DomainException::class);
    }
})->with(AccessRole::cases());

it('requires a valid target exclusively for employee assignments', function () {
    $candidate = User::factory()->create();
    // An owner who is also a member elsewhere is not a valid Owner target
    // for a new Employee assignment. Phase 01.6's UNIQUE(teams.user_id)
    // makes dual ownership itself impossible to construct, but an
    // owner+membership conflict across the two separate tables still is.
    $owner = User::factory()->owner()->create();
    DB::table('team_user')->insert([
        'team_id' => Team::factory()->create()->id,
        'user_id' => $owner->id,
        'role' => 'employee',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $team = $owner->current_team_id;
    $validator = app(ValidateAssignment::class);
    expect(fn () => $validator->assertAssignable($candidate, AccessRole::Employee))->toThrow(DomainException::class)
        ->and(fn () => $validator->assertAssignable($candidate, AccessRole::Employee, 999999))->toThrow(DomainException::class)
        ->and(fn () => $validator->assertAssignable($candidate, AccessRole::Employee, $team))->toThrow(DomainException::class)
        ->and(fn () => $validator->assertAssignable($candidate, AccessRole::Owner, $team))->toThrow(DomainException::class)
        ->and(fn () => $validator->assertAssignable($candidate, AccessRole::SuperAdmin, $team))->toThrow(DomainException::class);
});
