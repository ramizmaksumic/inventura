<div class="max-w-6xl mx-auto py-10">

    @php
    $totalValue = 0;

    foreach($items as $item) {

    $price = $item->product->purchase_price ?? 0;

    $qty = $item->product->unit_type === 'liter'
    ? $item->volume
    : $item->quantity;

    $totalValue += $qty * $price;
    }
    @endphp

    <h1 class="text-2xl font-bold mb-6 font-oswald">
        Inventura {{ \Carbon\Carbon::parse($inventory->inventory_date)->format('d.m.Y') }}
    </h1>

    <div class="mb-4 text-lg font-semibold">
        Vrijednost inventure:
        <span class="text-green-600">
            {{ number_format($totalValue,2) }} KM
        </span>
    </div>

    <div class="bg-white rounded shadow">

        <table class="w-full">

            <thead class="bg-gray-50 font-oswald">
                <tr>
                    <th class="text-left p-3">Artikal</th>
                    <th class="text-left p-3">Prethodno stanje</th>
                    <th class="text-left p-3">Trenutno stanje</th>
                    <th class="text-left p-3">Razlika</th>
                    <th class="text-left p-3">Vrijednost</th>
                </tr>
            </thead>

            <tbody>

                @foreach($items as $item)

                @php
                $price = $item->product->purchase_price ?? 0;

                $qty = $item->product->unit_type === 'liter'
                ? $item->volume
                : $item->quantity;

                $value = $qty * $price;
                @endphp

                <tr class="border-b">

                    <td class="p-3">
                        {{ $item->product->name }}
                    </td>

                    <td class="p-3">
                        @if($item->product->unit_type === 'liter')
                        {{ number_format($item->previous_volume,2) }}
                        @else
                        {{ $item->previous_quantity }}
                        @endif
                    </td>

                    <td class="p-3">
                        @if($item->product->unit_type === 'liter')
                        {{ number_format($item->volume,2) }}
                        @else
                        {{ $item->quantity }}
                        @endif
                    </td>

                    <td class="p-3
@if($item->difference > 0)
bg-red-100
@elseif($item->difference < 0)
bg-blue-100
@endif
">

                        @if($item->product->unit_type === 'liter')
                        {{ number_format($item->volume_difference,2) }}
                        @else
                        {{ $item->difference }}
                        @endif

                    </td>

                    <td class="p-3">
                        {{ number_format($value,2) }} KM
                    </td>

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

</div>