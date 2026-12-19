<?php

namespace Tests\Feature;

use App\Models\Order;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderDeletionStockTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_deleting_a_sold_line_returns_its_stock(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $first, 3 ), $this->line( $second, 2 ) ], [] ) );
        $line = $order->products()->where( 'product_id', $second->product_id )->first();

        $this->deleteJson( 'api/orders/' . $order->id . '/products/' . $line->id )->assertOk();

        $this->assertSame( 97.0, $this->stock( $first ) );
        $this->assertSame( 100.0, $this->stock( $second ) );
    }

    public function test_deleting_a_line_of_a_held_order_does_not_add_stock(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->createOrder( $this->orderPayload(
            [ $this->line( $first, 3 ), $this->line( $second, 2 ) ],
            [],
            [ 'payment_status' => Order::PAYMENT_HOLD ]
        ) );
        $line = $order->products()->where( 'product_id', $second->product_id )->first();

        $this->deleteJson( 'api/orders/' . $order->id . '/products/' . $line->id )->assertOk();

        $this->assertSame( 100.0, $this->stock( $second ) );
    }

    public function test_deleting_a_due_order_returns_its_stock(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $unit, 3 ) ], [] ) );
        $order->payment_status = Order::PAYMENT_DUE;
        $order->save();

        $this->assertSame( 97.0, $this->stock( $unit ) );

        $this->deleteJson( 'api/orders/' . $order->id )->assertOk();

        $this->assertSame( 100.0, $this->stock( $unit ) );
    }
}
