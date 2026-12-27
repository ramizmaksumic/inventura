<?php

use App\Livewire\Dev\UiPreview;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8 Foundation Finalization — /_dev/ui-preview is guarded three
 * ways (routes/web.php): app()->environment('local') at route-registration
 * time, 'auth', and the existing 'access-platform' Gate (Super Admin only).
 * App\Livewire\Dev\UiPreview re-checks the same Gate (and environment)
 * itself, because Livewire action calls hit a separate endpoint that does
 * not inherit the page route's middleware (AGENTS.md §5 reasoning, applied
 * here even though this is not a business route).
 *
 * The automated test suite runs with APP_ENV=testing, pinned by
 * tests/TestCase.php — it can never truly be "local" at boot time (by
 * design, see docs/DECISION_LOG.md D-015), so the route itself is proven
 * absent outside local by the very fact that this suite runs in `testing`.
 * The component's own Super-Admin-only guard is then exercised directly via
 * Livewire::test(), temporarily flipping the already-booted app's env flag
 * (not the DB connection, not the bootstrap-time safety checks) so the
 * component's internal `app()->environment('local')` check passes for one
 * test, exactly as it would on a real local machine.
 */
it('is not reachable through the real route outside local environment', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin)->get('/_dev/ui-preview')->assertNotFound();
});

/**
 * Real HTTP regression test for the MissingLayoutException fix.
 *
 * Why this could not simply reuse `app()['env'] = 'local'` the way the
 * tests below do: routes/web.php's `if (app()->environment('local'))`
 * guard only runs once, during this test's own fresh Application boot
 * (tests/TestCase.php::createApplication(), which the framework re-runs
 * per test) — and at that exact moment the env is still "testing" (loaded
 * from .env.testing, enforced by the RuntimeException checks in
 * createApplication() — see DECISION_LOG.md D-015). Flipping app()['env']
 * afterwards, inside the test body, cannot retroactively register a route
 * that was skipped at boot.
 *
 * So, to exercise the *real* production route — not a hand-written
 * stand-in that could silently drift from routes/web.php — this test
 * flips the env flag first and then re-executes routes/web.php itself a
 * second time via the exact same mechanism Laravel's own routing
 * bootstrap uses (Illuminate\Foundation\Configuration\ApplicationBuilder
 * wraps the web routes file in `Route::middleware('web')->group($path)`,
 * which internally just does a plain `require`, not `require_once` — see
 * Illuminate\Routing\RouteFileRegistrar). With the env now "local", that
 * second pass registers /_dev/ui-preview for real, under production code,
 * including its own guard (app()->environment('local') inside
 * App\Livewire\Dev\UiPreview::guard()) actually re-checking a now-true
 * environment flag at request time, not just at this test's registration
 * time. Every other route in routes/web.php/access.php also re-registers
 * as a harmless duplicate (Laravel allows re-declaring the same name/URI);
 * this test never touches any of them.
 *
 * This hits the full stack a Livewire::test() call bypasses entirely: HTTP
 * middleware (auth, can:access-platform, the global RejectInactiveAccount),
 * Livewire's __invoke() "full-page component" dispatch, and — the exact
 * thing that was broken — SupportPageComponents wrapping the component's
 * rendered view into its #[Layout('dev.preview-shell')] layout. No test DB
 * isolation is touched: still SQLite :memory:, same tests/TestCase.php.
 */
it('renders the complete page — layout included — for a real GET request, simulating local environment', function () {
    app()['env'] = 'local';
    Route::middleware('web')->group(base_path('routes/web.php'));

    $admin = User::factory()->create(['is_super_admin' => true]);

    $response = $this->actingAs($admin)->get('/_dev/ui-preview');

    $response->assertOk();
    $response->assertSeeInOrder([
        '<!DOCTYPE html>',
        '<title>Inventura — Design System Preview</title>',
        'wire:snapshot',
        'Design System Preview',
        'Otvori modal (demo)',
        '</html>',
    ], false);
});

it('lets a valid super admin mount and render the component when running locally', function () {
    app()['env'] = 'local';
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    Livewire::test(UiPreview::class)
        ->assertOk()
        ->assertSee('Design System Preview')
        ->assertSee('Otvori modal (demo)')
        ->assertSee('Otvori confirmation dialog (demo)')
        ->assertSee('panel-left-open');
});

it('blocks owner and employee accounts from mounting the component even when running locally', function ($role) {
    app()['env'] = 'local';
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    Livewire::test(UiPreview::class)->assertForbidden();
})->with(['owner', 'employee']);

it('blocks a guest from mounting the component even when running locally', function () {
    app()['env'] = 'local';

    Livewire::test(UiPreview::class)->assertForbidden();
});

it('lets the demo confirmation action set a message without touching any model', function () {
    app()['env'] = 'local';
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    Livewire::test(UiPreview::class)
        ->set('showConfirmDialog', true)
        ->call('confirmDemoAction')
        ->assertOk()
        ->assertSet('showConfirmDialog', false)
        ->assertSee('Potvrđeno (demo');
});
