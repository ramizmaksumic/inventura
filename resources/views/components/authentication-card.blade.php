{{--
    Phase 01.8.8.5: Clean SaaS guest shell — neutral canvas background,
    centered column, Inventura wordmark above a white bordered card with a
    discrete description line under it. Optimal form width (max-w-md,
    matches the app shell's own content rhythm) instead of the old
    shadow-only bg-gray-100 Jetstream card.
--}}
<div class="flex min-h-screen flex-col items-center justify-center gap-6 bg-canvas px-4 py-10">
    <div class="flex flex-col items-center gap-2">
        {{ $logo }}
        <p class="font-ui text-caption text-muted">Evidencija zaliha i inventure</p>
    </div>

    <div class="w-full max-w-md rounded-card border border-line bg-surface p-8 shadow-card">
        {{ $slot }}
    </div>
</div>
