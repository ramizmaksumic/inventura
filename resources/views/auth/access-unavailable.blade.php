<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>
        <h1 class="text-xl font-semibold">Pristup trenutno nije dostupan</h1>
        <p class="my-4">Za pomoć se obratite podršci.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button>Odjava</x-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
