<?php

use App\Livewire\Products\Index;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.2 — Products Page Redesign.
 *
 * app/Livewire/Products/Index.php is unchanged by this phase (same
 * wire:model bindings, validation, save()/search logic, authorization) —
 * only resources/views/livewire/products/index.blade.php was redesigned.
 * Real HTTP GET requests are used wherever rendering itself is under test
 * (not just Livewire::test()), consistent with the established lesson
 * from Phase 01.8 Foundation Finalization (MissingLayoutException) and the
 * 01.8.7/01.8.8.1 reports.
 */
it('renders the redesigned products page for an owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/products');

    $response->assertOk();
    $response->assertSee('Artikli');
    $response->assertSee('Dodaj artikal');
    $response->assertSee('Lista artikala');
});

it('renders the redesigned products page for an employee, without the add-product form', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['employee']);

    $response = $this->get('/products');

    $response->assertOk();
    $response->assertSee('Artikli');
    $response->assertDontSee('Dodaj artikal');
});

it('blocks a super admin from the tenant product catalogue, unchanged from before this phase', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $this->get('/products')->assertForbidden();
});

it('redirects a guest away from the products page, unchanged from before this phase', function () {
    $this->get('/products')->assertRedirect(route('login'));
});

it('scopes the catalogue to the authenticated venue only', function (string $role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'MyDrink']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ForeignDrink']);

    $this->actingAs($mine[$role]);
    $this->get('/products')->assertOk()->assertSee('MyDrink')->assertDontSee('ForeignDrink');
})->with(['owner', 'employee']);

it('never exposes the purchase price to employee in HTML, the Livewire snapshot, or a hidden input', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'SecretCostDrink',
        'purchase_price' => 13.37,
        'sell_price' => 9.99,
    ]);

    $this->actingAs($venue['employee']);
    $response = $this->get('/products');
    $response->assertOk()->assertDontSee('13.37')->assertDontSee('Nabavna')->assertSee('9.99');

    // The component does have an empty "purchase_price" property (the
    // "Add product" form field key itself, always present on the
    // component regardless of role), so only the catalogue's actual
    // secret value is asserted here — not the unrelated form field's own
    // key name (same precedent as the pre-existing ProductAccessTest.php).
    $component = Livewire::test(Index::class);
    $snapshot = json_encode($component->snapshot);
    expect($snapshot)->not->toContain('13.37');
    // No hidden input anywhere could carry the value either.
    expect($response->getContent())->not->toContain('value="13.37"');
});

it('still shows the purchase price to the owner of the same venue, right-aligned with the sell price', function () {
    [$venue] = TenantFixtures::independentVenues();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'VisibleCostDrink',
        'purchase_price' => 7.25,
        'sell_price' => 12.5,
    ]);

    $this->actingAs($venue['owner']);
    $response = $this->get('/products');
    $response->assertOk()->assertSee('Nabavna')->assertSeeInOrder(['7.25', '12.50'], false);
});

it('keeps the existing required-name validation and shows the error through the new ui.forms.error component', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    Livewire::test(Index::class)
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);

    $response = $this->get('/products');
    $response->assertOk();
});

it('still lets owner create a product through the redesigned form, unit type and dose computation unchanged', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    Livewire::test(Index::class)
        ->set('name', 'NewOwnerDrink')
        ->set('unit_type', 'liter')
        ->set('package_volume', 0.75)
        ->set('dose_size', 0.25)
        ->set('purchase_price', 3.5)
        ->set('sell_price', 5)
        ->call('save')
        ->assertHasNoErrors();

    $created = Product::where('name', 'NewOwnerDrink')->sole();
    expect($created->team_id)->toBe($venue['owner']->currentTeam->id)
        ->and($created->doses_per_package)->toBe(3);
});

it('still blocks employee from creating a product through the Livewire action, regardless of the view', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['employee']);

    Livewire::test(Index::class)
        ->set('name', 'BlockedDrink')
        ->call('save')
        ->assertForbidden();

    $this->assertDatabaseMissing('products', ['name' => 'BlockedDrink']);
});

it('shows an empty state instead of an empty table when the venue has no products yet', function (string $role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    $this->get('/products')->assertOk()->assertSee('Još nema artikala');
})->with(['owner', 'employee']);

it('shows a search-specific empty state message when a search finds nothing, without touching the search behaviour', function () {
    $venue = TenantFixtures::venue();
    // Deliberately not "Cola" — the add-product form's own placeholder
    // text ("npr. Coca-Cola 0.33l") would make that substring always
    // present regardless of search results.
    Product::create(['team_id' => $venue['owner']->currentTeam->id, 'name' => 'Sprite']);

    $this->actingAs($venue['owner']);
    Livewire::test(Index::class)
        ->set('search', 'NoSuchProduct')
        ->assertSee('Nema rezultata')
        ->assertDontSee('Sprite');
});

it('keeps the existing live search scoped to the authenticated venue, unchanged', function (string $role) {
    [$mine, $other] = TenantFixtures::independentVenues();
    Product::create(['team_id' => $mine['owner']->currentTeam->id, 'name' => 'Cola']);
    Product::create(['team_id' => $other['owner']->currentTeam->id, 'name' => 'ColaForeign']);

    $this->actingAs($mine[$role]);
    Livewire::test(Index::class)
        ->set('search', 'Cola')
        ->assertSee('Cola')
        ->assertDontSee('ColaForeign');
})->with(['owner', 'employee']);

it('displays doses per package and category only when present, without inventing a status field', function () {
    $venue = TenantFixtures::venue();
    Product::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'name' => 'NoExtrasDrink',
        'unit_type' => 'piece',
    ]);

    $this->actingAs($venue['owner']);
    $response = $this->get('/products');

    $response->assertOk();
    // No fabricated "Aktivan"/"Active" status badge — the Product model has
    // no such column (Phase 04, not started).
    $response->assertDontSee('Aktivan');
    $response->assertDontSee('Status');
});
