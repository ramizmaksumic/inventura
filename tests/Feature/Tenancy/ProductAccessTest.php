<?php

use App\Livewire\Products\Index;
use App\Models\Product;
use App\Policies\ProductPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

it('lets owner view and create products, but confines them to their own venue', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink']);

    $this->actingAs($mine['owner']);
    $this->get('/products')->assertOk()->assertSee('MyDrink')->assertDontSee('ForeignDrink');

    Livewire::test(Index::class)
        ->set('name', 'NewOwnerDrink')
        ->set('purchase_price', 3.5)
        ->set('sell_price', 5)
        ->call('save')
        ->assertHasNoErrors();

    $created = Product::where('name', 'NewOwnerDrink')->sole();
    expect($created->team_id)->toBe($mine['owner']->currentTeam->id);
});

it('lets employee view products and sell prices but blocks creation', function () {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink', 'sell_price' => 4.5]);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink']);

    $this->actingAs($mine['employee']);
    $this->get('/products')->assertOk()->assertSee('MyDrink')->assertDontSee('ForeignDrink');

    Livewire::test(Index::class)
        ->set('name', 'BlockedDrink')
        ->call('save')
        ->assertForbidden();

    $this->assertDatabaseMissing('products', ['name' => 'BlockedDrink']);
});

it('never exposes the purchase price to employee in HTML or the Livewire snapshot', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'SecretCostDrink',
        'purchase_price' => 13.37,
        'sell_price' => 9.99,
    ]);

    $this->actingAs($venue['employee']);
    $this->get('/products')->assertOk()->assertDontSee('13.37')->assertSee('9.99');

    // The component does have an empty "purchase_price" property (the "Add
    // product" form field), so only the catalogue's actual secret value is
    // asserted here — not the unrelated form field's own key name.
    $component = Livewire::test(Index::class);
    $snapshot = json_encode($component->snapshot);
    expect($snapshot)->not->toContain('13.37');
});

it('still shows the purchase price to the owner of the same venue', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'VisibleCostDrink',
        'purchase_price' => 7.25,
    ]);

    $this->actingAs($venue['owner']);
    $this->get('/products')->assertOk()->assertSee('7.25');
});

it('enforces product policy abilities directly for every role', function () {
    [$venue, $other] = TenantFixtures::independentVenues();
    $admin = \App\Models\User::factory()->create(['is_super_admin' => true]);
    $mine = Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Mine']);
    $foreign = Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'Foreign']);

    expect(Gate::forUser($venue['owner'])->allows('create', Product::class))->toBeTrue()
        ->and(Gate::forUser($venue['employee'])->allows('create', Product::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', Product::class))->toBeFalse()
        ->and(Gate::forUser($venue['owner'])->allows('update', $mine))->toBeTrue()
        ->and(Gate::forUser($venue['employee'])->allows('update', $mine))->toBeFalse()
        ->and(Gate::forUser($venue['owner'])->allows('update', $foreign))->toBeFalse()
        ->and(Gate::forUser($venue['owner'])->allows('view', $foreign))->toBeFalse()
        ->and(Gate::forUser($venue['employee'])->allows('view', $mine))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('viewAny', Product::class))->toBeFalse();
});

it('scopes product search to the authenticated venue only', function ($role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Cola']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ColaForeign']);

    $this->actingAs($mine[$role]);
    Livewire::test(Index::class)
        ->set('search', 'Cola')
        ->assertSee('Cola')
        ->assertDontSee('ColaForeign');
})->with(['owner', 'employee']);
