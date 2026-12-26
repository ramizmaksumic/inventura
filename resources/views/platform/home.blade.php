<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>
        <h1 class="text-xl font-semibold">Administracija platforme</h1>
        <p class="my-4">Administratorski panel je u pripremi.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button>Odjava</x-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
