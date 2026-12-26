<?php

namespace App\Livewire\Inventory;

use App\Actions\Inventory\SaveInventory;
use App\Livewire\Concerns\EnforcesTenantAccess;
use App\Models\Inventory;
use App\Models\Product;
use Livewire\Component;

class Create extends Component
{
    use EnforcesTenantAccess;

    public $products = [];
    public $quantities = [];
    public $volumes = [];

    public $categories = [];
    public $category = '';


    public function mount()
    {
        $this->authorizeTenant('create', Inventory::class);

        $teamId = $this->tenantTeamId();

        // Catalogue data only: purchase_price/sell_price are never needed
        // on this screen and must not enter the Livewire snapshot (visible
        // via page source / network tab regardless of what Blade prints).
        $this->products = Product::where('team_id', $teamId)
            ->orderBy('name')
            ->get(['id', 'team_id', 'name', 'unit_type', 'category']);

        $this->categories = $this->products->pluck('category')->unique()->values();

        foreach ($this->products as $product) {

            if ($product->unit_type === 'piece') {
                $this->quantities[$product->id] = null;
            }

            if ($product->unit_type === 'liter') {
                $this->volumes[$product->id] = null;
            }
        }
    }
    public function getFilteredProductsProperty()
    {
        if (!$this->category) {
            return $this->products;
        }

        return $this->products->where('category', $this->category);
    }

    public function getGroupedProductsProperty()
    {
        return $this->products->groupBy('category');
    }

    public function save()
    {
        $this->authorizeTenant('create', Inventory::class);

        $inventory = app(SaveInventory::class)->execute(
            auth()->user(),
            $this->tenantTeamId(),
            $this->quantities,
            $this->volumes,
        );

        session()->flash('message', 'Inventura sačuvana.');

        return redirect()->route('inventory.dashboard');
    }

    public function increase($productId)
    {
        $product = $this->products->find($productId);

        if (! $product) {
            return;
        }

        if ($product->unit_type === 'piece') {

            $current = $this->quantities[$productId] ?? 0;
            $this->quantities[$productId] = $current + 1;
        } else {

            $current = $this->volumes[$productId] ?? 0;
            $this->volumes[$productId] =
                round($current + 0.1, 2);
        }
    }

    public function decrease($productId)
    {
        $product = $this->products->find($productId);

        if (! $product) {
            return;
        }

        if ($product->unit_type === 'piece') {

            $current = $this->quantities[$productId] ?? 0;

            if ($current > 0) {
                $this->quantities[$productId] = $current - 1;
            }
        } else {

            $current = $this->volumes[$productId] ?? 0;

            if ($current > 0) {
                $this->volumes[$productId] =
                    round($current - 0.1, 2);
            }
        }
    }

    public function render()
    {
        return view('livewire.inventory.create')
            ->layout('layouts.admin');
    }
}
