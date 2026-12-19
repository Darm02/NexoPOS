<?php

namespace Tests\Feature;

use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderDiscountValidityTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_a_flat_discount_does_not_require_a_percentage(): void
    {
        $this->bootOrderFixtures();

        $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ], [], [
            'discount_type' => 'flat',
            'discount' => 1,
        ] ) );
    }

    public function test_the_percentage_limits_only_apply_to_percentage_discounts(): void
    {
        $this->bootOrderFixtures();

        $line = $this->line( $this->stockedUnit() );

        $this->createOrder( $this->orderPayload( [ $line ], [], [
            'discount_type' => 'flat',
            'discount' => 1,
            'discount_percentage' => 150,
        ] ) );

        foreach ( [ -5, 150 ] as $percentage ) {
            $this->postJson( 'api/orders', $this->orderPayload( [ $line ], [], [
                'discount_type' => 'percentage',
                'discount_percentage' => $percentage,
            ] ) )->assertStatus( 403 );
        }
    }
}
