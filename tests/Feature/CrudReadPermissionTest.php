<?php

namespace Tests\Feature;

use App\Models\PermissionAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class CrudReadPermissionTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    private const STORE_RESOURCES = [
        'ns.global-products-history',
        'ns.providers-products',
        'ns.coupons-orders-history',
        'ns.customers-coupons-history',
        'ns.customers-rewards',
    ];

    private function createAccessRequest( int $userId ): PermissionAccess
    {
        return PermissionAccess::withoutEvents( function () use ( $userId ) {
            $access = new PermissionAccess;
            $access->requester_id = $userId;
            $access->granter_id = $userId;
            $access->permission = 'nexopos.delete.orders';
            $access->status = PermissionAccess::PENDING;
            $access->save();

            return $access;
        } );
    }

    public function test_a_cashier_cannot_read_resources_it_has_no_permission_for(): void
    {
        $cashier = $this->createUserWithRole( 'nexopos.store.cashier' );
        Sanctum::actingAs( $cashier, ['*'] );

        foreach ( [ ...self::STORE_RESOURCES, 'ns.permissions-access' ] as $resource ) {
            $this->assertEquals( 403, $this->getJson( 'api/crud/' . $resource )->getStatusCode(), $resource );
        }

        $access = $this->createAccessRequest( $cashier->id );

        $this->postJson( 'api/crud/ns.permissions-access/bulk-actions', [
            'action' => 'delete_selected',
            'entries' => [ $access->id ],
        ] )->assertStatus( 403 );

        $this->assertNotNull( $access->fresh() );
    }

    public function test_a_store_administrator_can_still_read_the_store_resources(): void
    {
        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.administrator' ), ['*'] );

        foreach ( self::STORE_RESOURCES as $resource ) {
            $this->assertEquals( 200, $this->getJson( 'api/crud/' . $resource )->getStatusCode(), $resource );
        }
    }

    public function test_an_administrator_can_manage_the_access_requests(): void
    {
        $admin = $this->createUserWithRole( 'admin' );
        Sanctum::actingAs( $admin, ['*'] );

        $this->getJson( 'api/crud/ns.permissions-access' )->assertOk();

        $access = $this->createAccessRequest( $admin->id );

        $this->postJson( 'api/crud/ns.permissions-access/bulk-actions', [
            'action' => 'delete_selected',
            'entries' => [ $access->id ],
        ] )->assertOk();

        $this->assertNull( $access->fresh() );
    }
}
