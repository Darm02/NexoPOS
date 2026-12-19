<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderRefund;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithOrderTest;

class RefundReceiptTest extends TestCase
{
    use WithAuthentication, WithOrderTest;

    public function test_refund_receipt_with_products_can_be_printed(): void
    {
        $this->attemptAuthenticate();

        $this->attemptRefundOrder(
            productQuantity: 2,
            refundQuantity: 1,
            paymentStatus: Order::PAYMENT_PARTIALLY_REFUNDED,
            message: 'The order wasn\'t marked as partially refunded after a refund.'
        );

        $refund = OrderRefund::whereHas( 'refunded_products' )->latest( 'id' )->firstOrFail();

        $this->get( '/dashboard/orders/refund-receipt/' . $refund->id )
            ->assertOk()
            ->assertSee( $refund->refunded_products->first()->orderProduct->name );
    }
}
