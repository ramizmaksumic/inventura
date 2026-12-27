{{--
    Phase 01.8.8.5: replaces the default Jetstream SVG mark with the same
    text wordmark used in the sidebar (layouts/partials/sidebar.blade.php)
    — "inventura." in font-ui/text-ink with a primary-coloured full stop —
    so the guest screens and the authenticated shell share one identity
    instead of two different logos.
--}}
<a href="{{ route('landing') }}" class="font-ui text-page-title font-bold text-ink">
    inventura<span class="text-primary">.</span>
</a>
