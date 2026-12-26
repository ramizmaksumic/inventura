<div class="max-w-4xl mx-auto py-10">

    <h1 class="text-2xl font-bold mb-6">
        Artikli
    </h1>

    <!-- Search  -->
    <div class="relative mb-6 max-w-md">

        {{-- search icon --}}
        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
            <svg class="w-5 h-5 text-gray-400"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 21l-4.35-4.35m1.85-5.65a7.5 7.5 0 11-15 0a7.5 7.5 0 0115 0z" />
            </svg>
        </div>

        {{-- input --}}
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Pretraži artikle..."
            class="w-full pl-10 pr-10 py-2 border rounded-lg
               focus:ring-2 focus:ring-green-500
               focus:border-green-500 outline-none">

        {{-- clear button --}}
        @if($search)
        <button
            wire:click="$set('search','')"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">

            <svg class="w-5 h-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M6 18L18 6M6 6l12 12" />
            </svg>

        </button>
        @endif

    </div>

    @if($canManageProducts)
    <div class="bg-white p-6 rounded shadow mb-8">

        <h2 class="font-semibold mb-4">
            Dodaj artikal
        </h2>

        <div class="grid grid-cols-2 gap-4">

            <input
                type="text"
                placeholder="Naziv artikla"
                wire:model="name"
                class="border p-2 rounded">

            <select
                wire:model="unit_type"
                class="border p-2 rounded">

                <option value="piece">Komad</option>
                <option value="liter">Boca / Litar</option>

            </select>


            <div class="grid grid-cols-2 gap-4 mt-4">

                <input
                    type="number"
                    step="0.001"
                    placeholder="Zapremina boce (npr 0.7)"
                    wire:model="package_volume"
                    class="border p-2 rounded">

                <input
                    type="number"
                    step="0.001"
                    placeholder="Doza (npr 0.03)"
                    wire:model="dose_size"
                    class="border p-2 rounded">

            </div>



            <input
                type="text"
                placeholder="Kategorija"
                wire:model="category"
                class="border p-2 rounded">

            <input
                type="number"
                step="0.01"
                placeholder="Nabavna cijena"
                wire:model="purchase_price"
                class="border p-2 rounded">

            <input
                type="number"
                step="0.01"
                placeholder="Prodajna cijena"
                wire:model="sell_price"
                class="border p-2 rounded">

        </div>

        <button
            wire:click="save"
            class="mt-4 bg-green-600 text-white px-4 py-2 rounded">
            Sačuvaj
        </button>

    </div>
    @endif

    <div class="bg-white p-6 rounded shadow">

        <h2 class="font-semibold mb-4">
            Lista artikala
        </h2>

        <table class="w-full">

            <thead>
                <tr class="border-b">
                    <th class="text-left py-2">Naziv</th>
                    <th class="text-left">Kategorija</th>
                    <th class="text-left">Jedinica</th>
                    <th class="text-left">Doze</th>
                    @if($canViewPurchasePrice)
                    <th class="text-left">Nabavna</th>
                    @endif
                    <th class="text-left">Prodajna</th>
                </tr>
            </thead>

            <tbody class="">

                @foreach($products as $product)

                <tr class="border-b">

                    <td class="py-2">
                        {{ $product->name }}
                    </td>

                    <td>
                        {{ $product->category }}
                    </td>
                    <td>
                        {{ $product->unit_type }}
                    </td>
                    <td>
                        {{ $product->doses_per_package }}
                    </td>

                    @if($canViewPurchasePrice)
                    <td>
                        {{ $product->purchase_price }}
                    </td>
                    @endif

                    <td>
                        {{ $product->sell_price }}
                    </td>

                </tr>

                @endforeach

            </tbody>

        </table>

        <div class="mt-5">
            {{ $products->links() }}
        </div>

    </div>

</div>