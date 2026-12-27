<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     *
     * Phase 01.8.7: points at the shared "Clean SaaS" application shell
     * (sidebar + header), the same view the 5 existing Livewire pages use
     * via ->layout('layouts.admin') — one shell, not one per mechanism.
     * See resources/views/layouts/admin.blade.php's own comment for why
     * the file is still named "admin" despite being shared by every role.
     */
    public function render(): View
    {
        return view('layouts.admin');
    }
}
