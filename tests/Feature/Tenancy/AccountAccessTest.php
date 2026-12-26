<?php

use App\Livewire\Products\Index;
use App\Models\Product;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

it('routes tenant users by proven assignment even with a foreign pointer', function ($role) {
    [$first, $second] = TenantFixtures::independentVenues();
    $user = $first[$role];
    $foreign = $second['owner']->currentTeam->id;
    Product::create(['team_id' => $foreign, 'name' => 'ForeignDrink']);
    Product::create(['team_id' => $first['owner']->currentTeam->id, 'name' => 'LocalDrink']);
    $user->forceFill(['current_team_id' => $foreign])->save();
    if ($role === 'employee') {
        $first['owner']->forceFill(['is_active' => false])->save();
    }

    $this->withSession(['url.intended' => url('/admin')])
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/inventory')->assertSessionMissing('url.intended');
    $this->get('/dashboard')->assertRedirect('/inventory');
    $this->get('/inventory')->assertOk();
    $this->get('/products')->assertOk()->assertSee('LocalDrink')->assertDontSee('ForeignDrink');
    $this->get('/admin')->assertForbidden();
    expect($user->fresh()->current_team_id)->toBe($foreign)->and(Product::count())->toBe(2);
})->with(['owner', 'employee']);

it('separates platform access from venue routes', function () {
    $user = User::factory()->create(['is_super_admin' => true]);
    $this->withSession(['url.intended' => url('/inventory')])
        ->postJson('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()->assertJson(['two_factor' => false, 'redirect' => url('/admin')]);
    $this->get('/dashboard')->assertRedirect('/admin');
    $this->get('/admin')->assertOk();
    foreach (['/products', '/inventory', '/inventories/create', '/inventories/date'] as $path) {
        $this->get($path)->assertForbidden();
    }
});

it('leaves ambiguous accounts on a neutral page with logout', function ($ownerAndEmployee) {
    $user = User::factory()->create();
    if ($ownerAndEmployee) {
        // Owner of one venue AND employee of another: Phase 01.6's
        // UNIQUE(teams.user_id)/UNIQUE(team_user.user_id) make dual
        // ownership or dual membership impossible to construct at all, but
        // owning one venue while also being a member of a different one
        // is still a real ambiguous combination the resolver must reject.
        Team::factory()->create(['user_id' => $user->id]);
        DB::table('team_user')->insert([
            'team_id' => Team::factory()->create()->id,
            'user_id' => $user->id,
            'role' => 'employee',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/access-unavailable');
    foreach (['/dashboard', '/inventory', '/admin', '/user/profile'] as $path) {
        $this->get($path)->assertRedirect('/access-unavailable');
    }
    $this->get('/access-unavailable')->assertOk()->assertSee('Odjava');
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();
    expect(Team::count())->toBe($ownerAndEmployee ? 2 : 0);
})->with([true, false]);

it('rejects inactive credentials and remembered identities', function () {
    $user = User::factory()->owner()->create(['is_active' => false]);
    $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertUnprocessable()->assertJsonPath('errors.email.0', trans('auth.failed'));
    $this->assertGuest();
    $guard = Auth::guard('web');
    $cookie = implode('|', [$user->id, $user->getRememberToken(), $guard->hashPasswordForCookie($user->password)]);
    $this->withCookie($guard->getRecallerName(), $cookie)->get('/inventory')->assertForbidden();
    $this->assertGuest();
});

it('rechecks an authenticated session after account or ownership changes', function ($inactive) {
    $user = User::factory()->owner()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/inventory');
    if ($inactive) {
        $user->forceFill(['is_active' => false])->save();
        $this->get('/inventory')->assertForbidden();
        $this->assertGuest();
    } else {
        // Becomes newly ambiguous mid-session by also joining another
        // venue as an employee (owning one venue already).
        DB::table('team_user')->insert([
            'team_id' => Team::factory()->create()->id,
            'user_id' => $user->id,
            'role' => 'employee',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->get('/inventory')->assertRedirect('/access-unavailable');
    }
})->with([true, false]);

it('rejects stale Livewire forms before any write', function ($change) {
    [$first, $other] = TenantFixtures::independentVenues();
    $user = $first['employee'];
    $this->actingAs($user);
    $form = Livewire::test(Index::class)->set('name', 'BlockedDrink');
    $pivot = DB::table('team_user')->where('user_id', $user->id);
    match ($change) {
        'removed' => $pivot->delete(),
        'moved' => $pivot->update(['team_id' => $other['owner']->currentTeam->id]),
        'inactive' => $user->forceFill(['is_active' => false])->save(),
        'temporary' => $user->forceFill(['must_change_password' => true])->save(),
    };
    $form->call('save')->assertForbidden();
    $this->assertDatabaseCount('products', 0);
})->with(['removed', 'moved', 'inactive', 'temporary']);

it('rechecks token access', function ($field, $value) {
    $user = User::factory()->owner()->create([$field => $value]);
    $this->withToken($user->createToken('test')->plainTextToken)->getJson('/api/user')->assertForbidden();
})->with([['is_active', false], ['must_change_password', true]]);
