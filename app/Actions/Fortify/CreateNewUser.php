<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        throw new AuthorizationException;
    }
}
