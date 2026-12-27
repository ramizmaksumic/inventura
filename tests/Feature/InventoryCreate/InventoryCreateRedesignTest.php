<?php

use App\Livewire\Inventory\Create;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.3 — Inventory Creation Page Redesign.
 *
 * app/Livewire/Inventory/Create.php and app/Actions/Inventory/SaveInventory.php
 * are unchanged by this phase (same @entangle-based quantities/volumes
 * bindings, validation, save()/redirect workflow, authorization) — only
 * resources/views/livewire/inventory/create.blade.php was redesigned. Real
 * HTTP GET requests are used wherever rendering itself is under test (not
 * just Livewire::test()), consistent with the established lesson from
 * Phase 01.8 Foundation Finalization (MissingLayoutException) and the
 * 01.8.7/01.8.8.1/01.8.8.2 reports.
 */
it('renders the redesigned inventory create page for an owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventories/create');

    $response->assertOk();
    $response->assertSee('Nova inventura');
    $response->assertSee('Cola');
    $response->assertSee('Sačuvaj inventuru');
});

it('renders the redesigned inventory create page for an employee via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['employee']);

    $response = $this->get('/inventories/create');

    $response->assertOk();
    $response->assertSee('Nova inventura');
    $response->assertSee('Cola');
});

it('blocks a super admin from the tenant inventory creation page, unchanged from before this phase', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $this->get('/inventories/create')->assertForbidden();
});

it('redirects a guest away from the inventory creation page, unchanged from before this phase', function () {
    $this->get('/inventories/create')->assertRedirect(route('login'));
});

it('scopes the product list to the authenticated venue only', function (string $role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink']);

    $this->actingAs($mine[$role]);
    $this->get('/inventories/create')->assertOk()->assertSee('MyDrink')->assertDontSee('ForeignDrink');
})->with(['owner', 'employee']);

it('never exposes purchase or sell price on this screen for either role (it never did)', function (string $role) {
    $venue = TenantFixtures::venue();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'purchase_price' => 13.37,
        'sell_price' => 9.99,
    ]);

    $this->actingAs($venue[$role]);
    $response = $this->get('/inventories/create');
    $response->assertOk()->assertDontSee('13.37')->assertDontSee('9.99');

    $component = Livewire::test(Create::class);
    $snapshot = json_encode($component->snapshot);
    expect($snapshot)->not->toContain('13.37')->not->toContain('9.99')->not->toContain('purchase_price');
})->with(['owner', 'employee']);

it('preserves the existing @entangle bindings for quantities and volumes, one per product, no duplicated DOM', function () {
    $venue = TenantFixtures::venue();
    $piece = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $liter = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Vino', 'unit_type' => 'liter']);
    $this->actingAs($venue['owner']);

    $html = $this->get('/inventories/create')->getContent();

    expect(substr_count($html, "entangle('quantities.{$piece->id}')"))->toBe(1);
    expect(substr_count($html, "entangle('volumes.{$liter->id}')"))->toBe(1);
});

it('keeps the existing required inputmode hints for touch keyboards without changing field semantics', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Vino', 'unit_type' => 'liter']);
    $this->actingAs($venue['owner']);

    $html = $this->get('/inventories/create')->getContent();

    expect($html)->toContain('inputmode="numeric"')->toContain('inputmode="decimal"');
});

it('now actually displays the previously invisible validation error for an invalid piece quantity', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    $component = Livewire::test(Create::class)
        ->set('quantities', [$product->id => -3])
        ->call('save');

    $component->assertHasErrors(["quantities.{$product->id}"]);
    expect($component->html())->toContain('Količina mora biti cijeli broj');
    expect(Inventory::count())->toBe(0);
});

it('now actually displays the previously invisible validation error for an invalid liter volume', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Vino', 'unit_type' => 'liter']);
    $this->actingAs($venue['owner']);

    $component = Livewire::test(Create::class)
        ->set('volumes', [$product->id => -0.5])
        ->call('save');

    $component->assertHasErrors(["volumes.{$product->id}"]);
    expect($component->html())->toContain('Volumen mora biti broj');
});

it('still lets owner and employee save an inventory through the redesigned page, unchanged workflow', function (string $role) {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue[$role]);

    Livewire::test(Create::class)
        ->set('quantities', [$product->id => 12])
        ->call('save')
        ->assertRedirect(route('inventory.dashboard'));

    $inventory = Inventory::sole();
    expect($inventory->team_id)->toBe($venue['owner']->currentTeam->id)
        ->and($inventory->created_by)->toBe($venue[$role]->id);
    $item = InventoryItem::where('inventory_id', $inventory->id)->where('product_id', $product->id)->sole();
    expect($item->quantity)->toBe(12);
})->with(['owner', 'employee']);

it('shows an empty state instead of an unusable blank form when the venue has no products yet', function (string $role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    $response = $this->get('/inventories/create');
    $response->assertOk();
    $response->assertSee('Nema artikala za unos');
    $response->assertDontSee('Sačuvaj inventuru');
})->with(['owner', 'employee']);

it('preserves historical inventories and their items untouched when a new inventory is created', function () {
    $venue = TenantFixtures::venue();
    $product = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $firstInventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => '2026-01-01', 'created_by' => $venue['owner']->id]);
    $firstItem = InventoryItem::create(['inventory_id' => $firstInventory->id, 'product_id' => $product->id, 'quantity' => 5, 'previous_quantity' => 0, 'difference' => -5]);

    $this->actingAs($venue['owner']);
    Livewire::test(Create::class)
        ->set('quantities', [$product->id => 8])
        ->call('save')
        ->assertRedirect(route('inventory.dashboard'));

    expect(Inventory::count())->toBe(2);
    $firstItem->refresh();
    expect($firstItem->quantity)->toBe(5)
        ->and($firstItem->inventory_id)->toBe($firstInventory->id);
    expect(Inventory::find($firstInventory->id))->not->toBeNull();
});
