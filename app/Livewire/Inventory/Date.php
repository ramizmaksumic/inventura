<?php

namespace App\Livewire\Inventory;

use App\Models\Inventory;
use Livewire\Component;
use Livewire\WithPagination;

class Date extends Component
{
    use WithPagination;

    public $search = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $allInventories = Inventory::where(
            'team_id',
            auth()->user()->currentTeam->id
        )
            ->when($this->search, function ($query) {
                $query->whereDate('inventory_date', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return view('livewire.inventory.date', [
            'allInventories' => $allInventories
        ])->layout('layouts.admin');
    }
}
