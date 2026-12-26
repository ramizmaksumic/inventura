<?php

namespace App\Actions\Jetstream;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Jetstream\Contracts\RemovesTeamMembers;

class RemoveTeamMember implements RemovesTeamMembers
{
    public function remove(User $user, Team $team, User $teamMember): void
    {
        throw new AuthorizationException;
    }
}
