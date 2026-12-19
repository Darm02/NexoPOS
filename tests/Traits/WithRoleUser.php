<?php

namespace Tests\Traits;

use App\Models\Role;
use App\Models\User;
use App\Services\UsersService;
use Illuminate\Support\Str;

trait WithRoleUser
{
    /**
     * Creates a fresh user that only has the provided role.
     */
    protected function createUserWithRole( string $namespace ): User
    {
        $previousRole = ns()->option->get( 'ns_registration_role' );
        $previousValidation = ns()->option->get( 'ns_registration_validated' );

        ns()->option->set( 'ns_registration_role', Role::namespace( $namespace )->id );
        ns()->option->set( 'ns_registration_validated', 'no' );

        $result = app( UsersService::class )->setUser( [
            'username' => 'role_test_' . Str::random( 8 ),
            'email' => 'role_test_' . Str::random( 8 ) . '@nexopos-test.invalid',
            'password' => Str::random( 16 ),
            'active' => true,
        ] );

        ns()->option->set( 'ns_registration_role', $previousRole );
        ns()->option->set( 'ns_registration_validated', $previousValidation );

        return $result['data']['user'];
    }
}
