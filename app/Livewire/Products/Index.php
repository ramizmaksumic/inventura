<?php

namespace App\Livewire\Products;

use Livewire\Component;
use App\Models\Product;
use Livewire\WithPagination;

class Index extends Component
{

    use WithPagination;
    public $unit_type = 'piece';

    public $package_volume;
    public $dose_size;
    public $doses_per_package;

    public $name;
    public $purchase_price;
    public $sell_price;
    public $category;
    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate([
            'name' => 'required'
        ]);

        if ($this->package_volume && $this->dose_size) {

            $this->doses_per_package =
                floor($this->package_volume / $this->dose_size);
        }

        Product::create([
            'team_id' => auth()->user()->currentTeam->id,
            'name' => $this->name,

            'unit_type' => $this->unit_type,
            'package_volume' => $this->package_volume,
            'dose_size' => $this->dose_size,
            'doses_per_package' => $this->doses_per_package,

            'purchase_price' => $this->purchase_price,
            'sell_price' => $this->sell_price,
            'category' => $this->category
        ]);

        $this->reset([
            'name',
            'purchase_price',
            'sell_price',
            'category',
            'package_volume',
            'dose_size',
            'doses_per_package'
        ]);

        $this->unit_type = 'piece';
    }

    public function render()
    {
        $products = Product::where(
            'team_id',
            auth()->user()->currentTeam->id
        )
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%");
            })
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.products.index', [
            'products' => $products
        ])->layout('layouts.admin');;
    }
}
