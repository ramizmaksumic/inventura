<?php

namespace App\Livewire\Dev;

use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Phase 01.8 Foundation Finalization — local-only, authenticated Super Admin
 * component preview. Not under App\Livewire\Inventory\* or
 * App\Livewire\Products\*, so RequireTenant::protectLivewire() does not
 * tenant-bind it (it has no team to bind) — see app/Http/Middleware/RequireTenant.php.
 *
 * Authorization is re-checked here, not only on the page route, because
 * Livewire action calls (wire:click, etc.) hit a separate endpoint that does
 * not inherit the page route's middleware — the same reasoning AGENTS.md §5
 * applies to every business Livewire component also applies here.
 *
 * All state below is demo-only UI toggling (modal/confirmation/loading) —
 * no model is read or written.
 *
 * #[Layout] below fixes MissingLayoutException: Livewire treats a component
 * used directly as a route target (routes/web.php: Route::get('/_dev/ui-preview',
 * UiPreview::class)) as a "full-page component" and always wraps its
 * rendered view into a separate layout — default config('livewire.layout')
 * = "components.layouts.app", which this project never had (it uses
 * resources/views/layouts/*.blade.php, a different convention). Pointing
 * this one component at resources/views/dev/preview-shell.blade.php keeps
 * the fix local to UiPreview, instead of touching the global Livewire
 * layout config (which no other component in this app relies on anyway).
 */
#[Layout('dev.preview-shell')]
class UiPreview extends Component
{
    public bool $showModal = false;

    public bool $showConfirmDialog = false;

    public string $confirmResult = '';

    public function mount(): void
    {
        $this->guard();
    }

    public function confirmDemoAction(): void
    {
        $this->guard();

        $this->confirmResult = 'Potvrđeno (demo, bez stvarne akcije) — '.now()->format('H:i:s');
        $this->showConfirmDialog = false;
    }

    public function simulateLoading(): void
    {
        $this->guard();

        usleep(600_000);
    }

    public function render()
    {
        $this->guard();

        return view('dev.ui-preview');
    }

    private function guard(): void
    {
        abort_unless(app()->environment('local') && Gate::allows('access-platform'), 403);
    }
}
