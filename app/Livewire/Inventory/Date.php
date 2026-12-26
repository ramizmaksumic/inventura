<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\EnforcesTenantAccess;
use App\Models\Inventory;
use Livewire\Component;
use Livewire\WithPagination;

class Date extends Component
{
    use EnforcesTenantAccess, WithPagination;

    public $search = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTenant('viewAny', Inventory::class);

        $allInventories = Inventory::where('team_id', $this->tenantTeamId())
            ->when($this->search, function ($query) {
                $query->whereDate('inventory_date', 'like', "%{$this->search}%");
            })
            ->with('user')
            ->latest()
            ->paginate(10);

        return view('livewire.inventory.date', [
            'allInventories' => $allInventories
        ])->layout('layouts.admin');
    }
}
