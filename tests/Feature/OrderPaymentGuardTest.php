<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderPaymentGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_negative_payment_is_rejected_on_an_existing_order(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ], [] ) );
        $balance = (float) $this->customer->fresh()->account_amount;

        $response = $this->postJson( 'api/orders/' . $order->id . '/payments', [
            'identifier' => OrderPayment::PAYMENT_ACCOUNT,
            'value' => -1000,
        ] );

        $this->assertNotSame( 200, $response->status() );
        $this->assertSame( $balance, (float) $this->customer->fresh()->account_amount );
        $this->assertSame( 0, $order->payments()->count() );
    }

    public function test_negative_payment_is_rejected_while_creating_an_order(): void
    {
        $this->bootOrderFixtures();

        $balance = (float) $this->customer->fresh()->account_amount;
        $orders = Order::count();

        $response = $this->postJson( 'api/orders', $this->orderPayload(
            [ $this->line( $this->stockedUnit() ) ],
            [ $this->cash( 1010 ), [ 'identifier' => OrderPayment::PAYMENT_ACCOUNT, 'value' => -1000 ] ]
        ) );

        $this->assertNotSame( 200, $response->status() );
        $this->assertSame( $balance, (float) $this->customer->fresh()->account_amount );
        $this->assertSame( $orders, Order::count() );
    }

    public function test_a_zero_payment_is_still_accepted(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ], [] ) );

        $this->postJson( 'api/orders/' . $order->id . '/payments', $this->cash( 0 ) )->assertOk();
    }
}
