<?php

namespace Tests\Feature;

use App\Models\Order;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderInputGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    private function assertOrderRefused( array $payload ): void
    {
        $orders = Order::count();

        $response = $this->postJson( 'api/orders', $payload );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertSame( $orders, Order::count() );
    }

    public function test_a_line_quantity_must_be_greater_than_zero(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();

        $this->assertOrderRefused( $this->orderPayload( [ $this->line( $unit, -1 ) ], [] ) );
        $this->assertOrderRefused( $this->orderPayload( [ $this->line( $unit, 0 ) ], [] ) );
        $this->assertSame( 100.0, $this->stock( $unit ) );
    }

    public function test_shipping_cannot_be_negative(): void
    {
        $this->bootOrderFixtures();

        $this->assertOrderRefused( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ], null, [ 'shipping' => -5 ] ) );
    }

    public function test_the_unit_quantity_must_belong_to_the_product(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit( 0 );
        $otherUnit = $this->stockedUnit( 1 );

        $this->assertNotSame( $unit->product_id, $otherUnit->product_id );

        $this->assertOrderRefused( $this->orderPayload( [
            $this->line( $unit, 1, [ 'unit_quantity_id' => $otherUnit->id ] ),
        ] ) );
    }
}
