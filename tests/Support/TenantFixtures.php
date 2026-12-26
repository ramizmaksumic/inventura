<?php

namespace Tests\Support;

use App\Models\User;

final class TenantFixtures
{
    /** @return array{owner: User, employee: User} */
    public static function venue(): array
    {
        $owner = User::factory()->owner()->create();
        $employee = User::factory()->employeeOf($owner->currentTeam)->create();

        return compact('owner', 'employee');
    }

    public static function independentVenues(): array
    {
        return [self::venue(), self::venue()];
    }
}
