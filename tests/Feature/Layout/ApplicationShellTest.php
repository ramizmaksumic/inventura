<?php

use App\Models\Inventory;
use App\Models\User;
use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.7 — Application Layout, Sidebar & Header.
 *
 * Every test here hits a real, already-existing HTTP route with a real
 * Livewire full-page component or Blade controller response (not
 * Livewire::test()), specifically because the Phase 01.8 Foundation
 * Finalization session already proved that Livewire::test() cannot catch a
 * layout-wiring bug (MissingLayoutException) — only a real HTTP round-trip
 * through the actual route goes through Livewire's "full-page component"
 * dispatch and the <x-app-layout>/@component() layout rendering. See
 * docs/phases/PHASE_01_8_FOUNDATION_REPORT.md §12 and
 * tests/Feature/Dev/UiPreviewTest.php for that precedent.
 *
 * None of these tests touch Policies, Gates, middleware or the database
 * schema — they only assert what the shared shell (resources/views/layouts/admin.blade.php
 * + partials) renders for an already-authorized request. Navigation is not
 * a security mechanism (AGENTS.md §5); the actual authorization regression
 * proof is that the entire pre-existing Tenancy test suite (AccountAccessTest,
 * InventoryAccessTest, ResolveTenantTest, etc.) still passes unmodified
 * against the same Policies/Gates/middleware files, now rendering through
 * the new shell instead of the old one.
 */
it('renders the shared shell structure for an authenticated owner via a real HTTP request', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    $response->assertSeeInOrder([
        '<!DOCTYPE html>',
        '<aside',
        'inventura',
        'Glavna navigacija',
        'wire:snapshot',
        '</html>',
    ], false);
    // Mobile drawer wiring actually present in the markup, not just assumed.
    $response->assertSee('sidebarOpen', false);
    $response->assertSee('x-trap.inert.noscroll', false);
    $response->assertSee('-translate-x-full', false);
    $response->assertSee('aria-label="Otvori meni"', false);
});

it('shows owner navigation including disabled, non-linked previews for not-yet-built screens', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    $response->assertSee('Pregled');
    $response->assertSee('Artikli');
    $response->assertSee('Nova inventura');
    $response->assertSee('Historija inventura');
    // Owner-only future screens (Phase 03 Employee Management; no Settings
    // route yet) previewed but explicitly disabled, never a dead link.
    $response->assertSee('Zaposlenici');
    $response->assertSee('Postavke');
    $response->assertSee('Uskoro');
    $response->assertDontSee('href="#"', false);
});

it('shows employee navigation without owner-only management previews', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['employee']);

    $response = $this->get('/products');

    $response->assertOk();
    $response->assertSee('Pregled');
    $response->assertSee('Artikli');
    $response->assertSee('Nova inventura');
    $response->assertSee('Historija inventura');
    $response->assertDontSee('Zaposlenici');
    $response->assertDontSee('Postavke');
    $response->assertDontSee('Uskoro');
    $response->assertDontSee('href="#"', false);
});

it('highlights the active nav item for the current route and keeps it for a nested inventory detail page', function () {
    $venue = TenantFixtures::venue();
    $inventory = Inventory::create([
        'team_id' => $venue['owner']->currentTeam->id,
        'inventory_date' => '2026-02-01',
        'created_by' => $venue['owner']->id,
    ]);
    $this->actingAs($venue['owner']);

    // Top-level history list marks itself active.
    $this->get('/inventories/date')
        ->assertOk()
        ->assertSeeInOrder(['bg-primary-subtle text-primary', 'Historija inventura'], false);

    // A specific inventory's detail page is reached *from* history and
    // still highlights "Historija inventura" as the active section.
    $this->get("/inventory/{$inventory->id}")
        ->assertOk()
        ->assertSeeInOrder(['bg-primary-subtle text-primary', 'Historija inventura'], false);
});

it('shows a separate super admin navigation with no tenant business data, no team switcher, and no team name', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    $response = $this->get('/admin');

    $response->assertOk();
    $response->assertSee('Super Admin');
    $response->assertSee('Administracija');
    // None of the tenant business nav or data leaks into the Super Admin shell.
    $response->assertDontSee('Artikli');
    $response->assertDontSee('Nova inventura');
    $response->assertDontSee('Historija inventura');
    $response->assertDontSee('Zaposlenici');
    $response->assertDontSee('Postavke');
    $response->assertDontSee('Promijeni objekat');
    $response->assertDontSee('Kreiraj objekat');
});

it('renders the shared profile page through the same shell for every role', function (string $role) {
    $user = match ($role) {
        'owner' => TenantFixtures::venue()['owner'],
        'employee' => TenantFixtures::venue()['employee'],
        'super_admin' => User::factory()->create(['is_super_admin' => true]),
    };
    $this->actingAs($user);

    $this->get('/user/profile')
        ->assertOk()
        ->assertSee('<aside', false)
        ->assertSee('inventura', false);
})->with(['owner', 'employee', 'super_admin']);

it('keeps existing authorization intact through the new shell — a disallowed role still gets 403, not a rendered page', function ($role) {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue[$role]);

    // Owner/Employee are still blocked from the Super Admin screen by the
    // same pre-existing 'access-platform' Gate — the shell swap did not
    // touch app/Providers/AppServiceProvider.php or any Policy.
    $this->get('/admin')->assertForbidden();
})->with(['owner', 'employee']);

it('still redirects a guest away from every shell-wrapped page, unauthenticated', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with([
    '/inventory', '/products', '/inventories/create', '/inventories/date',
    '/admin', '/user/profile',
]);
