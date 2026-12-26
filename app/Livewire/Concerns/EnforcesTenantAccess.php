<?php

namespace App\Livewire\Concerns;

use App\Enums\AccessRole;
use App\Tenancy\ResolveTenant;
use App\Tenancy\TenantContext;

/**
 * Shared tenant/role enforcement for the business Livewire components.
 *
 * Livewire calls boot{TraitBasename}() on every mount AND every subsequent
 * hydrate (see SupportLifecycleHooks::callTraitHook), so the context here is
 * re-resolved on every request — never cached in a public property.
 *
 * Until Phase 01.6, this trait had a second "legacy" branch (active when
 * AccessControlServiceProvider was not yet registered for the real
 * application) that fell back to the original currentTeam pointer. That
 * branch was removed once the Phase 01.6 data cleanup and DB constraints
 * made it safe to always resolve tenancy strictly — see
 * docs/phases/PHASE_01_6_VERIFICATION.md.
 */
trait EnforcesTenantAccess
{
    protected ?TenantContext $tenant = null;

    public function bootEnforcesTenantAccess(ResolveTenant $resolver): void
    {
        $this->tenant = $resolver->resolve();

        abort_unless($this->tenant?->teamId !== null, 403);
    }

    protected function tenantTeamId(): int
    {
        return $this->tenant->teamId;
    }

    protected function tenantRole(): AccessRole
    {
        return $this->tenant->role;
    }

    protected function isOwner(): bool
    {
        return $this->tenantRole() === AccessRole::Owner;
    }

    protected function isEmployee(): bool
    {
        return $this->tenantRole() === AccessRole::Employee;
    }

    protected function authorizeTenant(string $ability, mixed $arguments = []): void
    {
        $this->authorize($ability, $arguments);
    }
}
