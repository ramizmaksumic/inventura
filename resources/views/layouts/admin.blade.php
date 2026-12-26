<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Inventura</title>

    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles

</head>

<body class="bg-gradient-to-br from-gray-100 to-gray-200 h-screen">

    <div class="flex flex-col md:flex-row h-screen p-6 gap-6">

        <!-- SIDEBAR -->

        <aside class="w-full md:w-64 bg-white rounded-2xl shadow-lg p-6 flex flex-col font-oswald">

            <div class="text-xl font-bold mb-10 text-center">
                <img src="{{ auth()->user()->profile_photo_path ?? asset('images/logo.png') }}" alt="Logo">
                <small class="font-normal text-gray-500">{{ auth()->user()->currentTeam->name ?? 'Objekat nije imenovan' }}</small>
            </div>

            <nav class="space-y-2">

                <a href="/inventory"
                    class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-100 font-bold text-gray-900 bg-green-100 hover:shadow-md">

                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                    </svg>


                    Dashboard
                </a>


                <a href="/inventories/create"
                    class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-100 font-bold text-gray-900 bg-green-100 hover:shadow-md">

                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V13.5Zm0 2.25h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V18Zm2.498-6.75h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V13.5Zm0 2.25h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V18Zm2.504-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5Zm0 2.25h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V18Zm2.498-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5ZM8.25 6h7.5v2.25h-7.5V6ZM12 2.25c-1.892 0-3.758.11-5.593.322C5.307 2.7 4.5 3.65 4.5 4.757V19.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V4.757c0-1.108-.806-2.057-1.907-2.185A48.507 48.507 0 0 0 12 2.25Z" />
                    </svg>


                    Nova inventura
                </a>


                <a href="/products"
                    class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-100 font-bold text-gray-900 bg-green-100 hover:shadow-md">

                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>


                    Artikli
                </a>
                <a href="{{route('inventories.date')}}"
                    class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-100 font-bold text-gray-900 bg-green-100 hover:shadow-md">


                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                    </svg>



                    Inventure
                </a>

            </nav>


            <div class="mt-auto text-sm text-gray-400">
                Trenutno ste prijavljeni kao {{ auth()->user()->name }}
                <a class="block" href="{{ route('profile.show') }}">Profil</a>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="text-red-500 hover:text-red-700">
                        Odjava
                    </button>
                </form>
            </div>

        </aside>


        <!-- MAIN PANEL -->

        <div class="flex-1 bg-white rounded-2xl shadow-lg flex flex-col">

            <!-- TOPBAR -->

            <header class="flex justify-end p-6 border-b">



                <div class="flex items-center gap-4">

                    <span class="text-gray-600">
                        {{ auth()->user()->name }}
                    </span>

                    <div class="w-9 h-9 bg-gray-200 rounded-full"></div>

                </div>

            </header>


            <!-- CONTENT -->

            <main class="p-6 overflow-y-auto flex-1">

                {{ $slot }}

            </main>

        </div>

    </div>

    @livewireScripts

</body>

</html>
