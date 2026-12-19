<?php

namespace Tests\Feature;

use App\Services\TaxService;
use Tests\TestCase;

class ZeroRateTaxTest extends TestCase
{
    public function test_a_tax_group_totalling_zero_percent_can_be_computed(): void
    {
        foreach ( [ 'inclusive', 'exclusive' ] as $type ) {
            $result = app( TaxService::class )->getTaxesComputed( $type, [ 0, 0 ], 10 );

            $this->assertSame( 0.0, (float) $result[ 'tax' ] );
            $this->assertSame( 10.0, (float) $result[ 'with-tax' ] );
            $this->assertSame( 10.0, (float) $result[ 'without-tax' ] );
            $this->assertSame( [ 0.0, 0.0 ], array_map( 'floatval', array_column( $result[ 'percentages' ], 'tax' ) ) );
        }
    }
}
