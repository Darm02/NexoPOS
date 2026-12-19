<?php

namespace Tests\Traits;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\ProductUnitQuantity;
use Illuminate\Testing\TestResponse;

/**
 * Small, deterministic order payloads for the order integrity tests.
 */
trait WithOrderGuardFixtures
{
    use WithAuthentication, WithCustomerTest;

    protected Customer $customer;

    protected function bootOrderFixtures(): void
    {
        $this->attemptAuthenticate();

        ns()->option->set( 'ns_pos_registers_enabled', 'no' );

        $this->customer = $this->attemptCreateCustomer();
    }

    /**
     * Returns the unit quantity of a stock managed product, with a known stock.
     */
    protected function stockedUnit( int $index = 0, float $quantity = 100 ): ProductUnitQuantity
    {
        $product = Product::withStockEnabled()
            ->notGrouped()
            ->notInGroup()
            ->whereHas( 'unit_quantities' )
            ->orderBy( 'id' )
            ->skip( $index )
            ->firstOrFail();

        $unitQuantity = $product->unit_quantities()->orderBy( 'id' )->firstOrFail();
        $unitQuantity->quantity = $quantity;
        $unitQuantity->save();

        return $unitQuantity;
    }

    protected function stock( ProductUnitQuantity $unitQuantity ): float
    {
        return (float) $unitQuantity->fresh()->quantity;
    }

    protected function line( ProductUnitQuantity $unitQuantity, float $quantity = 1, array $extra = [] ): array
    {
        return array_merge( [
            'product_id' => $unitQuantity->product_id,
            'unit_quantity_id' => $unitQuantity->id,
            'quantity' => $quantity,
            'unit_price' => 10,
        ], $extra );
    }

    protected function cash( float $value ): array
    {
        return [ 'identifier' => 'cash-payment', 'value' => $value ];
    }

    /**
     * By default the order is completely paid with cash. An empty
     * payments array will produce an unpaid order.
     */
    protected function orderPayload( array $lines, ?array $payments = null, array $extra = [] ): array
    {
        $subtotal = collect( $lines )->sum( fn( $line ) => $line[ 'unit_price' ] * $line[ 'quantity' ] );

        return array_merge( [
            'customer_id' => $this->customer->id,
            'type' => [ 'identifier' => 'takeaway' ],
            'subtotal' => $subtotal,
            'shipping' => 0,
            'products' => $lines,
            'payments' => $payments ?? [ $this->cash( $subtotal ) ],
        ], $extra );
    }

    protected function createOrder( array $payload ): Order
    {
        $response = $this->postJson( 'api/orders', $payload );
        $response->assertOk();

        return Order::findOrFail( $response->json( 'data.order.id' ) );
    }

    /**
     * The line as the POS would send it back while editing an order.
     */
    protected function existingLine( OrderProduct $orderProduct, array $extra = [] ): array
    {
        return array_merge( [
            'id' => $orderProduct->id,
            'product_id' => $orderProduct->product_id,
            'unit_quantity_id' => $orderProduct->unit_quantity_id,
            'unit_id' => $orderProduct->unit_id,
            'quantity' => $orderProduct->quantity,
            'unit_price' => $orderProduct->unit_price,
        ], $extra );
    }

    protected function existingPayments( Order $order ): array
    {
        return $order->payments()->get()->map( fn( $payment ) => [
            'id' => $payment->id,
            'identifier' => $payment->identifier,
            'value' => $payment->value,
        ] )->all();
    }

    protected function updateOrder( Order $order, array $payload ): TestResponse
    {
        return $this->putJson( 'api/orders/' . $order->id, $payload );
    }
}
