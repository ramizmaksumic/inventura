<?php

use App\Livewire\Inventory\Create;
use App\Livewire\Inventory\Dashboard;
use App\Livewire\Inventory\Show;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Policies\InventoryPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

it('lets both owner and employee browse their own venue history, scoped away from a foreign one', function ($role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Inventory::create(['team_id' => $mine['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $mine['owner']->id]);
    Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => '2026-01-11', 'created_by' => $other['owner']->id]);

    $this->actingAs($mine[$role]);
    $this->get(route('inventories.date'))
        ->assertOk()
        ->assertSee('10.01.2026')
        ->assertDontSee('11.01.2026');
})->with(['owner', 'employee']);

it('lets both owner and employee create an inventory confined to their own venue', function ($role) {
    [$venue] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);

    $this->actingAs($venue[$role]);
    Livewire::test(Create::class)
        ->set('quantities', [Product::sole()->id => 10])
        ->call('save')
        ->assertRedirect(route('inventory.dashboard'));

    $inventory = Inventory::sole();
    expect($inventory->team_id)->toBe($venue['owner']->currentTeam->id)
        ->and($inventory->created_by)->toBe($venue[$role]->id);
})->with(['owner', 'employee']);

it('ignores a foreign product id injected into the inventory form and writes nothing for it', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink', 'unit_type' => 'piece']);
    $foreignProduct = Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink', 'unit_type' => 'piece']);

    $this->actingAs($mine['owner']);
    Livewire::test(Create::class)
        ->set("quantities.{$foreignProduct->id}", 99)
        ->call('save')
        ->assertRedirect(route('inventory.dashboard'));

    $this->assertDatabaseMissing('inventory_items', ['product_id' => $foreignProduct->id]);
    expect(InventoryItem::count())->toBe(1);
});

it('rejects negative or non-integer piece quantities without writing a partial inventory', function ($value) {
    [$venue] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);

    $this->actingAs($venue['owner']);
    Livewire::test(Create::class)
        ->set('quantities', [Product::sole()->id => $value])
        ->call('save')
        ->assertHasErrors();

    expect(Inventory::count())->toBe(0)->and(InventoryItem::count())->toBe(0);
})->with([-1, 'abc', 1.5]);

it('rejects a negative volume without writing a partial inventory', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Vino', 'unit_type' => 'liter']);

    $this->actingAs($venue['owner']);
    Livewire::test(Create::class)
        ->set('volumes', [Product::sole()->id => -0.5])
        ->call('save')
        ->assertHasErrors();

    expect(Inventory::count())->toBe(0)->and(InventoryItem::count())->toBe(0);
});

it('rolls back the whole document when one product among many fails validation', function () {
    [$venue] = TenantFixtures::independentVenues();
    $team = $venue['owner']->currentTeam->id;
    $good = Product::create(['team_id' => $team, 'name' => 'Good', 'unit_type' => 'piece']);
    $bad = Product::create(['team_id' => $team, 'name' => 'Bad', 'unit_type' => 'piece']);

    $this->actingAs($venue['owner']);
    Livewire::test(Create::class)
        ->set('quantities', [$good->id => 5, $bad->id => -3])
        ->call('save')
        ->assertHasErrors();

    expect(Inventory::count())->toBe(0)->and(InventoryItem::count())->toBe(0);
});

it('binds the previous inventory lookup to the same venue only', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    $product = Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $otherProduct = Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);

    // A foreign inventory with a much larger previous quantity must never
    // leak in as "previous state" for my own venue's first count.
    $foreignInventory = Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $other['owner']->id]);
    InventoryItem::create(['inventory_id' => $foreignInventory->id, 'product_id' => $otherProduct->id, 'quantity' => 999, 'previous_quantity' => 0, 'difference' => -999]);

    $this->actingAs($mine['owner']);
    Livewire::test(Create::class)->set('quantities', [$product->id => 10])->call('save');

    $item = InventoryItem::where('product_id', $product->id)->sole();
    expect($item->previous_quantity)->toBe(0)->and($item->difference)->toBe(-10);
});

it('returns 404 for another venue inventory and never reveals it exists', function ($role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    $foreignInventory = Inventory::create([
        'team_id' => $other['owner']->currentTeam->id,
        'inventory_date' => now(),
        'created_by' => $other['owner']->id,
    ]);

    $this->actingAs($mine[$role]);
    $this->get(route('inventory.show', $foreignInventory))->assertNotFound();
})->with(['owner', 'employee']);

it('scopes the dashboard counts to the authenticated venue and never includes a foreign product or inventory', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink']);
    $myInventory = Inventory::create(['team_id' => $mine['owner']->currentTeam->id, 'inventory_date' => '2026-01-10', 'created_by' => $mine['owner']->id]);
    Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => '2026-01-11', 'created_by' => $other['owner']->id]);

    // Phase 01.8.8.1 dropped the dashboard's per-product table (see
    // docs/phases/PHASE_01_8_8_1_DASHBOARD_REPORT.md §5) — tenant
    // isolation is now asserted against the counts/recent-inventories list
    // it replaced, not against a product name appearing in a removed table.
    $this->actingAs($mine['owner']);
    $component = Livewire::test(Dashboard::class);

    expect($component->get('productsCount'))->toBe(1)
        ->and($component->get('inventoriesCount'))->toBe(1)
        ->and($component->get('recentInventories')->pluck('id')->all())->toBe([$myInventory->id]);
    $component->assertDontSee('ForeignDrink');
});

it('hides the stock valuation figure from employee on the dashboard', function () {
    [$venue] = TenantFixtures::independentVenues();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'unit_type' => 'piece',
        'purchase_price' => 42.42,
        'sell_price' => 9.99,
    ]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 1, 'previous_quantity' => 0, 'difference' => -1]);

    $this->actingAs($venue['employee']);
    $component = Livewire::test(Dashboard::class);
    $component->assertDontSee('42.42')->assertDontSee('Vrijednost zaliha');

    expect($component->get('canViewStockValue'))->toBeFalse()
        ->and($component->get('stockValue'))->toBeNull();

    $snapshot = json_encode($component->snapshot);
    expect($snapshot)->not->toContain('42.42')->and($snapshot)->not->toContain('purchase_price');
});

it('shows a correctly computed stock valuation to the owner on the dashboard, even on the venue\'s very first inventory', function () {
    [$venue] = TenantFixtures::independentVenues();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'unit_type' => 'piece',
        'purchase_price' => 42.42,
    ]);
    // Deliberately only ONE inventory — Phase 00 audit finding F-10 was
    // that the old dashboard wrongly showed 0 KM here because its stock
    // value calculation was gated behind having a *previous* inventory to
    // compare against. The new calculation does not depend on that at all.
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 2, 'previous_quantity' => 0, 'difference' => -2]);

    $this->actingAs($venue['owner']);
    $component = Livewire::test(Dashboard::class);
    expect($component->get('canViewStockValue'))->toBeTrue()
        ->and($component->get('stockValue'))->toBe(84.84);
    $component->assertSee('Vrijednost zaliha')->assertSee('84.84 KM');
});

it('hides purchase price from employee on a single inventory, and no longer shows the today\'s-price-based value to anyone', function () {
    [$venue] = TenantFixtures::independentVenues();
    $product = Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'CostlyDrink',
        'unit_type' => 'piece',
        'purchase_price' => 17.5,
    ]);
    $inventory = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 2, 'previous_quantity' => 0, 'difference' => -2]);

    $this->actingAs($venue['employee']);
    $employeeView = Livewire::test(Show::class, ['inventory' => $inventory]);
    $employeeView->assertDontSee('17.5')->assertDontSee('35.00');
    expect($employeeView->get('canViewStockValuation'))->toBeFalse();
    $employeeSnapshot = json_encode($employeeView->snapshot);
    expect($employeeSnapshot)->not->toContain('17.5')->and($employeeSnapshot)->not->toContain('purchase_price');

    // Phase 01.8.8.4: the "Vrijednost" figure (quantity x *today's*
    // purchase_price presented as if it were this historical inventory's
    // value) was removed for every role — see
    // docs/phases/PHASE_01_8_8_4_INVENTORY_HISTORY_REPORT.md §4 /
    // DECISION_LOG.md D-033. It was never a reliable number to begin with
    // (no historical price snapshot exists), so the fix is to stop
    // presenting it, not to extend it to a role that previously lacked it.
    $this->actingAs($venue['owner']);
    $ownerView = Livewire::test(Show::class, ['inventory' => $inventory]);
    $ownerView->assertDontSee('35.00')->assertDontSee('17.5');
    expect($ownerView->get('canViewStockValuation'))->toBeTrue();
});

it('enforces inventory policy abilities directly for every role', function () {
    [$venue, $other] = TenantFixtures::independentVenues();
    $admin = \App\Models\User::factory()->create(['is_super_admin' => true]);
    $mine = Inventory::create(['team_id' => $venue['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $venue['owner']->id]);
    $foreign = Inventory::create(['team_id' => $other['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $other['owner']->id]);

    expect(Gate::forUser($venue['owner'])->allows('create', Inventory::class))->toBeTrue()
        ->and(Gate::forUser($venue['employee'])->allows('create', Inventory::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Inventory::class))->toBeFalse()
        ->and(Gate::forUser($venue['owner'])->allows('view', $mine))->toBeTrue()
        ->and(Gate::forUser($venue['employee'])->allows('view', $mine))->toBeTrue()
        ->and(Gate::forUser($venue['owner'])->allows('view', $foreign))->toBeFalse()
        ->and(Gate::forUser($venue['owner'])->allows('viewStockValuation', $mine))->toBeTrue()
        ->and(Gate::forUser($venue['employee'])->allows('viewStockValuation', $mine))->toBeFalse();
});
