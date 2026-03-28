<div class="max-w-6xl mx-auto py-10">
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


    <div class="flex justify-between items-center mb-6">

        <h1 class="text-2xl font-bold">
            Inventura
        </h1>

        <a href="/inventories/create" class="bg-green-600 text-white px-4 py-2 rounded font-oswald">
            + Nova inventura
        </a>

    </div>

    <div class="bg-white rounded shadow p-6">

        <table class="w-full">

            <thead class="font-oswald">
                <tr class="border-b text-left text-sm">
                    <th class="py-2">Datum</th>

                    <th>Korisnik</th>
                    <th>Akcija</th>
                </tr>
            </thead>

            <tbody class="text-sm">

                @foreach ($allInventories as $inventory )

                <tr class="border-b hover:bg-gray-50 hover:shadow-xl">

                    <td class="py-3 font-medium">
                        {{ \Carbon\Carbon::parse($inventory->inventory_date)->format('d.m.Y') }}
                    </td>

                    <td>
                        {{ $inventory->user->name ?? '-' }}
                    </td>
                    <td>
                        <a
                            href="{{ route('inventory.show', $inventory->id) }}"
                            class="text-blue-600 hover:underline">
                            Pregled
                        </a>
                    </td>




                </tr>
                @endforeach




            </tbody>

        </table>
        <div class="p-4">
            {{ $allInventories->links() }}
        </div>

    </div>

</div>