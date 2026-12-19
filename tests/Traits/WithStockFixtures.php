<?php

namespace Tests\Traits;

use App\Models\Product;
use App\Models\ProductUnitQuantity;

trait WithStockFixtures
{
    /**
     * Returns a unit quantity of a stock managed product, set to a known stock.
     */
    protected function stockedUnitQuantity( float $quantity, int $skip = 0 ): ProductUnitQuantity
    {
        $product = Product::withStockEnabled()
            ->notGrouped()
            ->has( 'unit_quantities' )
            ->orderBy( 'id' )
            ->skip( $skip )
            ->firstOrFail();

        $unitQuantity = ProductUnitQuantity::where( 'product_id', $product->id )->orderBy( 'id' )->firstOrFail();
        $unitQuantity->quantity = $quantity;
        $unitQuantity->save();

        return $unitQuantity;
    }

    protected function stockOf( ProductUnitQuantity $unitQuantity ): float
    {
        return (float) $unitQuantity->fresh()->quantity;
    }

    protected function adjustmentLine( ProductUnitQuantity $unitQuantity, string $action, mixed $quantity ): array
    {
        return [
            'id' => $unitQuantity->product_id,
            'name' => $unitQuantity->product->name,
            'adjust_action' => $action,
            'adjust_quantity' => $quantity,
            'adjust_reason' => 'test',
            'adjust_unit' => [
                'unit_id' => $unitQuantity->unit_id,
                'sale_price' => 10,
                'unit' => [ 'name' => $unitQuantity->unit->name ],
            ],
        ];
    }
}
