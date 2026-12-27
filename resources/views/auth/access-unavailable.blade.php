<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo"><x-authentication-card-logo /></x-slot>

        <div class="flex items-start gap-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-warning-subtle">
                <x-ui.icon name="lock" class="size-5 text-warning" />
            </span>
            <div>
                <h1 class="font-ui text-section-title font-semibold text-ink">Pristup trenutno nije dostupan</h1>
                {{--
                    Phase 01.8.8.5 (task §7): wording stays deliberately
                    generic — this screen is reached whenever
                    App\Tenancy\ResolveTenant cannot resolve a single role
                    for the account (see app/Http/Middleware/
                    EnsureAccountAccess.php, unchanged), and the real cause
                    (no venue, ambiguous membership, deactivated venue...)
                    is exactly the kind of internal detail that must not be
                    surfaced to the end user.
                --}}
                <p class="mt-1 font-ui text-body text-muted">
                    Vaš nalog trenutno nema pristup nijednom dijelu aplikacije. Za pomoć se obratite podršci.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <x-button>Odjava</x-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
