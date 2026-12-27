<?php

use App\Livewire\Inventory\Create;
use App\Livewire\Inventory\Show;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.9 — Final Design System Verification & Polish.
 *
 * Covers the concrete fixes made in this phase (see
 * docs/phases/PHASE_01_8_9_FINAL_VERIFICATION.md): the previously
 * unreachable save() success flash now rendering on the dashboard, the
 * fixed double period and "Phase 05" wording, removal of the unused
 * purchase_price eager load in Show.php, the hardcoded "Inventura" title,
 * and the translated/restyled pagination view. None of these touch
 * authorization, tenant isolation, or business logic — those remain
 * covered by the existing Phase 01 test suite (Tenancy/*).
 */
it('shows the inventory save success flash on the dashboard after redirect', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    Livewire::test(Create::class)->call('save')->assertRedirect(route('inventory.dashboard'));
    expect(session('message'))->toBe('Inventura sačuvana.');

    $response = $this->get('/inventory');
    $response->assertOk()->assertSee('Inventura sačuvana.');
});

it('no longer shows the inventory save success flash on the create page itself', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    session()->flash('message', 'Inventura sačuvana.');

    $response = $this->get('/inventories/create');
    $response->assertOk()->assertDontSee('Inventura sačuvana.');
});

it('caps the inventory create and profile pages at a Design System max-width, without touching the mobile layout', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    $this->get('/inventories/create')->assertOk()->assertSee('max-w-3xl', false);
    $this->get('/user/profile')->assertOk()->assertSee('max-w-4xl', false);
});

it('does not render a double period after the date on the inventory create page', function () {
    $venue = TenantFixtures::venue();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventories/create');

    $response->assertOk();
    expect($response->getContent())->not->toContain(now()->format('d.m.Y.').'.');
});

it('shows the shortened inventory details info message without internal phase terminology', function () {
    [$venue] = TenantFixtures::independentVenues();
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory/'.$inventory->id);

    $response->assertOk();
    $response->assertSee('Finansijska vrijednost ove inventure nije dostupna jer historijske cijene artikala nisu sačuvane.');
    $response->assertDontSee('Phase 05');
});

it('no longer eager-loads purchase_price for the owner on the inventory details page', function () {
    [$venue] = TenantFixtures::independentVenues();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'unit_type' => 'piece',
        'purchase_price' => 42.42,
    ]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 2, 'previous_quantity' => 0, 'difference' => -2]);

    $this->actingAs($venue['owner']);
    $ownerView = Livewire::test(Show::class, ['inventory' => $inventory]);

    expect($ownerView->get('canViewStockValuation'))->toBeTrue();
    expect($ownerView->get('items')->first()->product->getAttributes())->not->toHaveKey('purchase_price');

    $snapshot = json_encode($ownerView->snapshot);
    expect($snapshot)->not->toContain('42.42')->and($snapshot)->not->toContain('purchase_price');
});

it('uses "Inventura" (not the .env Laravel default) in the browser title of every redesigned screen', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $this->get('/inventory')->assertOk()->assertSee('<title>Pregled — Inventura</title>', false);
    $this->get('/products')->assertOk()->assertSee('<title>Artikli — Inventura</title>', false);
    $this->get('/inventories/create')->assertOk()->assertSee('<title>Nova inventura — Inventura</title>', false);
    $this->get('/inventories/date')->assertOk()->assertSee('<title>Historija inventura — Inventura</title>', false);
    $this->get('/user/profile')->assertOk()->assertSee('<title>Moj profil — Inventura</title>', false);

    auth()->logout();
    $this->get('/login')->assertOk()->assertSee('<title>Prijava — Inventura</title>', false);
});

it('never shows the generic "Laravel" app name on any redesigned screen', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $this->get('/inventory')->assertOk()->assertDontSee('Laravel');
    $this->get('/user/profile')->assertOk()->assertDontSee('Laravel');

    auth()->logout();
    $this->get('/login')->assertOk()->assertDontSee('Laravel');
    $this->get('/forgot-password')->assertOk()->assertDontSee('Laravel');
});

it('renders the pagination controls in Bosnian using Design System tokens, not the English framework default', function () {
    $venue = TenantFixtures::venue();
    foreach (range(1, 25) as $i) {
        Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => "Artikal $i", 'unit_type' => 'piece']);
    }
    $this->actingAs($venue['owner']);

    $response = $this->get('/products');

    $response->assertOk();
    $response->assertSee('Prethodna');
    $response->assertSee('Sljedeća');
    $response->assertSee('Prikazano');
    $response->assertDontSee('pagination.previous');
    $response->assertDontSee('Showing');
});
