<?php

namespace App\Tenancy;

use App\Enums\AccessRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final readonly class TenantContext
{
    private function __construct(
        public int $userId,
        public ?int $teamId,
        public AccessRole $role,
    ) {}

    public static function current(ResolveTenant $resolver): ?self
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        $assignment = $resolver->assignmentFor($user);

        return $assignment === null ? null : new self(...$assignment);
    }
}
