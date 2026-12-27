<?php

use Illuminate\Support\ViewErrorBag;

/**
 * Phase 01.8.4-6 — purely structural rendering checks for the new
 * resources/views/components/ui/* foundation. These do not touch
 * authorization, tenancy or business data; they only prove the individual
 * Blade components compile and render without error.
 *
 * The full dev.ui-preview page is no longer rendered here as a bare
 * view()->render() call: since Phase 01.8 Foundation Finalization it hosts
 * live <x-ui.overlays.modal>/<x-ui.overlays.confirmation-dialog> wired to
 * real Livewire wire:model properties, which need an actual Livewire
 * component context (@entangle requires $__livewire) to render at all. That
 * full-page coverage — including the interactive modal/confirmation/loading
 * pieces and the route's own authorization — now lives in
 * tests/Feature/Dev/UiPreviewTest.php (Livewire::test(), with Super Admin
 * auth), which is a strictly stronger proof than the old unauthenticated
 * static render was.
 */
beforeEach(function () {
    // Mirrors Illuminate\View\Middleware\ShareErrorsFromSession, which is
    // not in play for a bare view()->render() call outside the web
    // middleware pipeline.
    view()->share('errors', new ViewErrorBag);
});

it('renders every registered icon with non-empty path data', function () {
    $icons = [
        'check', 'x', 'x-circle', 'chevron-down', 'chevron-up', 'chevron-left', 'chevron-right',
        'alert-circle', 'alert-triangle', 'info', 'loader-2', 'inbox', 'search', 'user',
        'plus', 'trash-2', 'pencil', 'eye', 'eye-off', 'menu',
        'layout-dashboard', 'package', 'clipboard-list', 'history', 'users', 'settings',
        'log-out', 'warehouse', 'calendar', 'wallet', 'panel-left-close', 'panel-left-open',
    ];

    foreach ($icons as $icon) {
        $html = view('components.ui.icon', ['name' => $icon])->render();

        $hasShape = str_contains($html, '<path')
            || str_contains($html, '<circle')
            || str_contains($html, '<polyline')
            || str_contains($html, '<line')
            || str_contains($html, '<rect');

        expect($html)->toContain('<svg');
        expect($hasShape)->toBeTrue("Icon [{$icon}] rendered no shape element.");
    }
});

it('renders an unknown icon name as an empty svg instead of throwing', function () {
    $html = view('components.ui.icon', ['name' => 'definitely-not-a-real-icon'])->render();

    expect($html)->toContain('<svg');
});

it('applies danger styling to a form input only when invalid', function () {
    $clean = view('components.ui.forms.input', ['name' => 'demo', 'invalid' => false])->render();
    $invalid = view('components.ui.forms.input', ['name' => 'demo', 'invalid' => true])->render();

    expect($clean)->not->toContain('border-danger');
    expect($invalid)->toContain('border-danger');
});

it('renders every button variant with the expected color token', function () {
    $primary = view('components.ui.button', ['variant' => 'primary'])->with('slot', 'x')->render();
    $danger = view('components.ui.button', ['variant' => 'danger'])->with('slot', 'x')->render();

    expect($primary)->toContain('bg-primary');
    expect($danger)->toContain('bg-danger');
});

it('forwards arbitrary attributes (wire:model, wire:click, x-on) through to the rendered element', function () {
    $html = Illuminate\Support\Facades\Blade::render(
        '<x-ui.forms.input wire:model="foo" />'
    );

    expect($html)->toContain('wire:model="foo"');

    $html = Illuminate\Support\Facades\Blade::render(
        '<x-ui.button wire:click="save" wire:loading.attr="disabled">Save</x-ui.button>'
    );

    expect($html)->toContain('wire:click="save"')
        ->and($html)->toContain('wire:loading.attr="disabled"');
});
