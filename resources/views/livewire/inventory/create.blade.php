<div class="max-w-5xl mx-auto py-10">

    <h1 class="text-2xl font-bold mb-6 font-oswald">
        Nova inventura
    </h1>



    @if (session()->has('message'))
    <div class="bg-green-100 p-4 mb-6 rounded">
        {{ session('message') }}
    </div>
    @endif

    <div class="bg-white rounded shadow">

        <table class="w-full">

            <thead class="bg-gray-50 font-oswald">
                <tr>
                    <th class="text-left p-3">Artikal</th>
                    <th class="text-left p-3">Stanje</th>
                </tr>
            </thead>

            @foreach($this->groupedProducts as $category => $categoryProducts)

            <tbody x-data="{ open: true }">

                {{-- CATEGORY HEADER --}}
                <tr
                    class="bg-gray-100 cursor-pointer hover:bg-gray-200"
                    @click="open = !open">
                    <td colspan="2" class="p-0">
                        <div class="w-full flex justify-between items-center p-3 font-bold uppercase text-gray-600">
                            <span>{{ $category }}</span>

                            <span
                                x-text="open ? '▲' : '▼'"
                                class="text-xs"></span>
                        </div>
                    </td>
                </tr>

                {{-- PRODUCTS --}}
                @foreach ($categoryProducts as $product)

                <tr
                    x-show="open"
                    x-transition
                    class="border-b">

                    <td class="p-3 font-medium">
                        {{ $product->name }}

                        <div class="text-xs text-gray-400">
                            @if($product->unit_type === 'piece')
                            komad
                            @else
                            litar
                            @endif
                        </div>
                    </td>

                    <td class="p-4 text-center">

                        {{-- PIECE --}}
                        @if($product->unit_type === 'piece')

                        <div
                            x-data="{ qty: @entangle('quantities.' . $product->id) }"
                            class="inline-flex items-center bg-gray-50 border rounded-xl shadow-sm overflow-hidden">

                            <button
                                @click="qty = Math.max(0, qty - 1)"
                                class="w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-200 transition">
                                -
                            </button>

                            <input
                                type="number"
                                min="0"
                                x-model="qty"
                                placeholder="--"
                                class="w-20 text-center bg-transparent outline-none font-medium font-mono">

                            <button
                                @click="qty++"
                                class="w-10 h-10 flex items-center justify-center text-white bg-green-500 hover:bg-green-600 transition">
                                +
                            </button>

                        </div>

                        {{-- LITER --}}
                        @else

                        <div
                            x-data="{ qty: @entangle('volumes.' . $product->id) }"
                            class="inline-flex items-center bg-gray-50 border rounded-xl shadow-sm overflow-hidden">

                            <button
                                @click="qty = (Math.max(0, parseFloat(qty || 0) - 0.1)).toFixed(1)"
                                class="w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-200 transition">
                                -
                            </button>

                            <input
                                type="number"
                                step="0.1"
                                min="0"
                                x-model="qty"
                                placeholder="--"
                                class="w-20 text-center bg-transparent outline-none font-medium font-mono">

                            <button
                                @click="qty = (parseFloat(qty || 0) + 0.1).toFixed(1)"
                                class="w-10 h-10 flex items-center justify-center text-white bg-green-500 hover:bg-green-600 transition">
                                +
                            </button>

                        </div>

                        @endif

                    </td>

                </tr>

                @endforeach

            </tbody>

            @endforeach

        </table>

        <div class="p-6">

            <button
                wire:click="save"
                class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded font-oswald">
                Sačuvaj inventuru
            </button>

        </div>

    </div>

</div>