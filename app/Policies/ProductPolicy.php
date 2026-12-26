<?php

namespace App\Policies;

use App\Enums\AccessRole;
use App\Models\Product;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;

    /**
     * Owner and Employee may both view the catalogue of their own venue.
     */
    public function viewAny(User $user): bool
    {
        return $this->assignment($user) !== null;
    }

    public function view(User $user, Product $product): bool
    {
        $assignment = $this->assignment($user);

        return $assignment !== null && $assignment['teamId'] === $product->team_id;
    }

    /**
     * Only the Owner may add catalogue entries.
     */
    public function create(User $user): bool
    {
        return ($this->assignment($user)['role'] ?? null) === AccessRole::Owner;
    }

    public function update(User $user, Product $product): bool
    {
        $assignment = $this->assignment($user);

        return ($assignment['role'] ?? null) === AccessRole::Owner
            && $assignment['teamId'] === $product->team_id;
    }

    /**
     * Purchase price and purchase-derived figures are Owner-only, per
     * PROJECT_SPECIFICATION.md 4.4 ("Pregled nabavnih cijena": Owner da,
     * Employee ne).
     */
    public function viewPurchasePrice(User $user, Product $product): bool
    {
        return $this->update($user, $product);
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
