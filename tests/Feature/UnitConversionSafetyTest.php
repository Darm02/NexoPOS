<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductHistory;
use App\Models\ProductUnitQuantity;
use App\Services\ProductService;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithStockFixtures;

class UnitConversionSafetyTest extends TestCase
{
    use WithAuthentication, WithStockFixtures;

    /**
     * Gives a product a new unit group, stocking the source unit only.
     *
     * @return array{0: Product, 1: ProductUnitQuantity, 2: \App\Models\Unit}
     */
    private function productWithUnits( array $values, int $fromIndex, int $toIndex, float $stock ): array
    {
        $product = $this->stockedUnitQuantity( 10 )->product;
        $units = $this->unitsGroupedWithValues( $values );
        $product->unit_group = $units[0]->group_id;
        $product->save();

        app()->make( ProductService::class )->setQuantity( $product->id, $units[ $fromIndex ]->id, $stock );
        $from = ProductUnitQuantity::where( 'product_id', $product->id )->where( 'unit_id', $units[ $fromIndex ]->id )->firstOrFail();

        return [ $product, $from, $units[ $toIndex ] ];
    }

    private function convert( Product $product, int $from, int $to, mixed $quantity ): TestResponse
    {
        return $this->json( 'POST', 'api/products/' . $product->id . '/units/conversion', compact( 'from', 'to', 'quantity' ) );
    }

    private function quantityOfUnit( Product $product, int $unitId ): float
    {
        return (float) ProductUnitQuantity::where( 'product_id', $product->id )->where( 'unit_id', $unitId )->value( 'quantity' );
    }

    public function test_conversion_between_two_packs_moves_the_requested_quantity(): void
    {
        $this->attemptAuthenticate();

        // Packs of 6 into boxes of 24, with more packs in stock than requested.
        [ $product, $packs, $box ] = $this->productWithUnits( [ 1, 6, 24 ], 1, 2, 30 );

        $this->convert( $product, $packs->unit_id, $box->id, 4 )->assertOk();

        $this->assertSame( 26.0, $this->stockOf( $packs ) );
        $this->assertSame( 1.0, $this->quantityOfUnit( $product, $box->id ) );
    }

    public function test_conversion_keeps_what_does_not_fill_a_destination_unit(): void
    {
        $this->attemptAuthenticate();

        [ $product, $pieces, $box ] = $this->productWithUnits( [ 1, 12 ], 0, 1, 30 );

        $this->convert( $product, $pieces->unit_id, $box->id, 30 )->assertOk();

        $this->assertSame( 6.0, $this->stockOf( $pieces ) );
        $this->assertSame( 2.0, $this->quantityOfUnit( $product, $box->id ) );
    }
}
