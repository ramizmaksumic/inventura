<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Tenancy\ResolveTenant;
use Closure;
use Illuminate\Http\Request;
use Livewire\Component;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireTenant
{
    public function __construct(private ResolveTenant $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->bindVenue();

        return $next($request);
    }

    private function bindVenue(): array
    {
        $context = $this->resolver->resolve();
        abort_unless($context?->teamId && ! auth()->user()->must_change_password, 403);
        $team = Team::find($context->teamId);
        abort_unless($team, 403);

        // Supply existing components with the proven relation, without saving a pointer.
        auth()->user()->setRelation('currentTeam', $team);

        return [$context->userId, $context->teamId, $context->role->value];
    }

    public static function protectLivewire(): void
    {
        $business = static fn (Component $component) => str_starts_with($component::class, 'App\\Livewire\\Inventory\\')
            || str_starts_with($component::class, 'App\\Livewire\\Products\\');

        Livewire::listen('mount', static function ($component) use ($business) {
            if ($business($component)) {
                app(self::class)->bindVenue();
            }
        });

        Livewire::listen('dehydrate', static function ($component, $context) use ($business) {
            if ($business($component)) {
                $context->addMemo('venueAccess', app(self::class)->bindVenue());
            }
        });

        Livewire::listen('hydrate', static function ($component, $memo) use ($business) {
            if ($business($component)) {
                abort_unless(($memo['venueAccess'] ?? null) === app(self::class)->bindVenue(), 403);
            }
        });
    }
}
