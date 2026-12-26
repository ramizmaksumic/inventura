<?php

use App\Enums\AccessRole;
use App\Models\Team;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TenantFixtures;

it('uses safe boolean defaults and excludes access flags from fill and serialization', function () {
    $user = User::factory()->create()->refresh();
    $flags = ['is_super_admin' => true, 'is_active' => false, 'must_change_password' => true];
    $user->fill($flags)->save();
    $user->refresh();

    foreach ($flags as $key => $attempt) {
        expect($user->isFillable($key))->toBeFalse()
            ->and($user->$key)->toBe(! $attempt)
            ->and($user->toArray())->not->toHaveKey($key);
    }
});

it('resolves only the authenticated identity and never trusts a team pointer', function ($role, $pointer) {
    [$venue, $other] = TenantFixtures::independentVenues();
    $user = $venue[$role];
    $expected = $venue['owner']->current_team_id;
    $wrong = $other['owner']->current_team_id;
    $user->forceFill(['current_team_id' => $pointer ? $wrong : null])->save();
    $this->actingAs($user);
    request()->merge(['team_id' => $wrong, 'is_super_admin' => true, 'role' => 'super_admin']);

    DB::enableQueryLog();
    $context = app(ResolveTenant::class)->resolve();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($context->role)->toBe(AccessRole::from($role))
        ->and($context->teamId)->toBe($expected)
        ->and($context->userId)->toBe($user->id)
        ->and($user->fresh()->current_team_id)->toBe($pointer ? $wrong : null)
        ->and(Gate::allows('access-platform'))->toBeFalse();
    foreach ($queries as $query) {
        expect(strtolower(trim($query['query'])))->toStartWith('select ');
    }
    expect(function () use ($context, $wrong) {
        $context->teamId = $wrong;
    })->toThrow(Error::class);
})->with(['owner', 'employee'])->with([false, true]);

it('scopes the resolver without caching identity or access decisions', function () {
    $resolver = app(ResolveTenant::class);
    expect($resolver->resolve())->toBeNull()->and(app(ResolveTenant::class))->toBe($resolver);
    $user = User::factory()->owner()->create();
    $this->actingAs($user);
    expect($resolver->resolve()->role)->toBe(AccessRole::Owner);
    DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
    expect($resolver->resolve())->toBeNull();
    app()->forgetScopedInstances();
    expect(app(ResolveTenant::class))->not->toBe($resolver);
});

it('gives a standalone administrator only the dedicated platform gate', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);
    $context = app(ResolveTenant::class)->resolve();
    expect($context->role)->toBe(AccessRole::SuperAdmin)
        ->and($context->teamId)->toBeNull()
        ->and(Gate::allows('access-platform'))->toBeTrue()
        ->and(Gate::allows('view', Team::factory()->create()))->toBeFalse()
        ->and(Gate::forUser(User::factory()->owner()->create())->allows('access-platform'))->toBeFalse();
});

it('denies invalid accounts without choosing or repairing a team', function ($scenario) {
    $user = User::factory()->create();
    $venue = Team::factory()->venue()->create();
    $attach = fn ($id, $role = 'employee') => DB::table('team_user')->insert([
        'team_id' => $id, 'user_id' => $user->id, 'role' => $role,
    ]);
    $own = fn () => Team::factory()->create(['user_id' => $user->id]);
    $admin = fn () => $user->forceFill(['is_super_admin' => true])->save();

    // 'multiple teams', 'multiple memberships', 'missing team', 'missing
    // owner', 'conflicted owner' and 'null role' are intentionally absent
    // here: Phase 01.6's UNIQUE/FK/NOT NULL constraints (see
    // 2026_12_25_020100/020200_*.php) now make the database itself reject
    // those states outright, before the resolver ever runs. That is
    // covered separately below, not by this resolver-level test.
    match ($scenario) {
        'no team' => $user->forceFill(['current_team_id' => $venue->id])->save(),
        'both same' => $attach($own()->id),
        'both different' => [$own(), $attach($venue->id)],
        'admin owner' => [$admin(), $own()],
        'admin member' => [$admin(), $attach($venue->id)],
        'inactive admin' => [$admin(), $user->forceFill(['is_active' => false])->save()],
        'inactive employee' => [$attach($venue->id), $user->forceFill(['is_active' => false])->save()],
        'owner with membership' => [$attach($venue->id), $venue->users()->attach($venue->user_id, ['role' => 'employee'])],
        'admin as owner' => [$attach($venue->id), $venue->owner->forceFill(['is_super_admin' => true])->save()],
        'missing user' => DB::table('users')->where('id', $user->id)->delete(),
        default => $attach($venue->id, $scenario),
    };
    $this->actingAs($user);
    $snapshot = fn () => collect(['users', 'teams', 'team_user'])
        ->map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson())->all();
    $before = $snapshot();
    expect(app(ResolveTenant::class)->resolve())->toBeNull()
        ->and(Gate::allows('access-platform'))->toBeFalse()
        ->and($snapshot() === $before)->toBeTrue();
})->with([
    'no team', 'both same', 'both different',
    'admin owner', 'admin member', 'inactive admin', 'inactive employee',
    'owner with membership', 'admin as owner', 'missing user',
    'unknown', 'admin', 'editor', 'Employee',
]);

it('lets the database itself reject dual ownership, orphaned links and invalid roles (Phase 01.6)', function ($scenario) {
    $user = User::factory()->create();
    $venue = Team::factory()->venue()->create();

    $attempt = match ($scenario) {
        'duplicate ownership' => function () use ($user) {
            Team::factory()->create(['user_id' => $user->id]);
            Team::factory()->create(['user_id' => $user->id]);
        },
        'duplicate membership' => function () use ($user) {
            DB::table('team_user')->insert([
                'team_id' => Team::factory()->create()->id, 'user_id' => $user->id,
                'role' => 'employee', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('team_user')->insert([
                'team_id' => Team::factory()->create()->id, 'user_id' => $user->id,
                'role' => 'employee', 'created_at' => now(), 'updated_at' => now(),
            ]);
        },
        'orphaned membership' => fn () => DB::table('team_user')->insert([
            'team_id' => 999999, 'user_id' => $user->id,
            'role' => 'employee', 'created_at' => now(), 'updated_at' => now(),
        ]),
        'orphaned ownership' => fn () => $venue->forceFill(['user_id' => 999999])->save(),
        'conflicting ownership' => fn () => Team::factory()->create(['user_id' => $venue->user_id]),
        'null role' => fn () => DB::table('team_user')->insert([
            'team_id' => $venue->id, 'user_id' => $user->id,
            'role' => null, 'created_at' => now(), 'updated_at' => now(),
        ]),
    };

    expect($attempt)->toThrow(\Illuminate\Database\QueryException::class);
})->with([
    'duplicate ownership', 'duplicate membership', 'orphaned membership',
    'orphaned ownership', 'conflicting ownership', 'null role',
]);
