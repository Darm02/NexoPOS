<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnitQuantity;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderStockGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    /**
     * @return array{ProductUnitQuantity, ProductUnitQuantity} the grouped product unit and one of its stocked sub items
     */
    private function groupedUnit(): array
    {
        $product = Product::grouped()
            ->where( 'stock_management', Product::STOCK_MANAGEMENT_ENABLED )
            ->with( 'sub_items.unit_quantity', 'sub_items.product', 'unit_quantities' )
            ->firstOrFail();

        $product->sub_items->each( function ( $subItem ) {
            $subItem->unit_quantity->quantity = 1000;
            $subItem->unit_quantity->save();
        } );

        $subItem = $product->sub_items->first( fn( $subItem ) => $subItem->product->stock_management === Product::STOCK_MANAGEMENT_ENABLED );

        $this->assertNotNull( $subItem );

        return [ $product->unit_quantities->first(), $subItem->unit_quantity ];
    }

    public function test_a_grouped_product_is_deducted_only_once(): void
    {
        $this->bootOrderFixtures();

        [ $grouped, $subUnit ] = $this->groupedUnit();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $grouped ) ], [] ) );
        $afterSale = $this->stock( $subUnit );

        $this->assertLessThan( 1000, $afterSale );

        $this->postJson( 'api/orders/' . $order->id . '/payments', $this->cash( $order->total ) )->assertOk();

        $this->assertSame( Order::PAYMENT_PAID, $order->fresh()->payment_status );
        $this->assertSame( $afterSale, $this->stock( $subUnit ) );
    }

    private function holdOrder( array $lines ): Order
    {
        return $this->createOrder( $this->orderPayload( $lines, [], [ 'payment_status' => Order::PAYMENT_HOLD ] ) );
    }

    public function test_completing_a_held_order_deducts_the_final_quantities(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->holdOrder( [ $this->line( $first, 1 ) ] );

        $this->assertSame( 100.0, $this->stock( $first ) );

        $this->updateOrder( $order, $this->orderPayload( [
            $this->existingLine( $order->products()->first(), [ 'quantity' => 5 ] ),
            $this->line( $second, 2 ),
        ] ) )->assertOk();

        $this->assertSame( Order::PAYMENT_PAID, $order->fresh()->payment_status );
        $this->assertSame( 95.0, $this->stock( $first ) );
        $this->assertSame( 98.0, $this->stock( $second ) );
    }

    public function test_a_product_added_to_an_unpaid_order_is_deducted(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $first, 1 ) ], [] ) );

        $this->updateOrder( $order, $this->orderPayload( [
            $this->existingLine( $order->products()->first() ),
            $this->line( $second, 2 ),
        ], [] ) )->assertOk();

        $this->assertSame( Order::PAYMENT_UNPAID, $order->fresh()->payment_status );
        $this->assertSame( 99.0, $this->stock( $first ) );
        $this->assertSame( 98.0, $this->stock( $second ) );
    }

    public function test_a_product_added_to_a_partially_paid_order_is_deducted(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $first, 1 ) ], [ $this->cash( 5 ) ] ) );

        $this->updateOrder( $order, $this->orderPayload( [
            $this->existingLine( $order->products()->first() ),
            $this->line( $second, 2 ),
        ], $this->existingPayments( $order ) ) )->assertOk();

        $this->assertSame( Order::PAYMENT_PARTIALLY, $order->fresh()->payment_status );
        $this->assertSame( 99.0, $this->stock( $first ) );
        $this->assertSame( 98.0, $this->stock( $second ) );
    }

    public function test_removing_a_line_from_a_held_order_does_not_add_stock(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->holdOrder( [ $this->line( $first, 3 ), $this->line( $second, 2 ) ] );

        $this->updateOrder( $order, $this->orderPayload( [
            $this->existingLine( $order->products()->where( 'product_id', $first->product_id )->first() ),
        ] ) )->assertOk();

        $this->assertSame( 97.0, $this->stock( $first ) );
        $this->assertSame( 100.0, $this->stock( $second ) );
    }

    public function test_removing_a_line_from_an_unpaid_order_returns_the_stock(): void
    {
        $this->bootOrderFixtures();

        $first = $this->stockedUnit( 0 );
        $second = $this->stockedUnit( 1 );
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $first, 3 ), $this->line( $second, 2 ) ], [] ) );

        $this->updateOrder( $order, $this->orderPayload( [
            $this->existingLine( $order->products()->where( 'product_id', $first->product_id )->first() ),
        ], [] ) )->assertOk();

        $this->assertSame( 97.0, $this->stock( $first ) );
        $this->assertSame( 100.0, $this->stock( $second ) );
    }

    public function test_voiding_a_held_order_does_not_add_stock(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->holdOrder( [ $this->line( $unit, 3 ) ] );

        $this->postJson( 'api/orders/' . $order->id . '/void', [ 'reason' => 'mistake' ] )->assertOk();

        $this->assertSame( 100.0, $this->stock( $unit ) );
    }

    public function test_voiding_a_sale_returns_the_stock(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $unit, 3 ) ] ) );

        $this->postJson( 'api/orders/' . $order->id . '/void', [ 'reason' => 'mistake' ] )->assertOk();

        $this->assertSame( 100.0, $this->stock( $unit ) );
    }
}
