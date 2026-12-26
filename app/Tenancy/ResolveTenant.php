<?php

namespace App\Tenancy;

use App\Enums\AccessRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ResolveTenant
{
    public function resolve(): ?TenantContext
    {
        return TenantContext::current($this);
    }

    /** @return array{userId: int, teamId: ?int, role: AccessRole}|null */
    public function assignmentFor(User $identity): ?array
    {
        if (! $identity->exists) {
            return null;
        }

        $userId = $identity->getKey();
        $user = User::query()->find($userId);
        if (! $user?->is_active) {
            return null;
        }

        // Read the pivot directly so an orphan cannot disappear through a join.
        $owned = DB::table('teams')->where('user_id', $userId)->limit(2)->pluck('id');
        $memberships = DB::table('team_user')->where('user_id', $userId)
            ->limit(2)->get(['team_id', 'role']);

        if ($user->is_super_admin) {
            return $owned->isEmpty() && $memberships->isEmpty()
                ? ['userId' => $userId, 'teamId' => null, 'role' => AccessRole::SuperAdmin]
                : null;
        }

        if ($owned->count() === 1 && $memberships->isEmpty()) {
            return ['userId' => $userId, 'teamId' => $owned->sole(), 'role' => AccessRole::Owner];
        }

        if ($owned->isNotEmpty() || $memberships->count() !== 1) {
            return null;
        }

        $membership = $memberships->sole();
        if ($membership->role !== AccessRole::Employee->value || ! $this->hasValidOwner($membership->team_id)) {
            return null;
        }

        return ['userId' => $userId, 'teamId' => $membership->team_id, 'role' => AccessRole::Employee];
    }

    public function hasValidOwner(int $teamId, bool $lock = false): bool
    {
        return DB::table('teams as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.id', $teamId)
            ->where('u.is_super_admin', false)
            ->whereNotExists(fn ($query) => $query->from('team_user')->whereColumn('user_id', 'u.id')
                ->when($lock, fn ($q) => $q->lockForUpdate()))
            ->whereNotExists(fn ($query) => $query->from('teams as other')
                ->whereColumn('other.user_id', 'u.id')->whereColumn('other.id', '<>', 't.id')
                ->when($lock, fn ($q) => $q->lockForUpdate()))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first(['t.id']) !== null;
    }
}
