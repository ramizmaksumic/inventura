<?php

use App\Livewire\Inventory\Dashboard;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.1 — Dashboard Redesign & Application Shell Refinement.
 *
 * Mixes real HTTP GET requests (full stack: middleware, Livewire full-page
 * dispatch, the shared layouts/admin.blade.php shell) with Livewire::test()
 * (precise property assertions) — the former is not optional here: Phase
 * 01.8 Foundation Finalization's MissingLayoutException and the Phase
 * 01.8.7 report both established that Livewire::test() alone cannot catch
 * a real rendering/layout regression (see docs/phases/PHASE_01_8_FOUNDATION_REPORT.md
 * §12 and docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md §8.1).
 */
it('renders the redesigned dashboard for an owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    $response->assertSee('Pregled poslovanja');
    $response->assertSee('Ukupno artikala');
    $response->assertSee('Ukupno inventura');
    $response->assertSee('Posljednje inventure');
    $response->assertSee('Sve inventure');
    $response->assertSee('Nova inventura');
    $response->assertSee(route('inventories.create'), false);
});

it('renders the redesigned dashboard for an employee via a real HTTP request, without the stock value card', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['employee']);

    $response = $this->get('/inventory');

    $response->assertOk();
    $response->assertSee('Pregled poslovanja');
    $response->assertSee('Ukupno artikala');
    $response->assertDontSee('Vrijednost zaliha');
});

it('blocks a super admin from the tenant dashboard, unchanged from before this phase', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $this->get('/inventory')->assertForbidden();
});

it('redirects a guest away from the dashboard, unchanged from before this phase', function () {
    $this->get('/inventory')->assertRedirect(route('login'));
});

it('never renders the retired, unreliable difference-based indicators for either role', function (string $role) {
    $venue = TenantFixtures::venue();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'Cola',
        'unit_type' => 'piece',
        'purchase_price' => 2.5,
        'sell_price' => 5,
    ]);
    $first = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-01', 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $first->id, 'product_id' => $product->id, 'quantity' => 10, 'previous_quantity' => 0, 'difference' => -10]);
    $second = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-02', 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $second->id, 'product_id' => $product->id, 'quantity' => 6, 'previous_quantity' => 10, 'difference' => 4]);

    $this->actingAs($venue[$role]);
    $response = $this->get('/inventory');

    $response->assertOk();
    // PROJECT_SPECIFICATION.md §9: "Razlika između dvije inventure ne
    // predstavlja automatski ostvareni promet ili manjak." docs/analiza.md
    // F-01/F-02/F-10. None of these labels/figures exist anywhere any more.
    $response->assertDontSee('Prodano danas');
    $response->assertDontSee('Manjak');
    $response->assertDontSee('Vrijednost artikala');
    // The old per-product "prethodno/trenutno stanje" comparison table is
    // gone too (see report §5) — its column headers must not appear.
    $response->assertDontSee('Prethodno stanje');
    $response->assertDontSee('Trenutno stanje');
    $response->assertDontSee('Razlika');
})->with(['owner', 'employee']);

it('scopes dashboard counts to the authenticated venue only', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Mine']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'Foreign']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'Foreign2']);
    Inventory::create(['team_id' => $mine['owner']->currentTeam->id, 'inventory_date' => '2026-01-01', 'created_by' => $mine['owner']->id]);
    Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => '2026-01-01', 'created_by' => $other['owner']->id]);
    Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => '2026-01-02', 'created_by' => $other['owner']->id]);

    $this->actingAs($mine['owner']);
    $component = Livewire::test(Dashboard::class);

    expect($component->get('productsCount'))->toBe(1)
        ->and($component->get('inventoriesCount'))->toBe(1);
    $component->assertDontSee('Foreign')->assertDontSee('Foreign2');
});

it('lists the 5 most recent inventories, deterministically ordered newest first, with id/date/author columns', function () {
    $venue = TenantFixtures::venue();
    $ids = [];
    foreach (range(1, 7) as $i) {
        $ids[] = Inventory::create([
            'team_id' => $venue['owner']->currentTeam->id,
            // Two share the same date on purpose, to prove the id
            // tie-break makes the order deterministic, not DB-default-dependent.
            'inventory_date' => $i <= 2 ? '2026-01-01' : sprintf('2026-01-%02d', $i),
            'created_by' => $venue['owner']->id,
        ])->id;
    }

    $this->actingAs($venue['owner']);
    $component = Livewire::test(Dashboard::class);

    $expectedOrder = [end($ids)];
    for ($i = count($ids) - 2; $i >= count($ids) - 5; $i--) {
        $expectedOrder[] = $ids[$i];
    }

    expect($component->get('recentInventories')->pluck('id')->all())->toBe($expectedOrder)
        ->and($component->get('recentInventories'))->toHaveCount(5)
        ->and($component->get('inventoriesCount'))->toBe(7);

    $response = $this->get('/inventory');
    foreach ($expectedOrder as $id) {
        $response->assertSee('#'.$id);
    }
    $response->assertDontSee('#'.$ids[0]); // the oldest, 6th-from-last, must not appear
});

it('shows who recorded each recent inventory, eager-loaded without N+1', function () {
    $venue = TenantFixtures::venue();
    Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-01', 'created_by' => $venue['employee']->id]);

    $this->actingAs($venue['owner']);

    DB::enableQueryLog();
    $response = $this->get('/inventory');
    $queryCountForOne = count(DB::getQueryLog());
    DB::disableQueryLog();
    DB::flushQueryLog();
    $response->assertOk()->assertSee($venue['employee']->name);

    // Add 4 more inventories by 4 different authors (5 total, the page
    // size) — an N+1 on the "Evidentirao" column (one extra query per row
    // to resolve its user) would make the query count grow with the row
    // count. A single eager load (Inventory::with('user:id,name')) keeps
    // it flat regardless of how many of the 5 rows there are. Fixture
    // setup itself is deliberately not logged, only the two measured GETs.
    foreach (range(1, 4) as $i) {
        $author = \App\Models\User::factory()->employeeOf($venue['owner']->currentTeam)->create();
        Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => "2026-01-0".($i + 1), 'created_by' => $author->id]);
    }

    DB::enableQueryLog();
    $this->get('/inventory')->assertOk();
    $queryCountForFive = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCountForFive)->toBe($queryCountForOne);
});

it('links each recent inventory\'s "Detalji" action to the real, authorized inventory.show route', function () {
    $venue = TenantFixtures::venue();
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);

    $this->actingAs($venue['owner']);
    $this->get('/inventory')->assertSee(route('inventory.show', $inventory), false);

    // And that link actually resolves for this venue.
    $this->get(route('inventory.show', $inventory))->assertOk();
});

it('shows an empty state instead of an empty table when the venue has no inventories yet', function (string $role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    $response = $this->get('/inventory');
    $response->assertOk();
    $response->assertSee('Još nema inventura');
})->with(['owner', 'employee']);

it('never exposes purchase_price in the dashboard\'s Livewire snapshot for employee', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'Cola',
        'unit_type' => 'piece',
        'purchase_price' => 2.5,
    ]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 4, 'previous_quantity' => 0, 'difference' => -4]);

    $this->actingAs($venue['employee']);
    $component = Livewire::test(Dashboard::class);

    $snapshot = json_encode($component->snapshot);
    expect($snapshot)->not->toContain('purchase_price')->not->toContain('2.5');
});

it('still lets owner and employee reach "Nova inventura" from the dashboard per their existing create permission', function (string $role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    $this->get('/inventory')->assertSee(route('inventories.create'), false);
    $this->get(route('inventories.create'))->assertOk();
})->with(['owner', 'employee']);
