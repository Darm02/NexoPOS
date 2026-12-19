<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class DashboardDataPermissionTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    private const ROUTES = [
        'api/dashboard/day',
        'api/dashboard/best-customers',
        'api/dashboard/best-cashiers',
        'api/dashboard/recent-orders',
        'api/dashboard/weeks',
    ];

    public function test_a_cashier_cannot_read_the_figures_of_widgets_it_cannot_see(): void
    {
        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.cashier' ), ['*'] );

        foreach ( self::ROUTES as $route ) {
            $this->assertEquals( 403, $this->json( 'GET', $route )->getStatusCode(), $route );
        }
    }

    public function test_a_store_administrator_can_still_load_the_widgets(): void
    {
        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.administrator' ), ['*'] );

        foreach ( self::ROUTES as $route ) {
            $this->assertEquals( 200, $this->json( 'GET', $route )->getStatusCode(), $route );
        }
    }
}
