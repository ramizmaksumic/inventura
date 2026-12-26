<?php

namespace App\Policies;

use App\Enums\AccessRole;
use App\Models\Inventory;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventoryPolicy
{
    use HandlesAuthorization;

    /**
     * Owner and Employee may both browse the history of their own venue.
     */
    public function viewAny(User $user): bool
    {
        return $this->assignment($user) !== null;
    }

    public function view(User $user, Inventory $inventory): bool
    {
        $assignment = $this->assignment($user);

        return $assignment !== null && $assignment['teamId'] === $inventory->team_id;
    }

    /**
     * Owner and Employee may both create and complete an inventory count,
     * per PROJECT_SPECIFICATION.md 4.4.
     */
    public function create(User $user): bool
    {
        return $this->assignment($user) !== null;
    }

    /**
     * Stock valuation (quantity x purchase price) is Owner-only, per
     * PROJECT_SPECIFICATION.md 4.4 ("Pregled vrijednosti zaliha": Owner da,
     * Employee "-"). This is distinct from the operational financial
     * result of a single inventory, which both roles may see once a
     * reliable methodology exists (Phase 05).
     */
    public function viewStockValuation(User $user, Inventory $inventory): bool
    {
        $assignment = $this->assignment($user);

        return ($assignment['role'] ?? null) === AccessRole::Owner
            && $assignment['teamId'] === $inventory->team_id;
    }

    /**
     * The caller's venue assignment, or null for anyone without one —
     * including a standalone Super Admin, whose assignment resolves with
     * teamId=null and must never be treated as venue access here.
     */
    private function assignment(User $user): ?array
    {
        $assignment = app(ResolveTenant::class)->assignmentFor($user);

        return $assignment !== null && $assignment['teamId'] !== null ? $assignment : null;
    }
}
