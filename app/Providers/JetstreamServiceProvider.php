<?php

namespace App\Providers;

use App\Actions\Jetstream\AddTeamMember;
use App\Actions\Jetstream\CreateTeam;
use App\Actions\Jetstream\DeleteTeam;
use App\Actions\Jetstream\DeleteUser;
use App\Actions\Jetstream\InviteTeamMember;
use App\Actions\Jetstream\RemoveTeamMember;
use App\Actions\Jetstream\UpdateTeamName;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;
use Laravel\Jetstream\Http\Livewire\CreateTeamForm;
use Laravel\Jetstream\Http\Livewire\DeleteTeamForm;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Laravel\Jetstream\Http\Livewire\TeamMemberManager;
use Laravel\Jetstream\Http\Livewire\UpdateTeamNameForm;
use Livewire\Livewire;

class JetstreamServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Jetstream::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePermissions();

        // Reject old signed Livewire snapshots as well as new component mounts.
        $guard = static function ($component, $params) {
            if ($component instanceof CreateTeamForm || $component instanceof DeleteTeamForm
                || $component instanceof DeleteUserForm || $component instanceof TeamMemberManager) {
                abort(403);
            }

            if ($component instanceof UpdateTeamNameForm) {
                $team = $component->team ?? $params['team'] ?? null;
                abort_unless($team && auth()->user()?->can('update', $team), 403);
            }
        };
        Livewire::listen('mount', $guard);
        Livewire::listen('hydrate', $guard);

        Jetstream::createTeamsUsing(CreateTeam::class);
        Jetstream::updateTeamNamesUsing(UpdateTeamName::class);
        Jetstream::addTeamMembersUsing(AddTeamMember::class);
        Jetstream::inviteTeamMembersUsing(InviteTeamMember::class);
        Jetstream::removeTeamMembersUsing(RemoveTeamMember::class);
        Jetstream::deleteTeamsUsing(DeleteTeam::class);
        Jetstream::deleteUsersUsing(DeleteUser::class);
    }

    /**
     * Configure the roles and permissions that are available within the application.
     */
    protected function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions(['read']);

        // The only pivot role the database allows (team_user_role_employee_check,
        // Phase 01.6). This registration is documentation only: authorization
        // itself is decided by App\Policies via App\Tenancy\ResolveTenant, not
        // by Jetstream's own permission system, which the application does
        // not call anywhere.
        Jetstream::role('employee', 'Konobar', [
            'read',
        ])->description('Zaposlenik objekta: pregled artikala i prodajnih cijena, unos i pregled inventure.');
    }
}
