<?php

use App\Enums\AccessRole;
use App\Models\User;
use App\Tenancy\ValidateAssignment;
use Tests\TestCase;

// Deliberately outside Feature's automatic RefreshDatabase transaction.
uses(TestCase::class);

it('refuses an assignment check outside the writers transaction', function () {
    expect(fn () => app(ValidateAssignment::class)->assertAssignable(new User, AccessRole::Owner))
        ->toThrow(LogicException::class, 'Assignment requires an active transaction.');
});
