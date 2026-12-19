<?php

namespace Tests\Feature;

use App\Models\CustomerReward;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class CustomerRewardPermissionTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    private function createReward( int $customerId ): CustomerReward
    {
        return CustomerReward::withoutEvents( function () use ( $customerId ) {
            $reward = new CustomerReward;
            $reward->customer_id = $customerId;
            $reward->reward_id = 1;
            $reward->reward_name = 'Permission test';
            $reward->points = 1;
            $reward->target = 100;
            $reward->save();

            return $reward;
        } );
    }

    public function test_a_cashier_cannot_change_customer_reward_points(): void
    {
        $cashier = $this->createUserWithRole( 'nexopos.store.cashier' );
        $reward = $this->createReward( $cashier->id );

        Sanctum::actingAs( $cashier, ['*'] );

        $this->json( 'PUT', 'api/crud/ns.customers-rewards/' . $reward->id, [
            'general' => [ 'points' => 99, 'target' => 100 ],
        ] )->assertStatus( 403 );

        $this->assertEquals( 1, $reward->fresh()->points );
    }

    public function test_a_store_administrator_can_change_customer_reward_points(): void
    {
        $storeAdmin = $this->createUserWithRole( 'nexopos.store.administrator' );
        $reward = $this->createReward( $storeAdmin->id );

        Sanctum::actingAs( $storeAdmin, ['*'] );

        $this->json( 'PUT', 'api/crud/ns.customers-rewards/' . $reward->id, [
            'general' => [ 'points' => 5, 'target' => 100 ],
        ] )->assertOk();

        $this->assertEquals( 5, $reward->fresh()->points );
    }
}
