<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderProduct;
use App\Models\OrderProductRefund;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderRefundGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    private function refund( Order $order, array $lines, float $total ): TestResponse
    {
        return $this->postJson( 'api/orders/' . $order->id . '/refund', [
            'products' => $lines,
            'total' => $total,
            'payment' => [ 'identifier' => OrderPayment::PAYMENT_ACCOUNT ],
            'refund_shipping' => false,
        ] );
    }

    private function refundLine( OrderProduct $orderProduct, float $quantity ): array
    {
        return [
            'id' => $orderProduct->id,
            'quantity' => $quantity,
            'unit_price' => $orderProduct->unit_price,
            'condition' => OrderProductRefund::CONDITION_UNSPOILED,
            'description' => 'returned',
        ];
    }

    private function balance(): float
    {
        return (float) $this->customer->fresh()->account_amount;
    }

    public function test_the_account_is_never_credited_more_than_the_refund(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ] ) );
        $balance = $this->balance();

        $this->refund( $order, [ $this->refundLine( $order->products()->first(), 1 ) ], 100000 )->assertOk();

        $this->assertSame( $balance + 10, $this->balance() );
    }

    public function test_a_smaller_requested_amount_is_respected(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ] ) );
        $balance = $this->balance();

        $this->refund( $order, [ $this->refundLine( $order->products()->first(), 1 ) ], 4 )->assertOk();

        $this->assertSame( $balance + 4, $this->balance() );
    }
}
