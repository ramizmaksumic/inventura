{{--
    Phase 01.8.9 (sections 08/09) — Design System override of Livewire's
    own pagination view (vendor/livewire/livewire/src/Features/
    SupportPagination/views/tailwind.blade.php). Both real call sites,
    Products\Index and Inventory\Date (both `use WithPagination`), render
    through this view, not the plain Laravel pagination:: one — Livewire
    registers its own 'livewire' view namespace and ships its own
    tailwind/bootstrap themes independently of the framework's.

    Audit finding: the shipped view renders in English ("Previous", "Next",
    "Showing X to Y of Z results") via the framework's bundled
    lang/en/pagination.php fallback, and uses plain gray-*/blue-* Tailwind
    classes — both inconsistent with the rest of this application (Bosnian
    throughout since Phase 01.8.7, semantic ink/muted/line/primary tokens).

    Only restyled and translated — every wire:click action
    (previousPage/nextPage/gotoPage), wire:loading.attr, wire:key and the
    $paginator/$elements API are identical to the original, so paging keeps
    working exactly as before (same Livewire component state, so the
    existing search/filter state on Products/Date is preserved — paging is
    a property change on the same component, not a new request).
--}}
@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Navigacija kroz stranice" class="flex items-center justify-between">
            {{-- Mobile: Previous/Next only --}}
            <div class="flex flex-1 justify-between gap-2 sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex cursor-not-allowed items-center gap-1 rounded-button border border-line bg-surface px-3 py-2 font-ui text-label font-medium text-muted/60">
                        <x-ui.icon name="chevron-left" class="size-4" />
                        Prethodna
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="inline-flex items-center gap-1 rounded-button border border-line bg-surface px-3 py-2 font-ui text-label font-medium text-ink transition hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <x-ui.icon name="chevron-left" class="size-4" />
                        Prethodna
                    </button>
                @endif

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="inline-flex items-center gap-1 rounded-button border border-line bg-surface px-3 py-2 font-ui text-label font-medium text-ink transition hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        Sljedeća
                        <x-ui.icon name="chevron-right" class="size-4" />
                    </button>
                @else
                    <span class="inline-flex cursor-not-allowed items-center gap-1 rounded-button border border-line bg-surface px-3 py-2 font-ui text-label font-medium text-muted/60">
                        Sljedeća
                        <x-ui.icon name="chevron-right" class="size-4" />
                    </span>
                @endif
            </div>

            {{-- Desktop: result range + Previous/numbered/Next --}}
            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
                <p class="font-ui text-caption text-muted">
                    <span>Prikazano</span>
                    <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>
                    <span>do</span>
                    <span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
                    <span>od ukupno</span>
                    <span class="font-medium text-ink">{{ $paginator->total() }}</span>
                    <span>rezultata</span>
                </p>

                <div class="flex items-center gap-1">
                    {{-- Previous --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Prethodna stranica">
                            <span class="inline-flex size-9 cursor-not-allowed items-center justify-center rounded-button border border-line bg-surface text-muted/50" aria-hidden="true">
                                <x-ui.icon name="chevron-left" class="size-4" />
                            </span>
                        </span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" class="inline-flex size-9 items-center justify-center rounded-button border border-line bg-surface text-muted transition hover:bg-canvas hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label="Prethodna stranica">
                            <x-ui.icon name="chevron-left" class="size-4" />
                        </button>
                    @endif

                    {{-- Page numbers / "..." separators --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="inline-flex size-9 cursor-default items-center justify-center font-ui text-label font-medium text-muted">{{ $element }}</span>
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page">
                                            <span class="inline-flex size-9 cursor-default items-center justify-center rounded-button bg-primary-subtle font-ui text-label font-semibold text-primary">{{ $page }}</span>
                                        </span>
                                    @else
                                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="inline-flex size-9 items-center justify-center rounded-button font-ui text-label font-medium text-ink transition hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label="Idi na stranicu {{ $page }}">
                                            {{ $page }}
                                        </button>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next --}}
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" class="inline-flex size-9 items-center justify-center rounded-button border border-line bg-surface text-muted transition hover:bg-canvas hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label="Sljedeća stranica">
                            <x-ui.icon name="chevron-right" class="size-4" />
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="Sljedeća stranica">
                            <span class="inline-flex size-9 cursor-not-allowed items-center justify-center rounded-button border border-line bg-surface text-muted/50" aria-hidden="true">
                                <x-ui.icon name="chevron-right" class="size-4" />
                            </span>
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
