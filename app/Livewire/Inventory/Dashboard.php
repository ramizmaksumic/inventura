<?php

namespace App\Livewire\Inventory;

use Livewire\Component;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\InventoryItem;

class Dashboard extends Component
{
    public $products;
    public $todayInventory;
    public $previousInventory;

    public $productsCount;
    public $totalValue;

    public $stockValue = 0;
    public $todaySales = 0;
    public $todayShortage = 0;

    public $todayItems = [];
    public $yesterdayItems = [];

    public function mount()
    {
        $teamId = auth()->user()->currentTeam->id;

        // broj proizvoda
        $this->productsCount = Product::where('team_id', $teamId)->count();

        // ukupna vrijednost artikala
        $this->totalValue = Product::where('team_id', $teamId)->sum('sell_price');

        // svi proizvodi
        $this->products = Product::where('team_id', $teamId)
            ->orderBy('name')
            ->get();

        // zadnje dvije inventure
        $inventories = Inventory::where('team_id', $teamId)
            ->latest()
            ->take(2)
            ->get();

        $this->todayInventory = $inventories->first();
        $this->previousInventory = $inventories->skip(1)->first();

        // učitaj inventory items samo jednom
        if ($this->todayInventory) {
            $this->todayItems = InventoryItem::where('inventory_id', $this->todayInventory->id)
                ->get()
                ->keyBy('product_id');
        }

        if ($this->previousInventory) {
            $this->yesterdayItems = InventoryItem::where('inventory_id', $this->previousInventory->id)
                ->get()
                ->keyBy('product_id');
        }

        $this->calculateDashboardStats();
    }

    public function getTodayValue($product)
    {
        $item = $this->todayItems[$product->id] ?? null;

        if (!$item) return null;

        if ($product->unit_type === 'piece') {
            return $item->quantity;
        }

        return $item->volume;
    }

    public function getYesterdayValue($product)
    {
        $item = $this->yesterdayItems[$product->id] ?? null;

        if (!$item) return null;

        if ($product->unit_type === 'piece') {
            return $item->quantity;
        }

        return $item->volume;
    }

    public function calculateDashboardStats()
    {
        if (!$this->todayInventory || !$this->previousInventory) {
            return;
        }

        foreach ($this->products as $product) {

            $today = $this->getTodayValue($product);
            $yesterday = $this->getYesterdayValue($product);

            if (is_null($today) || is_null($yesterday)) {
                continue;
            }

            $difference = $today - $yesterday;

            // prodano
            if ($difference < 0) {

                $sold = abs($difference);

                $this->todaySales += $sold * $product->sell_price;
            }

            // manjak
            if ($difference > 0) {

                $this->todayShortage += $difference * $product->purchase_price;
            }

            // vrijednost lagera
            $this->stockValue += $today * $product->purchase_price;
        }
    }

    public function render()
    {
        return view('livewire.inventory.dashboard')
            ->layout('layouts.admin');
    }
}
