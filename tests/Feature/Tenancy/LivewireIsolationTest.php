<?php

use App\Livewire\Inventory\Create;
use App\Livewire\Inventory\Dashboard;
use App\Livewire\Inventory\Show;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

it('rejects a stale inventory form after membership, status or role changes before any write', function ($change) {
    [$mine, $other] = TenantFixtures::independentVenues();
    $employee = $mine['employee'];
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);

    $this->actingAs($employee);
    $form = Livewire::test(Create::class)->set('quantities', [Product::sole()->id => 5]);

    $pivot = DB::table('team_user')->where('user_id', $employee->id);
    match ($change) {
        'removed' => $pivot->delete(),
        'moved' => $pivot->update(['team_id' => $other['owner']->currentTeam->id]),
        'inactive' => $employee->forceFill(['is_active' => false])->save(),
        'temporary' => $employee->forceFill(['must_change_password' => true])->save(),
    };

    $form->call('save')->assertForbidden();
    expect(Inventory::count())->toBe(0)->and(InventoryItem::count())->toBe(0);
})->with(['removed', 'moved', 'inactive', 'temporary']);

it('rejects a stale dashboard after the account loses access and never leaks a prior render', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Cola', 'purchase_price' => 5]);

    $this->actingAs($venue['owner']);
    $dashboard = Livewire::test(Dashboard::class);

    $venue['owner']->forceFill(['is_active' => false])->save();

    // Phase 01.8.8.1 removed the old per-product calculateDashboardStats()
    // public method along with the rest of the difference-based figures it
    // computed (see app/Livewire/Inventory/Dashboard.php). Livewire's own
    // built-in '$refresh' action still forces the exact same hydrate cycle
    // (EnforcesTenantAccess::bootEnforcesTenantAccess runs on every
    // hydrate, not just on a named method call) without depending on any
    // app-specific public method existing on the component.
    $dashboard->call('$refresh')->assertForbidden();
});

it('never displays an inventory item whose product was moved to a different venue than its inventory', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    $product = Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Cola', 'unit_type' => 'piece']);
    $inventory = Inventory::create(['team_id' => $mine['owner']->currentTeam->id, 'inventory_date' => now(), 'created_by' => $mine['owner']->id]);
    InventoryItem::create(['inventory_id' => $inventory->id, 'product_id' => $product->id, 'quantity' => 3, 'previous_quantity' => 0, 'difference' => -3]);

    // Simulate a corrupted row: the product now belongs to another venue
    // while the inventory (and the item) still point at mine.
    $product->forceFill(['team_id' => $other['owner']->currentTeam->id])->save();

    $this->actingAs($mine['owner']);
    $view = Livewire::test(Show::class, ['inventory' => $inventory]);
    expect($view->get('items'))->toHaveCount(0);
});

it('still rejects access to a foreign venue after a manipulated request attempts to pass its team id', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Mine']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'Foreign']);

    $this->actingAs($mine['owner']);
    request()->merge(['team_id' => $other['owner']->currentTeam->id]);

    $this->get('/products')->assertOk()->assertSee('Mine')->assertDontSee('Foreign');
});
