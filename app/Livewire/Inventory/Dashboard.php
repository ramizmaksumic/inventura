<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\EnforcesTenantAccess;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use Livewire\Component;

/**
 * Phase 01.8.8.1 redesign. The previous version computed "Prodano
 * danas"/"Manjak" as the raw difference between the two most recent
 * inventories — exactly the calculation PROJECT_SPECIFICATION.md §9
 * explicitly says is NOT a valid sales/shortage result ("Razlika između
 * dvije inventure ne predstavlja automatski ostvareni promet ili manjak"),
 * and which docs/analiza.md F-01/F-02/F-10 already flagged as wrong (F-10:
 * the old $stockValue was also wrongly zeroed on a venue's very first
 * inventory, since it only ran once two inventories existed). None of that
 * is carried forward — see docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md
 * §4 for the full before/after analysis. Only true counts and a direct
 * qty×current-purchase-price stock valuation (already an approved, Owner-only
 * ability — PROJECT_SPECIFICATION.md §4.4 "Pregled vrijednosti zaliha") remain.
 */
class Dashboard extends Component
{
    use EnforcesTenantAccess;

    public int $productsCount = 0;

    public int $inventoriesCount = 0;

    /**
     * Owner-only current stock valuation (sum of latest-inventory quantity
     * x current purchase_price). Stays null for Employee — never populated,
     * not just hidden in Blade, per PROJECT_SPECIFICATION.md §4.4 ("Pregled
     * vrijednosti zaliha": Owner Da, Employee "-") and AGENTS.md §5
     * (aggregates derived from purchase_price are as sensitive as the raw
     * column itself).
     */
    public ?float $stockValue = null;

    public bool $canViewStockValue = false;

    /** @var \Illuminate\Database\Eloquent\Collection<int, Inventory> */
    public $recentInventories;

    public function mount(): void
    {
        $this->authorizeTenant('viewAny', Product::class);

        $this->canViewStockValue = $this->isOwner();

        $teamId = $this->tenantTeamId();

        $this->productsCount = Product::where('team_id', $teamId)->count();
        $this->inventoriesCount = Inventory::where('team_id', $teamId)->count();

        $this->recentInventories = Inventory::where('team_id', $teamId)
            ->with('user:id,name')
            ->orderByDesc('inventory_date')
            ->orderByDesc('id')
            ->take(5)
            ->get(['id', 'team_id', 'inventory_date', 'created_by']);

        if ($this->canViewStockValue) {
            $this->stockValue = $this->currentStockValue($teamId);
        }
    }

    /**
     * Sum of (quantity or volume, by unit_type) x current purchase_price
     * for the most recent inventory only — not a comparison against any
     * earlier inventory, so it is unaffected by the F-01/F-02 difference
     * methodology problem. One query (join), no N+1, no per-row PHP loop
     * over the full catalogue.
     */
    private function currentStockValue(int $teamId): float
    {
        $latestInventoryId = Inventory::where('team_id', $teamId)
            ->orderByDesc('inventory_date')
            ->orderByDesc('id')
            ->value('id');

        if (! $latestInventoryId) {
            return 0.0;
        }

        return (float) InventoryItem::query()
            ->join('products', 'products.id', '=', 'inventory_items.product_id')
            ->where('inventory_items.inventory_id', $latestInventoryId)
            ->where('products.team_id', $teamId)
            ->selectRaw("COALESCE(SUM((CASE WHEN products.unit_type = 'liter' THEN inventory_items.volume ELSE inventory_items.quantity END) * products.purchase_price), 0) as total")
            ->value('total');
    }

    public function render()
    {
        return view('livewire.inventory.dashboard')
            ->layout('layouts.admin');
    }
}
