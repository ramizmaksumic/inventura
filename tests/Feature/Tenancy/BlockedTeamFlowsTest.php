<?php

use App\Enums\AccessRole;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use App\Tenancy\ValidateAssignment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Laravel\Jetstream\Contracts\AddsTeamMembers;
use Laravel\Jetstream\Contracts\DeletesTeams;
use Laravel\Jetstream\Contracts\DeletesUsers;
use Laravel\Jetstream\Contracts\UpdatesTeamNames;
use Laravel\Jetstream\Http\Controllers\TeamInvitationController;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\TenantFixtures;

it('does not register obsolete Jetstream routes or allow switching to another venue', function () {
    $owner = User::factory()->owner()->create();
    $other = TenantFixtures::venue()['owner']->currentTeam;
    foreach (['teams.create', 'teams.show', 'current-team.update', 'team-invitations.accept'] as $name) {
        expect(Route::has($name))->toBeFalse();
    }
    $this->actingAs($owner)->get('/teams/'.$other->id)->assertNotFound();
    $this->put('/current-team', ['team_id' => $other->id])->assertNotFound();
    expect($owner->switchTeam($other))->toBeFalse()
        ->and($owner->fresh()->current_team_id)->toBe($owner->current_team_id);
});

it('does not select a personal team when the pointer is null', function () {
    $user = User::factory()->withPersonalTeam()->create();
    expect($user->currentTeam)->toBeNull()->and($user->fresh()->current_team_id)->toBeNull();
});

it('blocks direct addition and preserves a previously signed invitation', function () {
    $owner = User::factory()->owner()->create();
    $guest = User::factory()->create();
    $team = $owner->currentTeam;
    $invite = $team->teamInvitations()->create(['email' => $guest->email, 'role' => 'admin']);
    $url = url('/team-invitations/'.$invite->id);
    $signed = $url.'?signature='.hash_hmac('sha256', $url, config('app.key'));
    expect(URL::hasValidSignature(Illuminate\Http\Request::create($signed)))->toBeTrue();
    $this->actingAs($guest)->get($signed)->assertNotFound();
    expect(fn () => app(AddsTeamMembers::class)->add($owner, $team, $guest->email, 'admin'))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(TeamInvitationController::class)->accept(request(), $invite->id))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('team_user', 0);
    $this->assertDatabaseHas('team_invitations', ['id' => $invite->id]);
});

it('refuses legacy Livewire components before any action', function ($alias) {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);
    Livewire::test($alias, ['team' => $owner->currentTeam])->assertForbidden();
})->with(['teams.create-team-form', 'teams.delete-team-form', 'teams.team-member-manager', 'profile.delete-user-form']);

it('preserves the complete history when deletion is attempted', function () {
    ['owner' => $owner, 'employee' => $member] = TenantFixtures::venue();
    $team = $owner->currentTeam;
    $product = Product::create(['team_id' => $team->id, 'name' => 'Voda']);
    $inventory = Inventory::create([
        'team_id' => $team->id, 'inventory_date' => '2026-12-25', 'created_by' => $member->id,
    ]);
    $inventory->items()->create(['product_id' => $product->id, 'quantity' => 12]);
    $snapshot = fn () => collect(['users', 'teams', 'team_user', 'products', 'inventories', 'inventory_items'])
        ->map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson())->all();
    $before = $snapshot();
    foreach ([$owner, $member] as $user) {
        expect(fn () => app(DeletesUsers::class)->delete($user))->toThrow(AuthorizationException::class);
    }
    expect(fn () => app(DeletesTeams::class)->delete($team))->toThrow(AuthorizationException::class)
        ->and($snapshot() === $before)->toBeTrue();
});

it('rejects a previously issued membership snapshot before invitation cancellation', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);
    $invite = $owner->currentTeam->teamInvitations()->create(['email' => 'legacy@example.test']);
    $manager = Livewire::new('teams.team-member-manager');
    $manager->mount($owner->currentTeam);
    $context = new \Livewire\Mechanisms\HandleComponents\ComponentContext($manager);
    \Livewire\trigger('dehydrate', $manager, $context);
    $context->addMemo('locale', app()->getLocale());
    $context->addMemo('children', []);
    $snapshot = Livewire::snapshot($manager, $context);

    expect(fn () => Livewire::update($snapshot, [], [
        ['method' => 'cancelTeamInvitation', 'params' => [$invite->id], 'path' => ''],
    ]))->toThrow(function (HttpException $error) {
        expect($error->getStatusCode())->toBe(403);
    });
    $this->assertDatabaseHas('team_invitations', ['id' => $invite->id]);
});

it('blocks web operations for the inactive account only and permits logout', function () {
    ['owner' => $owner, 'employee' => $employee] = TenantFixtures::venue();
    $owner->forceFill(['is_active' => false])->save();
    $this->actingAs($owner)->get('/products')->assertForbidden();
    $this->assertGuest();
    $this->actingAs($owner)->get('/user/profile')->assertForbidden();
    $this->actingAs($owner)->post('/logout')->assertRedirect();
    $this->assertGuest();
    $this->actingAs($employee)->get('/user/profile')->assertOk()->assertDontSee('Naziv objekta');
    $this->get('/products')->assertOk();
});

it('keeps employee access but denies an inactive owner and new assignments', function () {
    ['owner' => $owner, 'employee' => $employee] = TenantFixtures::venue();
    $team = $owner->currentTeam;
    $this->actingAs($owner);
    $form = Livewire::test('teams.update-team-name-form', ['team' => $team])->set('state.name', 'Blocked');
    DB::table('users')->where('id', $owner->id)->update(['is_active' => false]);
    $form->call('updateTeamName')->assertForbidden();
    expect(app(ResolveTenant::class)->resolve())->toBeNull()
        ->and(fn () => app(UpdatesTeamNames::class)->update($owner, $team, ['name' => 'Blocked']))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(ValidateAssignment::class)->assertAssignable(User::factory()->create(), AccessRole::Employee, $team->id))
        ->toThrow(DomainException::class)
        ->and($team->fresh()->name)->toBe($team->name);
    $this->actingAs($employee);
    $context = app(ResolveTenant::class)->resolve();
    expect($context->role)->toBe(AccessRole::Employee)->and($context->teamId)->toBe($team->id);
});
