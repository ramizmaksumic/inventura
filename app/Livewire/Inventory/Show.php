<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\EnforcesTenantAccess;
use App\Models\Inventory;
use Livewire\Component;

class Show extends Component
{
    use EnforcesTenantAccess;

    public $inventory;
    public $items;

    /**
     * Owner-only, per PROJECT_SPECIFICATION.md 4.4 ("Pregled vrijednosti
     * zaliha": Owner da, Employee "-"). Controls whether purchase_price
     * and the purchase-based "Vrijednost" column are loaded/shown at all.
     */
    public $canViewStockValuation = true;

    public function mount(Inventory $inventory)
    {
        // Another venue's record: 404 without revealing it exists.
        abort_unless($inventory->team_id === $this->tenantTeamId(), 404);

        // Same venue but a disallowed operation would be 403; viewing a
        // venue's own inventory history is allowed for both roles, so this
        // only ever matters once a future ability narrows it further.
        $this->authorizeTenant('view', $inventory);

        $this->canViewStockValuation = $this->isOwner();

        // Phase 01.8.8.4: the redesigned page shows who recorded the
        // inventory ("Evidentirao") — minimal read-only eager load (same
        // id/name-only shape as Dashboard's recent-inventories list) so
        // that display doesn't trigger a separate lazy query.
        $inventory->loadMissing(['user' => fn ($query) => $query->select('id', 'name')]);

        $this->inventory = $inventory;

        // Phase 01.8.9 (D-036): purchase_price was loaded here for Owner
        // but the redesigned view (D-033) never shows it or anything
        // derived from it — removed, not just left unused, per AGENTS.md
        // §5 (don't fetch purchase-price data that isn't actually needed).
        $this->items = $inventory->items()
            ->with(['product' => fn ($query) => $query->select(['id', 'team_id', 'name', 'unit_type'])])
            ->orderBy('product_id')
            ->get();

        // Defence in depth: an item whose product does not share this
        // inventory's venue would indicate a corrupted or cross-tenant
        // row. Never display it as if it belonged here.
        $this->items = $this->items->filter(
            fn ($item) => $item->product !== null && $item->product->team_id === $inventory->team_id
        )->values();
    }

    public function render()
    {
        return view('livewire.inventory.show')
            ->layout('layouts.admin');
    }
}
