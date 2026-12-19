<?php

namespace Tests\Feature;

use App\Models\ProductAdjustment;
use App\Models\ProductAdjustmentItem;
use App\Models\ProductHistory;
use App\Models\ProductUnitQuantity;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithStockFixtures;

class StockAdjustmentSafetyTest extends TestCase
{
    use WithAuthentication, WithStockFixtures;

    public function test_failing_adjustment_batch_changes_nothing(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        $records = ProductAdjustment::count();

        // Each line passes the pre-check alone, the second one fails when applied.
        $response = $this->json( 'POST', 'api/products/adjustments', [
            'products' => [
                $this->adjustmentLine( $stock, 'removed', 8 ),
                $this->adjustmentLine( $stock, 'removed', 8 ),
            ],
        ] );

        $this->assertNotSame( 200, $response->status() );
        $this->assertSame( 10.0, $this->stockOf( $stock ) );
        $this->assertSame( $records, ProductAdjustment::count() );
    }

    public function test_failing_draft_execution_changes_nothing(): void
    {
        $this->attemptAuthenticate();

        $first = $this->stockedUnitQuantity( 5 );
        $second = $this->stockedUnitQuantity( 5, skip: 1 );

        $draft = $this->json( 'POST', 'api/products/adjustments/draft', [
            'products' => [
                $this->adjustmentLine( $first, 'added', 10 ),
                $this->adjustmentLine( $second, 'removed', 100 ),
            ],
        ] )->assertOk()->json( 'data.adjustment' );

        $response = $this->json( 'GET', 'api/products/adjustments/' . $draft[ 'id' ] . '/execute' );

        $this->assertNotSame( 200, $response->status() );
        $this->assertSame( 5.0, $this->stockOf( $first ) );
        $this->assertSame( 5.0, $this->stockOf( $second ) );
        $this->assertSame( ProductAdjustment::STATUS_DRAFT, ProductAdjustment::find( $draft[ 'id' ] )->status );
    }

    public function test_setting_the_current_stock_is_accepted(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 7 );

        $this->json( 'POST', 'api/products/adjustments', [
            'products' => [ $this->adjustmentLine( $stock, 'set', 7 ) ],
        ] )->assertOk();

        $this->assertSame( 7.0, $this->stockOf( $stock ) );

        $history = ProductHistory::where( 'product_id', $stock->product_id )->latest( 'id' )->first();
        $this->assertSame( 0.0, (float) $history->quantity );
        $this->assertSame( 0.0, (float) $history->total_price );
    }

    public function test_invalid_quantities_and_costs_are_refused(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        $negativeCost = $this->adjustmentLine( $stock, 'added', 1 );
        $negativeCost[ 'adjust_unit' ][ 'sale_price' ] = -1;

        $lines = [
            'zero' => $this->adjustmentLine( $stock, 'added', 0 ),
            'negative set' => $this->adjustmentLine( $stock, 'set', -1 ),
            'negative removal' => $this->adjustmentLine( $stock, 'removed', -5 ),
            'text' => $this->adjustmentLine( $stock, 'added', 'abc' ),
            'negative cost' => $negativeCost,
        ];

        foreach ( $lines as $label => $line ) {
            foreach ( [ 'api/products/adjustments', 'api/products/adjustments/draft' ] as $route ) {
                $drafts = ProductAdjustment::count();

                $response = $this->json( 'POST', $route, [ 'products' => [ $line ] ] );

                $this->assertSame( 403, $response->status(), $label . ' on ' . $route );
                $this->assertSame( 10.0, $this->stockOf( $stock ), $label );
                $this->assertSame( $drafts, ProductAdjustment::count(), $label );
            }
        }

        $this->json( 'POST', 'api/products/adjustments', [
            'products' => [ $this->adjustmentLine( $stock, 'set', 0 ) ],
        ] )->assertOk();
        $this->assertSame( 0.0, $this->stockOf( $stock ) );
    }

    public function test_refused_draft_update_keeps_the_previous_lines(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        $draft = $this->json( 'POST', 'api/products/adjustments/draft', [
            'products' => [ $this->adjustmentLine( $stock, 'added', 3 ) ],
        ] )->assertOk()->json( 'data.adjustment' );

        $this->json( 'PUT', 'api/products/adjustments/' . $draft[ 'id' ], [
            'products' => [ $this->adjustmentLine( $stock, 'added', -3 ) ],
        ] )->assertStatus( 403 );

        $items = ProductAdjustment::find( $draft[ 'id' ] )->items;
        $this->assertCount( 1, $items );
        $this->assertSame( 3.0, (float) $items->first()->quantity );
    }

    public function test_draft_saved_earlier_with_a_negative_quantity_is_not_applied(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 2 );
        $draft = $this->json( 'POST', 'api/products/adjustments/draft', [
            'products' => [ $this->adjustmentLine( $stock, 'removed', 1 ) ],
        ] )->assertOk()->json( 'data.adjustment' );

        ProductAdjustmentItem::where( 'adjustment_id', $draft[ 'id' ] )->update( [ 'quantity' => -5 ] );

        $this->json( 'GET', 'api/products/adjustments/' . $draft[ 'id' ] . '/execute' )->assertStatus( 403 );
        $this->assertSame( 2.0, $this->stockOf( $stock ) );
    }

    public function test_unit_of_another_group_is_refused(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        [ $foreignUnit ] = $this->unitsGroupedWithValues( [ 1 ] );
        $line = $this->adjustmentLine( $stock, 'added', 4 );
        $line[ 'adjust_unit' ][ 'unit_id' ] = $foreignUnit->id;

        $this->json( 'POST', 'api/products/adjustments', [ 'products' => [ $line ] ] )->assertStatus( 403 );

        $this->assertNull( ProductUnitQuantity::where( 'product_id', $stock->product_id )->where( 'unit_id', $foreignUnit->id )->first() );
    }
}
