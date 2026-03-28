<?php

namespace App\Livewire\Inventory;

use Livewire\Component;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryItem;

class Create extends Component
{
    public $products = [];
    public $quantities = [];
    public $volumes = [];

    public $categories = [];
    public $category = '';


    public function mount()
    {
        $teamId = auth()->user()->currentTeam->id;

        $this->products = Product::where('team_id', $teamId)
            ->orderBy('name')
            ->get();

        // uzmi sve kategorije
        $this->categories = Product::where('team_id', $teamId)
            ->select('category')
            ->distinct()
            ->pluck('category');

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
        $teamId = auth()->user()->currentTeam->id;

        $lastInventory = Inventory::where('team_id', $teamId)
            ->latest()
            ->first();

        $inventory = Inventory::create([
            'team_id' => $teamId,
            'inventory_date' => now()->toDateString(),
            'created_by' => auth()->id(),
        ]);

        foreach ($this->products as $product) {

            $quantity = $this->quantities[$product->id] ?? null;
            $volume = $this->volumes[$product->id] ?? null;

            // default prethodne vrijednosti
            $previousQuantity = 0;
            $previousVolume = 0;

            if ($lastInventory) {

                $lastItem = InventoryItem::where('inventory_id', $lastInventory->id)
                    ->where('product_id', $product->id)
                    ->first();

                if ($lastItem) {
                    $previousQuantity = $lastItem->quantity ?? 0;
                    $previousVolume = $lastItem->volume ?? 0;
                }
            }

            $difference = null;
            $volumeDifference = null;

            if ($product->unit_type === 'piece') {

                if ($quantity === null) {
                    $quantity = $previousQuantity;
                }

                $difference = $previousQuantity - $quantity;
            }

            if ($product->unit_type === 'liter') {

                if ($volume === null) {
                    $volume = $previousVolume;
                }

                $volumeDifference = $previousVolume - $volume;
            }

            InventoryItem::create([
                'inventory_id' => $inventory->id,
                'product_id' => $product->id,

                'quantity' => $quantity,
                'previous_quantity' => $previousQuantity,
                'difference' => $difference,

                'volume' => $volume,
                'previous_volume' => $previousVolume,
                'volume_difference' => $volumeDifference,
            ]);
        }

        session()->flash('message', 'Inventura sačuvana.');

        return redirect()->route('inventory.dashboard');
    }

    public function increase($productId)
    {
        $product = $this->products->find($productId);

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
