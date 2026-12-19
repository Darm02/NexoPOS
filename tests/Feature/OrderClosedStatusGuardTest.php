<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ProductUnitQuantity;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderClosedStatusGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    private ProductUnitQuantity $unit;

    private function voidOrder( Order $order ): void
    {
        $this->postJson( 'api/orders/' . $order->id . '/void', [ 'reason' => 'mistake' ] )->assertOk();
    }

    public function test_a_voided_order_cannot_be_voided_again(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->unit, 3 ) ] ) );
        $this->voidOrder( $order );

        $response = $this->postJson( 'api/orders/' . $order->id . '/void', [ 'reason' => 'again' ] );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertSame( 'mistake', $order->fresh()->voidance_reason );
        $this->assertSame( 100.0, $this->stock( $this->unit ) );
    }

    public function test_a_voided_order_cannot_be_paid_nor_edited(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->unit, 3 ) ], [] ) );
        $line = $order->products()->first();
        $this->voidOrder( $order );

        $this->assertOrderIsClosed( $order, $line, Order::PAYMENT_VOID );
        $this->assertSame( 100.0, $this->stock( $this->unit ) );
    }

    public function test_refunded_orders_cannot_be_paid_nor_edited(): void
    {
        $this->bootOrderFixtures();
        $this->unit = $this->stockedUnit();

        foreach ( [ 1 => Order::PAYMENT_PARTIALLY_REFUNDED, 3 => Order::PAYMENT_REFUNDED ] as $quantity => $status ) {
            $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->unit, 3 ) ] ) );
            $line = $order->products()->first();

            $this->postJson( 'api/orders/' . $order->id . '/refund', [
                'products' => [ [ 'id' => $line->id, 'quantity' => $quantity, 'unit_price' => 10, 'condition' => 'unspoiled', 'description' => 'returned' ] ],
                'total' => $quantity * 10,
                'payment' => [ 'identifier' => 'account-payment' ],
            ] )->assertOk();

            $this->assertSame( $status, $order->fresh()->payment_status );
            $this->assertOrderIsClosed( $order, $line->fresh(), $status );
        }
    }

    private function assertOrderIsClosed( Order $order, $line, string $status ): void
    {
        $stock = $this->stock( $this->unit );
        $payments = $order->payments()->count();
        $payload = $this->orderPayload( [ $this->line( $this->unit, 1 ) ], [] );

        $attempts = [
            'payment' => fn() => $this->postJson( 'api/orders/' . $order->id . '/payments', $this->cash( 30 ) ),
            'update' => fn() => $this->updateOrder( $order, $payload ),
            'add product' => fn() => $this->postJson( 'api/orders/' . $order->id . '/products', [ 'products' => $payload[ 'products' ] ] ),
            'delete product' => fn() => $this->deleteJson( 'api/orders/' . $order->id . '/products/' . $line->id ),
        ];

        foreach ( $attempts as $name => $attempt ) {
            $response = $attempt();

            $this->assertSame( 403, $response->status(), $name . ': ' . $response->json( 'message' ) );
        }

        $this->assertSame( $status, $order->fresh()->payment_status );
        $this->assertSame( $payments, $order->payments()->count() );
        $this->assertSame( 1, $order->products()->count() );
        $this->assertSame( $stock, $this->stock( $this->unit ) );
    }
}
