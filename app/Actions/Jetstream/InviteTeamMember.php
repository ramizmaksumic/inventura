<?php

namespace App\Actions\Jetstream;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\InvitesTeamMembers;

class InviteTeamMember implements InvitesTeamMembers
{
    public function invite(User $user, Team $team, string $email, ?string $role = null): void
    {
        throw new AuthorizationException;
    }
}
