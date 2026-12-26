<div class="max-w-6xl mx-auto py-10">
    @if($canViewFinancials)
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">

        <div class="bg-blue-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Ukupno artikala</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ $productsCount }}
            </h2>
        </div>


        <div class="bg-green-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Vrijednost lagera</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ number_format($stockValue, 2) }} KM
            </h2>
        </div>


        <div class="bg-gray-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Prodano danas</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ number_format($todaySales, 2) }} KM
            </h2>
        </div>

        <div class="bg-red-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Manjak</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ number_format($todayShortage, 2) }} KM
            </h2>
        </div>

        <div class="bg-purple-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Vrijednost artikala</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ number_format($totalValue, 2) }} KM
            </h2>
        </div>

    </div>
    @else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">

        <div class="bg-blue-100 p-6 rounded-xl shadow">
            <p class="text-sm text-gray-500">Ukupno artikala</p>
            <h2 class="text-2xl font-semibold mt-2">
                {{ $productsCount }}
            </h2>
        </div>

        <div class="bg-gray-100 p-6 rounded-xl shadow flex items-center">
            <p class="text-sm text-gray-500">
                Finansijski rezultat inventure čeka definisanje metodologije obračuna (Phase 05).
                Nabavna cijena i vrijednost lagera dostupne su samo vlasniku objekta.
            </p>
        </div>

    </div>
    @endif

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
                    <th class="py-2">Artikal</th>
                    <th>Prethodno stanje</th>
                    <th>Trenutno stanje</th>
                    <th>Razlika</th>
                    @if($canViewFinancials)
                    <th>Cijena</th>
                    <th>Vrijednost</th>
                    @endif
                </tr>
            </thead>

            <tbody class="text-sm">

                @foreach($products as $product)

                @php
                $yesterday = $this->getYesterdayValue($product);
                $today = $this->getTodayValue($product);

                $difference = null;

                if (!is_null($today) && !is_null($yesterday)) {
                $difference = $today - $yesterday;
                }

                $value = $canViewFinancials ? -($difference * $product->purchase_price) : null;
                @endphp

                <tr class="border-b hover:bg-gray-50 hover:shadow-xl">

                    <td class="py-3 font-medium">
                        {{ $product->name }}
                    </td>

                    <td>
                        {{ $yesterday ?? '--' }}
                    </td>

                    <td>
                        @if(!is_null($today))
                        @if($product->unit_type === 'liter')
                        {{ number_format($today, 2) }}
                        @else
                        {{ $today }}
                        @endif
                        @else
                        --
                        @endif
                    </td>

                    <td class="{{ $difference < 0 ? 'text-red-600' : 'text-green-600' }}">
                        {{ $difference ?? '--' }}
                    </td>

                    @if($canViewFinancials)
                    <td>
                        {{ number_format($product->purchase_price, 2) }}
                    </td>

                    <td class="px-3 py-2
                    @if($difference > 0)
                        bg-green-300 text-green-800
                    @elseif($difference < 0)
                        bg-red-100 text-red-800
                    @else
                        bg-gray-50
                    @endif
                    ">
                        @if(!is_null($difference))
                        {{ number_format($value, 2) }} KM
                        @endif
                    </td>
                    @endif

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

</div>