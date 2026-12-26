<?php

namespace App\Tenancy;

use App\Enums\AccessRole;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class ValidateAssignment
{
    public function __construct(private ResolveTenant $resolver) {}

    /**
     * Validate a first assignment. The caller must perform the write in the
     * same transaction. Ownership is validated before creating the new team.
     */
    public function assertAssignable(User $candidate, AccessRole $role, ?int $teamId = null): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Assignment requires an active transaction.');
        }

        $employee = $role === AccessRole::Employee;
        if (! $candidate->exists || $employee !== ($teamId !== null)) {
            throw new DomainException('Invalid assignment.');
        }

        $ids = [$candidate->getKey()];
        if ($employee) {
            $ownerId = DB::table('teams')->where('id', $teamId)->value('user_id');
            if ($ownerId === null) {
                throw new DomainException('Invalid assignment.');
            }
            $ids[] = $ownerId;
        }

        $users = User::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
        $user = $users->find($candidate->getKey());

        if (! $user?->is_active || $user->is_super_admin
            || DB::table('teams')->where('user_id', $user->id)->lockForUpdate()->first()
            || DB::table('team_user')->where('user_id', $user->id)->lockForUpdate()->first()) {
            throw new DomainException('Invalid assignment.');
        }

        // An existing employee may work while the owner is inactive, but new assignments are blocked.
        if ($employee && (! $users->find($ownerId)?->is_active
            || DB::table('teams')->where('id', $teamId)->lockForUpdate()->value('user_id') !== $ownerId
            || ! $this->resolver->hasValidOwner($teamId, lock: true))) {
            throw new DomainException('Invalid assignment.');
        }
    }
}
