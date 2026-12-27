<?php

use Tests\Support\TenantFixtures;

/**
 * Phase 01.8.8.1 — Application Shell Refinement, extending the Phase 01.8.7
 * coverage in ApplicationShellTest.php (left untouched as the historical
 * record of that phase). Covers only the four fixes this phase made:
 * duplicated header title, redundant breadcrumb text, missing dropdown
 * affordance, and the mobile-drawer-stays-tabbable-when-closed
 * accessibility gap flagged in docs/phases/PHASE_01_8_7_LAYOUT_REPORT.md §9.
 *
 * The breakpoint-crossing reset (matchMedia 'change' listener) is real
 * browser behaviour Pest cannot execute — these tests confirm the Alpine
 * wiring that implements it is actually present in the rendered HTML, not
 * that resizing a real window behaves correctly. See this phase's report
 * §10 for the manual browser verification steps covering that part.
 */
it('no longer shows the page title twice in the header', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    // The old, now-removed header <h1> used this exact class combination;
    // its absence (while the breadcrumb below still renders) is the fix.
    $response->assertDontSee('<h1 class="truncate font-ui text-section-title text-ink">', false);
    $response->assertSee('aria-label="Breadcrumb"', false);
});

it('gives the account dropdown trigger a visible chevron indicator', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    // The chevron-down icon renders as raw SVG path data, not its registry
    // name — assert the actual path, right after the user's name in the
    // dropdown trigger button.
    $this->get('/inventory')->assertOk()->assertSeeInOrder([
        $venue['owner']->name,
        'm6 9 6 6 6-6',
    ], false);
});

it('keeps the closed mobile drawer out of tab order while the desktop sidebar stays reachable', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    // The aside itself is bound to go `inert` only when mobile AND closed
    // — never on desktop, regardless of sidebarOpen.
    $response->assertSee(':inert="!isDesktop && !sidebarOpen"', false);
});

it('resets the mobile drawer state when the viewport crosses into desktop width', function () {
    $venue = TenantFixtures::venue();
    $this->actingAs($venue['owner']);

    $response = $this->get('/inventory');

    $response->assertOk();
    $response->assertSee("isDesktop: window.matchMedia('(min-width: 1024px)').matches", false);
    $response->assertSeeInOrder([
        "query.addEventListener('change'",
        'this.isDesktop = event.matches;',
        'this.sidebarOpen = false;',
    ], false);
});
