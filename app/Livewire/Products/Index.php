<?php

namespace App\Livewire\Products;

use App\Livewire\Concerns\EnforcesTenantAccess;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use EnforcesTenantAccess, WithPagination;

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
        $this->authorizeTenant('create', Product::class);

        $this->validate([
            'name' => 'required'
        ]);

        if ($this->package_volume && $this->dose_size) {

            $this->doses_per_package =
                floor($this->package_volume / $this->dose_size);
        }

        Product::create([
            'team_id' => $this->tenantTeamId(),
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
        $this->authorizeTenant('viewAny', Product::class);

        $canViewPurchasePrice = $this->isOwner();

        $columns = $canViewPurchasePrice
            ? ['id', 'team_id', 'name', 'unit_type', 'category', 'doses_per_package', 'purchase_price', 'sell_price']
            : ['id', 'team_id', 'name', 'unit_type', 'category', 'doses_per_package', 'sell_price'];

        $products = Product::where('team_id', $this->tenantTeamId())
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%");
            })
            ->orderBy('name')
            ->paginate(20, $columns);

        return view('livewire.products.index', [
            'products' => $products,
            'canViewPurchasePrice' => $canViewPurchasePrice,
            'canManageProducts' => $this->isOwner(),
        ])->layout('layouts.admin');
    }
}
