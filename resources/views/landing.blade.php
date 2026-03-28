<!DOCTYPE html>
<html lang="bs">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <title>Inventura</title>

    @vite('resources/css/app.css')

</head>

<body class="bg-gray-50 text-gray-800 antialiased">

    <!-- NAVBAR -->

    <header class="bg-white/80 backdrop-blur border-b border-gray-200 sticky top-0 z-50">

        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">

            <div class="text-2xl tracking-wide">
                <a href="{{ route('landing') }}" class="font-oswald text-gray-900">
                    Inventura
                </a>
            </div>

            <div class="flex gap-6 items-center">

                <a href="{{ route('login') }}"
                    class="text-gray-600 hover:text-gray-900 font-medium">
                    Login
                </a>

                <a href="{{ route('register') }}"
                    class="bg-red-600 text-white px-5 py-2.5 rounded-xl hover:bg-red-700 transition font-medium shadow-sm">
                    Register
                </a>

            </div>

        </div>

    </header>


    <!-- HERO -->

    <section class="relative">

        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-20 left-1/2 -translate-x-1/2 w-[500px] h-[500px] bg-red-100 rounded-full blur-3xl opacity-30"></div>
        </div>

        <div class="max-w-7xl mx-auto px-6 py-28 flex flex-col md:flex-row items-center gap-16">

            <div class="flex-1 max-w-xl">

                <h1 class="text-4xl md:text-5xl lg:text-6xl font-oswald tracking-tight text-gray-900 leading-tight mb-6">
                    Jednostavno upravljajte
                    <span class="text-red-600">inventurom i zalihama</span>
                </h1>

                <p class="text-lg text-gray-600 mb-8 leading-relaxed">
                    Inventura vam omogućava da lako pratite stanje artikala,
                    vidite razlike između inventura i imate jasnu kontrolu
                    nad zalihama u vašem ugostiteljskom objektu.
                </p>

                <div class="flex gap-4">

                    <a href="{{ route('register') }}"
                        class="bg-red-600 text-white px-7 py-3 rounded-xl hover:bg-red-700 transition shadow-md font-medium">
                        Počnite
                    </a>

                    <a href="{{ route('login') }}"
                        class="border border-gray-300 px-7 py-3 rounded-xl hover:bg-gray-100 transition font-medium">
                        Login
                    </a>

                </div>

            </div>

            <div class="flex-1">

                <img src="{{ asset('images/inventory.png') }}"
                    alt="Inventory Image"
                    class="rounded-2xl shadow-2xl border border-gray-200">

            </div>

        </div>

    </section>

    <!-- CLIENTS -->
    <section class="bg-white border-y border-gray-200">

        <div class="max-w-7xl mx-auto px-6 py-16">

            <p class="text-center text-sm text-gray-500 mb-10 tracking-wide">
                Koriste ugostiteljski objekti i timovi koji žele bolju kontrolu inventure
            </p>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-8 items-center opacity-70">

                <div class="flex justify-center">
                    <img src="{{ asset('images/clients/erezervacije.png') }}"
                        class="h-12 grayscale hover:grayscale-0 transition cursor-pointer"
                        alt="">
                </div>

                <div class="flex justify-center">
                    <img src="{{ asset('images/clients/erezervacije.png') }}"
                        class="h-12 grayscale hover:grayscale-0 transition cursor-pointer"
                        alt="">
                </div>

                <div class="flex justify-center">
                    <img src="{{ asset('images/clients/erezervacije.png') }}"
                        class="h-12 grayscale hover:grayscale-0 transition cursor-pointer"
                        alt="">
                </div>

                <div class="flex justify-center">
                    <img src="{{ asset('images/clients/erezervacije.png') }}"
                        class="h-12 grayscale hover:grayscale-0 transition cursor-pointer"
                        alt="">
                </div>

                <div class="flex justify-center">
                    <img src="{{ asset('images/clients/erezervacije.png') }}"
                        class="h-12 grayscale hover:grayscale-0 transition cursor-pointer"
                        alt="">
                </div>

            </div>

        </div>

    </section>



    <!-- FEATURES -->

    <section class="bg-white border-y border-gray-200">

        <div class="max-w-7xl mx-auto px-6 py-24">

            <h2 class="text-3xl md:text-4xl font-oswald text-center mb-16 text-gray-900">
                Ključne funkcionalnosti
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10">

                <div class="bg-gray-50 p-8 rounded-2xl border border-gray-200 hover:shadow-lg transition">

                    <div class="w-10 h-10 mb-5 rounded-lg bg-red-100 flex items-center justify-center text-red-600 font-bold">
                        ✓
                    </div>

                    <h3 class="text-xl font-semibold mb-3">
                        Praćenje zaliha
                    </h3>

                    <p class="text-gray-600 leading-relaxed">
                        Jednostavno pratite stanje artikala i vidite kada je
                        vrijeme za novu narudžbu.
                    </p>

                </div>

                <div class="bg-gray-50 p-8 rounded-2xl border border-gray-200 hover:shadow-lg transition">

                    <div class="w-10 h-10 mb-5 rounded-lg bg-red-100 flex items-center justify-center text-red-600 font-bold">
                        ✓
                    </div>

                    <h3 class="text-xl font-semibold mb-3">
                        Izvještaji i analitika
                    </h3>

                    <p class="text-gray-600 leading-relaxed">
                        Pregled razlika između inventura i jasna analiza
                        potrošnje artikala.
                    </p>

                </div>

                <div class="bg-gray-50 p-8 rounded-2xl border border-gray-200 hover:shadow-lg transition">

                    <div class="w-10 h-10 mb-5 rounded-lg bg-red-100 flex items-center justify-center text-red-600 font-bold">
                        ✓
                    </div>

                    <h3 class="text-xl font-semibold mb-3">
                        Više korisnika
                    </h3>

                    <p class="text-gray-600 leading-relaxed">
                        Omogućite svom timu da zajedno vodi inventuru
                        sa kontrolisanim pristupom.
                    </p>

                </div>

            </div>

        </div>

    </section>



    <!-- HOW IT WORKS -->

    <section>

        <div class="max-w-7xl mx-auto px-6 py-24 flex flex-col md:flex-row items-center gap-16">

            <div class="flex-1">

                <img src="{{ asset('images/how-it-works.png') }}"
                    alt="How It Works Image"
                    class="rounded-2xl shadow-xl border border-gray-200">

            </div>

            <div class="flex-1 max-w-xl">

                <h2 class="text-3xl md:text-4xl font-oswald mb-6 text-gray-900">
                    Kako funkcioniše?
                </h2>

                <p class="text-gray-600 mb-8 leading-relaxed">
                    Registrujte se, dodajte svoje artikle i počnite voditi
                    dnevne inventure. Aplikacija automatski prati razlike
                    između stanja i pomaže vam da imate potpunu kontrolu
                    nad zalihama.
                </p>

                <a href="{{ route('register') }}"
                    class="bg-red-600 text-white px-7 py-3 rounded-xl hover:bg-red-700 transition shadow-md font-medium">
                    Počnite
                </a>

            </div>

        </div>

    </section>

    <!-- Screenshot -->
    <section class="bg-gray-50 border-y border-gray-200">

        <div class="max-w-7xl mx-auto px-6 py-28">

            <h2 class="text-3xl md:text-4xl font-oswald text-center mb-16">
                Pregled aplikacije
            </h2>

            <div class="relative">

                <div class="absolute inset-0 flex justify-center">
                    <div class="w-[600px] h-[600px] bg-red-100 blur-3xl opacity-30 rounded-full"></div>
                </div>

                <div class="relative rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">

                    <img
                        src="{{ asset('images/inventory.png') }}"
                        alt="Dashboard preview"
                        class="w-full">

                </div>

            </div>

        </div>

    </section>

    <!-- Pricing -->

    <section class="bg-white">

        <div class="max-w-7xl mx-auto px-6 py-28">

            <h2 class="text-3xl md:text-4xl font-oswald text-center mb-16">
                Jednostavne cijene
            </h2>

            <div class="grid md:grid-cols-3 gap-10 max-w-5xl mx-auto">

                <!-- STARTER -->

                <div class="border border-gray-200 rounded-2xl p-8">

                    <h3 class="font-semibold text-lg mb-4">
                        Starter
                    </h3>

                    <p class="text-4xl font-bold mb-6">
                        Besplatno
                    </p>

                    <ul class="space-y-3 text-gray-600 mb-8">
                        <li>✓ do 50 artikala</li>
                        <li>✓ osnovna inventura</li>
                        <li>✓ izvještaji</li>
                    </ul>

                    <a href="{{ route('register') }}"
                        class="block text-center border border-gray-300 py-3 rounded-lg hover:bg-gray-100">
                        Počnite
                    </a>

                </div>


                <!-- PRO -->

                <div class="border-2 border-red-600 rounded-2xl p-8 shadow-lg">

                    <h3 class="font-semibold text-lg mb-4">
                        Pro
                    </h3>

                    <p class="text-4xl font-bold mb-6">
                        15 KM
                        <span class="text-sm text-gray-500">/ mj</span>
                    </p>

                    <ul class="space-y-3 text-gray-600 mb-8">
                        <li>✓ neograničeno artikala</li>
                        <li>✓ više korisnika</li>
                        <li>✓ napredni izvještaji</li>
                    </ul>

                    <a href="{{ route('register') }}"
                        class="block text-center bg-red-600 text-white py-3 rounded-lg hover:bg-red-700">
                        Počnite
                    </a>

                </div>


                <!-- BUSINESS -->

                <div class="border border-gray-200 rounded-2xl p-8">

                    <h3 class="font-semibold text-lg mb-4">
                        Business
                    </h3>

                    <p class="text-4xl font-bold mb-6">
                        Kontakt
                    </p>

                    <ul class="space-y-3 text-gray-600 mb-8">
                        <li>✓ više objekata</li>
                        <li>✓ timovi</li>
                        <li>✓ custom izvještaji</li>
                    </ul>

                    <a href="#"
                        class="block text-center border border-gray-300 py-3 rounded-lg hover:bg-gray-100">
                        Kontakt
                    </a>

                </div>

            </div>

        </div>

    </section>



    <!-- CTA -->

    <section class="bg-gray-900 text-white">

        <div class="max-w-7xl mx-auto px-6 py-24 text-center">

            <h2 class="text-3xl md:text-4xl font-oswald mb-6">
                Spremni za početak?
            </h2>

            <p class="text-gray-400 mb-10 max-w-2xl mx-auto">
                Pridružite se ugostiteljskim objektima koji već koriste
                Inventuru za jednostavno upravljanje zalihama.
            </p>

            <a href="{{ route('register') }}"
                class="bg-red-600 text-white px-8 py-3 rounded-xl hover:bg-red-700 transition shadow-md font-medium">
                Kreiraj račun
            </a>

        </div>

    </section>

    <!-- FAQ -->
    <section id="faq" class="bg-gray-50 border-y border-gray-200">

        <div class="max-w-4xl mx-auto px-6 py-28">

            <h2 class="text-3xl md:text-4xl font-oswald text-center mb-16">
                Česta pitanja
            </h2>

            <div x-data="{ open: null }" class="space-y-4">

                {{-- ITEM 1 --}}

                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">

                    <button
                        @click="open === 1 ? open = null : open = 1"
                        class="w-full flex justify-between items-center p-6 text-left">

                        <span class="font-semibold">
                            Da li je aplikacija namijenjena samo za kafiće?
                        </span>

                        <svg
                            :class="open === 1 ? 'rotate-180' : ''"
                            class="w-5 h-5 transition-transform duration-200 text-gray-500"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7" />

                        </svg>

                    </button>

                    <div
                        x-show="open === 1"
                        x-collapse
                        class="px-6 pb-6 text-gray-600">

                        Ne. Aplikacija se može koristiti za bilo koji tip poslovanja
                        gdje je potrebno voditi inventuru.

                    </div>

                </div>



                {{-- ITEM 2 --}}

                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">

                    <button
                        @click="open === 2 ? open = null : open = 2"
                        class="w-full flex justify-between items-center p-6 text-left">

                        <span class="font-semibold">
                            Koliko je teško početi koristiti aplikaciju?
                        </span>

                        <svg
                            :class="open === 2 ? 'rotate-180' : ''"
                            class="w-5 h-5 transition-transform duration-200 text-gray-500"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7" />

                        </svg>

                    </button>

                    <div
                        x-show="open === 2"
                        x-collapse
                        class="px-6 pb-6 text-gray-600">

                        Registracija traje manje od minute. Nakon toga možete odmah
                        dodati artikle i početi voditi inventuru.

                    </div>

                </div>



                {{-- ITEM 3 --}}

                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">

                    <button
                        @click="open === 3 ? open = null : open = 3"
                        class="w-full flex justify-between items-center p-6 text-left">

                        <span class="font-semibold">
                            Da li aplikacija podržava više korisnika?
                        </span>

                        <svg
                            :class="open === 3 ? 'rotate-180' : ''"
                            class="w-5 h-5 transition-transform duration-200 text-gray-500"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7" />

                        </svg>

                    </button>

                    <div
                        x-show="open === 3"
                        x-collapse
                        class="px-6 pb-6 text-gray-600">

                        Da. Možete dodati više članova tima i upravljati njihovim
                        pristupom inventuri.

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- FOOTER -->

    <footer class="bg-black text-gray-400 py-10">

        <div class="max-w-7xl mx-auto px-6 flex justify-between">

            <div class="font-oswald text-white">
                Inventura
            </div>

            <div>
                <span class="font-oswald">Reunion web & marketing © {{ date('Y') }}</span>
            </div>

        </div>

    </footer>

</body>

</html>