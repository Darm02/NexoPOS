<?php

namespace Tests\Feature;

use App\Models\ProductAdjustment;
use App\Models\ProductHistory;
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
}
