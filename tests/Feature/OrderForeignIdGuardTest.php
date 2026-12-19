<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\ProductUnitQuantity;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderForeignIdGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    private ProductUnitQuantity $unit;

    /**
     * An unpaid order with one line, one address and a partial payment.
     */
    private function victimOrder(): Order
    {
        return $this->createOrder( $this->orderPayload(
            [ $this->line( $this->unit, 2 ) ],
            [ $this->cash( 5 ) ],
            [ 'addresses' => [ 'billing' => [ 'first_name' => 'Original' ] ] ]
        ) );
    }

    private function ids( Order $order ): array
    {
        return [
            'line' => $order->products()->first(),
            'payment' => $order->payments()->first(),
            'address' => OrderAddress::where( 'order_id', $order->id )->where( 'type', 'billing' )->firstOrFail(),
        ];
    }

    private function assertUntouched( Order $order, array $records ): void
    {
        $this->assertSame( $order->id, (int) $records[ 'line' ]->fresh()->order_id );
        $this->assertSame( 2.0, (float) $records[ 'line' ]->fresh()->quantity );
        $this->assertSame( $order->id, (int) $records[ 'payment' ]->fresh()->order_id );
        $this->assertSame( 5.0, (float) $records[ 'payment' ]->fresh()->value );
        $this->assertSame( $order->id, (int) $records[ 'address' ]->fresh()->order_id );
        $this->assertSame( 'Original', $records[ 'address' ]->fresh()->first_name );
    }

    public function test_ids_from_another_order_are_rejected(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $victim = $this->victimOrder();
        $records = $this->ids( $victim );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->unit ) ], [] ) );
        $ownLine = $this->existingLine( $order->products()->first() );

        $attempts = [
            'line' => $this->orderPayload( [ $this->existingLine( $records[ 'line' ], [ 'quantity' => 1 ] ) ], [] ),
            'payment' => $this->orderPayload( [ $ownLine ], [ [ 'id' => $records[ 'payment' ]->id ] + $this->cash( 1 ) ] ),
            'address' => $this->orderPayload( [ $ownLine ], [], [
                'addresses' => [ 'billing' => [ 'id' => $records[ 'address' ]->id, 'first_name' => 'Changed' ] ],
            ] ),
        ];

        foreach ( $attempts as $name => $payload ) {
            $response = $this->updateOrder( $order, $payload );

            $this->assertSame( 403, $response->status(), $name . ': ' . $response->json( 'message' ) );
            $this->assertUntouched( $victim, $records );
        }
    }

    public function test_ids_are_rejected_while_creating_an_order(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $victim = $this->victimOrder();
        $records = $this->ids( $victim );

        $attempts = [
            'line' => $this->orderPayload( [ $this->existingLine( $records[ 'line' ], [ 'quantity' => 1 ] ) ] ),
            'payment' => $this->orderPayload( [ $this->line( $this->unit ) ], [ [ 'id' => $records[ 'payment' ]->id ] + $this->cash( 10 ) ] ),
            'address' => $this->orderPayload( [ $this->line( $this->unit ) ], null, [
                'addresses' => [ 'billing' => [ 'id' => $records[ 'address' ]->id, 'first_name' => 'Changed' ] ],
            ] ),
        ];

        foreach ( $attempts as $name => $payload ) {
            $response = $this->postJson( 'api/orders', $payload );

            $this->assertSame( 403, $response->status(), $name . ': ' . $response->json( 'message' ) );
            $this->assertUntouched( $victim, $records );
        }
    }

    public function test_a_line_from_another_order_cannot_be_added_to_an_order(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $victim = $this->victimOrder();
        $records = $this->ids( $victim );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->unit ) ], [] ) );

        $response = $this->postJson( 'api/orders/' . $order->id . '/products', [
            'products' => [ $this->existingLine( $records[ 'line' ], [ 'quantity' => 1 ] ) ],
        ] );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertUntouched( $victim, $records );
    }

    public function test_the_order_own_ids_are_still_accepted(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $order = $this->victimOrder();
        $records = $this->ids( $order );

        $this->updateOrder( $order, $this->orderPayload(
            [ $this->existingLine( $records[ 'line' ] ) ],
            $this->existingPayments( $order ),
            [ 'addresses' => [ 'billing' => [ 'id' => $records[ 'address' ]->id, 'first_name' => 'Original' ] ] ]
        ) )->assertOk();

        $this->assertUntouched( $order, $records );
    }
}
