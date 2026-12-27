{{--
    Phase 01.8 Foundation Finalization — fix for Livewire\Features\SupportPageComponents\MissingLayoutException.

    Livewire 3 treats a component used directly as a route target
    (Route::get('/x', Component::class)) as a "full-page component": it
    always renders the component's own view as *content* and wraps that
    content into a separate "layout" Blade component (default
    config('livewire.layout') = "components.layouts.app", which this
    project never had — it uses resources/views/layouts/*.blade.php, a
    different, non-Blade-component convention). That mismatch is exactly
    what produced the 500/MissingLayoutException, not a config problem.

    Fixing this per-component (via #[Layout('dev.preview-shell')] on
    App\Livewire\Dev\UiPreview, see app/Livewire/Dev/UiPreview.php) rather
    than publishing/overriding config('livewire.layout') keeps the change
    local to this one dev-only component, per the task's instruction not to
    touch the global Livewire layout configuration. No other Livewire
    component in this app is used as a full-page route target, so nothing
    else is affected either way.

    This is the actual HTML shell (doctype/head/body) — @vite/@livewireStyles
    go here, not in the component's own view, because that view is now only
    the inner {{ $slot }} content, not the full document.
--}}
<!DOCTYPE html>
<html lang="bs" class="bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventura — Design System Preview</title>
    @vite(['resources/css/app.css'])
    @livewireStyles
</head>
<body class="min-h-screen bg-canvas p-8 font-ui text-ink antialiased">
{{ $slot }}
@livewireScripts
</body>
</html>
