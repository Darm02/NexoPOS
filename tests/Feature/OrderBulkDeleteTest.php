<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderProduct;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderBulkDeleteTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_delete_selected_returns_the_stock_and_removes_the_order_records(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $unit, 3 ) ] ) );

        $this->assertSame( 97.0, $this->stock( $unit ) );

        $this->postJson( 'api/crud/ns.orders/bulk-actions', [
            'action' => 'delete_selected',
            'entries' => [ $order->id ],
        ] )->assertOk()->assertJson( [ 'data' => [ 'success' => 1, 'error' => 0 ] ] );

        $this->assertNull( Order::find( $order->id ) );
        $this->assertSame( 0, OrderProduct::where( 'order_id', $order->id )->count() );
        $this->assertSame( 0, OrderPayment::where( 'order_id', $order->id )->count() );
        $this->assertSame( 100.0, $this->stock( $unit ) );
    }
}
