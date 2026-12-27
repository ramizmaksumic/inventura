{{-- Phase 01.8.7: now uses the shared application shell (sidebar + header,
     Super-Admin-only nav) instead of the bare guest/login-card layout, so
     Super Admin gets the same "zasebna navigacija" shell as every other
     role — content below is unchanged (still the Phase 02 "in progress"
     stub), per the instruction not to redesign screen content this phase. --}}
<x-app-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>
        <h1 class="text-xl font-semibold">Administracija platforme</h1>
        <p class="my-4">Administratorski panel je u pripremi.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button>Odjava</x-button>
        </form>
    </x-authentication-card>
</x-app-layout>
