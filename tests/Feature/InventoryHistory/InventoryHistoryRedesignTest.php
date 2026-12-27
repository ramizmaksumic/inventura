<?php

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.4 — Inventory History & Details Redesign.
 *
 * app/Livewire/Inventory/Date.php is unchanged. app/Livewire/Inventory/Show.php
 * has exactly one line changed (a minimal eager load for the "Evidentirao"
 * author, see that file's comment) — everything else (tenant/404 checks,
 * authorization, items query, cross-tenant defence-in-depth filter) is
 * untouched. Real HTTP GET requests are used wherever rendering itself is
 * under test, consistent with the established lesson from Phase 01.8
 * Foundation Finalization (MissingLayoutException) and the
 * 01.8.7/01.8.8.1/01.8.8.2/01.8.8.3 reports.
 */

// --- History (/inventories/date) ---------------------------------------

it('renders the redesigned history page for an owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['owner']->id]);
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventories/date');

    $response->assertOk();
    $response->assertSee('Historija inventura');
    $response->assertSee('10.01.2026.');
    $response->assertSee('Nova inventura');
    $response->assertSee('Detalji');
});

it('renders the redesigned history page for an employee via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['employee']->id]);
    $this->actingAs($venue['employee']);

    $response = $this->get('/inventories/date');

    $response->assertOk();
    $response->assertSee('Historija inventura');
    $response->assertSee('10.01.2026.');
});

it('blocks a super admin from the tenant inventory history, unchanged from before this phase', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $this->get('/inventories/date')->assertForbidden();
});

it('redirects a guest away from the history page, unchanged from before this phase', function () {
    $this->get('/inventories/date')->assertRedirect(route('login'));
});

it('scopes history to the authenticated venue only', function (string $role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Inventory::create(['team_id' => $mine['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $mine['owner']->id]);
    Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => '2026-01-11', 'created_by' => $other['owner']->id]);

    $this->actingAs($mine[$role]);
    $this->get('/inventories/date')
        ->assertOk()
        ->assertSee('10.01.2026.')
        ->assertDontSee('11.01.2026.');
})->with(['owner', 'employee']);

it('shows an empty state instead of an empty table when the venue has no inventories yet', function (string $role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    $response = $this->get('/inventories/date');
    $response->assertOk();
    $response->assertSee('Još nema inventura');
})->with(['owner', 'employee']);

it('shows a search-specific empty state message when a search finds nothing, without touching the search behaviour', function () {
    $venue = TenantFixtures::venue();
    Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['owner']->id]);
    $this->actingAs($venue['owner']);

    \Livewire\Livewire::test(\App\Livewire\Inventory\Date::class)
        ->set('search', '1999-12')
        ->assertSee('Nema rezultata')
        ->assertDontSee('10.01.2026.');
});

it('preserves the existing pagination (10 per page), unchanged', function () {
    $venue = TenantFixtures::venue();
    foreach (range(1, 12) as $i) {
        Inventory::create([
            'team_id' => $venue['owner']->currentTeam->id,
            'inventory_date' => sprintf('2026-02-%02d', $i),
            'created_by' => $venue['owner']->id,
        ]);
    }
    $this->actingAs($venue['owner']);

    // Date::render() orders by ->latest() (created_at, unchanged by this
    // phase), so which specific date lands on which page isn't asserted
    // here — only that pagination itself still splits 12 rows into a
    // 10-row first page and a 2-row second page, same as before.
    $page1 = $this->get('/inventories/date')->getContent();
    expect(substr_count($page1, 'Detalji'))->toBe(10);

    $page2 = $this->get('/inventories/date?page=2')->getContent();
    expect(substr_count($page2, 'Detalji'))->toBe(2);
});

// --- Details (/inventory/{inventory}) -----------------------------------

it('renders the redesigned details page for an owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece', 'purchase_price' => 1.5]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 7, 'previous_quantity' => 10, 'difference' => 3]);
    $this->actingAs($venue['owner']);

    $response = $this->get(route('inventory.show', $inventory));

    $response->assertOk();
    $response->assertSee('10.01.2026.');
    $response->assertSee('#'.$inventory->id);
    $response->assertSee($venue['owner']->name);
    $response->assertSee('Cola');
    $response->assertSee('Historija inventura');
});

it('renders the redesigned details page for an employee via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['employee']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 7, 'previous_quantity' => 10, 'difference' => 3]);
    $this->actingAs($venue['employee']);

    $response = $this->get(route('inventory.show', $inventory));

    $response->assertOk();
    $response->assertSee('Cola');
});

it('blocks a super admin from a tenant inventory detail page, unchanged from before this phase', function () {
    $venue = TenantFixtures::venue();
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $this->get(route('inventory.show', $inventory))->assertForbidden();
});

it('returns 404, not 403, for another venue\'s inventory and never reveals it exists (cross-tenant)', function (string $role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    $foreignInventory = Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $other['owner']->id]);

    $this->actingAs($mine[$role]);
    $this->get(route('inventory.show', $foreignInventory))->assertNotFound();
})->with(['owner', 'employee']);

it('never exposes purchase price to employee, and no longer shows the today\'s-price-based value to anyone', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'unit_type' => 'piece',
        'purchase_price' => 13.37,
    ]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 2, 'previous_quantity' => 0, 'difference' => -2]);

    $this->actingAs($venue['employee']);
    $employeeResponse = $this->get(route('inventory.show', $inventory));
    $employeeResponse->assertOk()->assertDontSee('13.37')->assertDontSee('26.74');

    $this->actingAs($venue['owner']);
    $ownerResponse = $this->get(route('inventory.show', $inventory));
    // 2 x 13.37 = 26.74 — the old, now-removed "Vrijednost" figure. Must
    // not appear for the owner either any more (see DECISION_LOG.md D-033).
    $ownerResponse->assertOk()->assertDontSee('13.37')->assertDontSee('26.74');
    $ownerResponse->assertDontSee('Vrijednost inventure');
});

it('shows a neutral quantity difference without red/blue shortage-or-sale framing', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 7, 'previous_quantity' => 10, 'difference' => 3]);
    $this->actingAs($venue['owner']);

    $html = $this->get(route('inventory.show', $inventory))->getContent();

    expect($html)->toContain('+3');
    expect($html)->not->toContain('bg-red-100')->not->toContain('bg-blue-100');
});

it('shows an empty state when an inventory has no items', function () {
    $venue = TenantFixtures::venue();
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    $this->actingAs($venue['owner']);

    $response = $this->get(route('inventory.show', $inventory));
    $response->assertOk()->assertSee('Nema evidentiranih stavki');
});

it('preserves historical data — viewing details never changes the underlying inventory or its items', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $venue['owner']->id]);
    $item = InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 7, 'previous_quantity' => 10, 'difference' => 3]);

    $this->actingAs($venue['owner']);
    $this->get(route('inventory.show', $inventory))->assertOk();
    $this->get('/inventories/date')->assertOk();

    $item->refresh();
    expect($item->quantity)->toBe(7)
        ->and($item->previous_quantity)->toBe(10)
        ->and($item->difference)->toBe(3)
        ->and(Inventory::count())->toBe(1)
        ->and(InventoryItem::count())->toBe(1);
});
