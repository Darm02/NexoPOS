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

    public function test_the_same_line_cannot_be_refunded_twice_in_one_request(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit(), 2 ) ] ) );
        $line = $order->products()->first();
        $balance = $this->balance();

        $response = $this->refund( $order, [ $this->refundLine( $line, 2 ), $this->refundLine( $line, 2 ) ], 40 );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertSame( 2.0, (float) $line->fresh()->quantity );
        $this->assertSame( $balance, $this->balance() );
    }

    public function test_a_line_can_be_split_between_two_refund_entries(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit(), 2 ) ] ) );
        $line = $order->products()->first();

        $this->refund( $order, [ $this->refundLine( $line, 1 ), $this->refundLine( $line, 1 ) ], 20 )->assertOk();

        $this->assertSame( 0.0, (float) $line->fresh()->quantity );
    }

    public function test_a_line_from_another_order_cannot_be_refunded(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $unit ) ] ) );
        $other = $this->createOrder( $this->orderPayload( [ $this->line( $unit ) ] ) );
        $foreignLine = $other->products()->first();
        $balance = $this->balance();
        $stock = $this->stock( $unit );

        $response = $this->refund( $order, [ $this->refundLine( $foreignLine, 1 ) ], 10 );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertSame( 1.0, (float) $foreignLine->fresh()->quantity );
        $this->assertSame( $balance, $this->balance() );
        $this->assertSame( $stock, $this->stock( $unit ) );
    }
}
