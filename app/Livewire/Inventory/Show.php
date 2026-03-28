<?php

namespace App\Livewire\Inventory;

use Livewire\Component;
use App\Models\Inventory;

class Show extends Component
{
    public $inventory;
    public $items;

    public function mount(Inventory $inventory)
    {
        // sigurnost – da korisnik vidi samo inventure svog tima
        abort_if(
            $inventory->team_id !== auth()->user()->currentTeam->id,
            403
        );

        $this->inventory = $inventory;

        $this->items = $inventory->items()
            ->with('product')
            ->orderBy('product_id')
            ->get();
    }

    public function render()
    {
        return view('livewire.inventory.show')
            ->layout('layouts.admin');
    }
}
