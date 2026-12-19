<?php

namespace Tests\Feature;

use App\Models\Procurement;
use App\Models\ProcurementProduct;
use App\Models\ProductUnitQuantity;
use App\Models\Provider;
use App\Services\ProductService;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithStockFixtures;

class ProcurementSafetyTest extends TestCase
{
    use WithAuthentication, WithStockFixtures;

    private function line( ProductUnitQuantity $unitQuantity, mixed $quantity, array $override = [] ): array
    {
        return array_merge( [
            'product_id' => $unitQuantity->product_id,
            'unit_id' => $unitQuantity->unit_id,
            'quantity' => $quantity,
            'purchase_price' => 5,
            'gross_purchase_price' => 5,
            'net_purchase_price' => 5,
            'total_purchase_price' => 5 * (float) $quantity,
            'tax_group_id' => 0,
            'tax_type' => 'inclusive',
            'tax_value' => 0,
        ], $override );
    }

    private function payload( array $lines, string $status = Procurement::DELIVERED ): array
    {
        return [
            'name' => 'Safety test',
            'general' => [
                'provider_id' => Provider::firstOrFail()->id,
                'payment_status' => Procurement::PAYMENT_UNPAID,
                'delivery_status' => $status,
                'automatic_approval' => 0,
            ],
            'products' => $lines,
        ];
    }

    private function createProcurement( array $lines, string $status = Procurement::DELIVERED ): TestResponse
    {
        return $this->json( 'POST', 'api/procurements', $this->payload( $lines, $status ) );
    }

    public function test_invalid_lines_are_refused(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        [ $foreignUnit ] = $this->unitsGroupedWithValues( [ 1 ] );

        $lines = [
            // A zero total gets past the accounting check, which only looks at amounts.
            'negative quantity' => $this->line( $stock, -50, [ 'total_purchase_price' => 0 ] ),
            'zero quantity' => $this->line( $stock, 0 ),
            'text quantity' => $this->line( $stock, 'abc' ),
            'negative price' => $this->line( $stock, 1, [ 'purchase_price' => -5 ] ),
            'negative total' => $this->line( $stock, 1, [ 'total_purchase_price' => -5 ] ),
            'unit of another group' => $this->line( $stock, 1, [ 'unit_id' => $foreignUnit->id ] ),
        ];

        foreach ( $lines as $label => $line ) {
            $procurements = Procurement::count();

            $this->assertSame( 403, $this->createProcurement( [ $line ] )->status(), $label );
            $this->assertSame( 10.0, $this->stockOf( $stock ), $label );
            $this->assertSame( $procurements, Procurement::count(), $label );
        }
    }

    public function test_adding_lines_saves_none_when_one_is_invalid(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        $id = $this->createProcurement( [ $this->line( $stock, 2 ) ], Procurement::PENDING )->assertOk()->json( 'data.procurement.id' );

        $this->json( 'POST', 'api/procurements/' . $id . '/products', [
            'items' => [ $this->line( $stock, 1 ), $this->line( $stock, -1 ) ],
        ] )->assertStatus( 403 );

        $this->assertSame( 1, ProcurementProduct::where( 'procurement_id', $id )->count() );
    }

    public function test_receiving_a_new_unit_of_the_product_group_is_allowed(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 10 );
        $unit = $this->unitsGroupedWithValues( [ 1, 6 ] )[1];
        $stock->product->unit_group = $unit->group_id;
        $stock->product->save();

        $this->createProcurement( [ $this->line( $stock, 3, [ 'unit_id' => $unit->id ] ) ] )->assertOk();

        $this->assertSame( 3.0, (float) ProductUnitQuantity::where( 'product_id', $stock->product_id )->where( 'unit_id', $unit->id )->value( 'quantity' ) );
    }

    public function test_refused_deletion_leaves_the_procurement_whole(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 0 );
        $id = $this->createProcurement( [ $this->line( $stock, 10 ), $this->line( $stock, 10 ) ] )->assertOk()->json( 'data.procurement.id' );

        // Each line alone can be removed, both together can't.
        $stock->quantity = 15;
        $stock->save();

        $this->json( 'DELETE', 'api/procurements/' . $id )->assertStatus( 403 );

        $this->assertNotNull( Procurement::find( $id ) );
        $this->assertSame( 2, ProcurementProduct::where( 'procurement_id', $id )->count() );
        $this->assertSame( 15.0, $this->stockOf( $stock ) );
    }

    public function test_lines_cannot_be_added_to_a_stocked_procurement(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 0 );
        $id = $this->createProcurement( [ $this->line( $stock, 4 ) ] )->assertOk()->json( 'data.procurement.id' );

        $this->json( 'POST', 'api/procurements/' . $id . '/products', [
            'items' => [ $this->line( $stock, 100 ) ],
        ] )->assertStatus( 403 );

        $this->assertSame( 1, ProcurementProduct::where( 'procurement_id', $id )->count() );
    }

    public function test_line_of_another_procurement_is_refused(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 0 );
        $first = $this->createProcurement( [ $this->line( $stock, 4 ) ] )->assertOk()->json( 'data.procurement.id' );
        $foreign = ProcurementProduct::where( 'procurement_id', $first )->firstOrFail();

        $this->createProcurement( [ $this->line( $stock, 4, [ 'id' => $foreign->id ] ) ] )->assertStatus( 403 );

        $this->assertSame( $first, $foreign->fresh()->procurement_id );
        $this->assertSame( 4.0, $this->stockOf( $stock ) );
    }

    public function test_pending_procurement_keeps_its_lines_when_edited(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 0 );
        $id = $this->createProcurement( [ $this->line( $stock, 4 ) ], Procurement::PENDING )->assertOk()->json( 'data.procurement.id' );
        $line = ProcurementProduct::where( 'procurement_id', $id )->firstOrFail();

        $this->json( 'PUT', 'api/procurements/' . $id, $this->payload( [ $this->line( $stock, 6, [ 'id' => $line->id ] ) ] ) )->assertOk();

        $this->assertSame( 1, ProcurementProduct::where( 'procurement_id', $id )->count() );
        $this->assertSame( 6.0, $this->stockOf( $stock ) );
    }

    /**
     * Receives 30 pieces converted to boxes of 12: 2 boxes, and 6 pieces stay loose.
     *
     * @return array{0: int, 1: ProductUnitQuantity, 2: ProductUnitQuantity}
     */
    private function receiveConvertedProcurement( float $boxesInStock ): array
    {
        $product = $this->stockedUnitQuantity( 10 )->product;
        [ $piece, $box ] = $this->unitsGroupedWithValues( [ 1, 12 ] );
        $product->unit_group = $piece->group_id;
        $product->save();

        app()->make( ProductService::class )->setQuantity( $product->id, $piece->id, 0 );
        app()->make( ProductService::class )->setQuantity( $product->id, $box->id, $boxesInStock );

        $pieces = ProductUnitQuantity::where( 'product_id', $product->id )->where( 'unit_id', $piece->id )->firstOrFail();
        $boxes = ProductUnitQuantity::where( 'product_id', $product->id )->where( 'unit_id', $box->id )->firstOrFail();

        $id = $this->createProcurement( [ $this->line( $pieces, 30, [ 'convert_unit_id' => $box->id ] ) ] )
            ->assertOk()
            ->json( 'data.procurement.id' );

        $this->assertSame( 6.0, $this->stockOf( $pieces ) );
        $this->assertSame( $boxesInStock + 2, $this->stockOf( $boxes ) );

        return [ $id, $pieces, $boxes ];
    }

    public function test_deleting_a_converted_procurement_removes_what_was_received(): void
    {
        $this->attemptAuthenticate();

        [ $id, $pieces, $boxes ] = $this->receiveConvertedProcurement( 5 );

        $this->json( 'DELETE', 'api/procurements/' . $id )->assertOk();

        $this->assertSame( 0.0, $this->stockOf( $pieces ) );
        $this->assertSame( 5.0, $this->stockOf( $boxes ) );
    }

    public function test_converted_procurement_can_be_deleted_without_other_boxes(): void
    {
        $this->attemptAuthenticate();

        [ $id, $pieces, $boxes ] = $this->receiveConvertedProcurement( 0 );

        $this->json( 'DELETE', 'api/procurements/' . $id )->assertOk();

        $this->assertSame( 0.0, $this->stockOf( $pieces ) );
        $this->assertSame( 0.0, $this->stockOf( $boxes ) );
    }

    public function test_converted_procurement_is_kept_when_loose_pieces_are_gone(): void
    {
        $this->attemptAuthenticate();

        [ $id, $pieces, $boxes ] = $this->receiveConvertedProcurement( 5 );
        $pieces->quantity = 1;
        $pieces->save();

        $this->json( 'DELETE', 'api/procurements/' . $id )->assertStatus( 403 );

        $this->assertNotNull( Procurement::find( $id ) );
        $this->assertSame( 1.0, $this->stockOf( $pieces ) );
        $this->assertSame( 7.0, $this->stockOf( $boxes ) );
    }

    public function test_deleting_a_line_removes_the_requested_one(): void
    {
        $this->attemptAuthenticate();

        $stock = $this->stockedUnitQuantity( 0 );
        // Several lines, so line ids and procurement ids can't match by chance.
        $first = $this->createProcurement( [ $this->line( $stock, 1 ), $this->line( $stock, 2 ), $this->line( $stock, 4 ) ] )->assertOk()->json( 'data.procurement.id' );
        $second = $this->createProcurement( [ $this->line( $stock, 8 ) ] )->assertOk()->json( 'data.procurement.id' );
        $line = ProcurementProduct::where( 'procurement_id', $first )->latest( 'id' )->firstOrFail();
        $this->assertNotSame( (int) $first, (int) $line->id );

        $this->json( 'DELETE', 'api/procurements/' . $first . '/products/' . $line->id )->assertOk();

        $this->assertNull( ProcurementProduct::find( $line->id ) );
        $this->assertSame( 11.0, $this->stockOf( $stock ) );

        $other = ProcurementProduct::where( 'procurement_id', $first )->firstOrFail();
        $this->json( 'DELETE', 'api/procurements/' . $second . '/products/' . $other->id )->assertStatus( 404 );
        $this->json( 'DELETE', 'api/procurements/' . $second . '/products/999999' )->assertStatus( 404 );
        $this->assertSame( 11.0, $this->stockOf( $stock ) );
    }
}
