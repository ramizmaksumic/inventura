<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventoryItemPolicy
{
    use HandlesAuthorization;

    /**
     * An item is visible only when the viewer belongs to its inventory's
     * venue AND the item's product and inventory genuinely share that same
     * venue. The second check guards against a corrupted or cross-tenant
     * row slipping through a relation without re-checking both parents.
     */
    public function view(User $user, InventoryItem $item): bool
    {
        $assignment = app(ResolveTenant::class)->assignmentFor($user);

        return $assignment !== null
            && $assignment['teamId'] === $item->inventory->team_id
            && $item->inventory->team_id === $item->product->team_id;
    }

    /**
     * An item may only be attached to an inventory when its product
     * belongs to the same venue as that inventory. Used defensively by
     * App\Actions\Inventory\SaveInventory before every insert.
     */
    public function createFor(User $user, int $inventoryTeamId, int $productTeamId): bool
    {
        $assignment = app(ResolveTenant::class)->assignmentFor($user);

        return $assignment !== null
            && $assignment['teamId'] === $inventoryTeamId
            && $inventoryTeamId === $productTeamId;
    }
}
