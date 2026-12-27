{{-- Outer scroll container + <table> element. Consumer provides <thead>/<tbody> using table-row/table-header/table-cell below. --}}

<div class="overflow-x-auto rounded-card border border-line bg-surface">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-line font-ui text-body']) }}>
        {{ $slot }}
    </table>
</div>
