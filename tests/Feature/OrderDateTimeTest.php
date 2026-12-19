<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderDateTimeTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_submitted_afternoon_times_are_stored_as_sent(): void
    {
        $this->bootOrderFixtures();

        $order = $this->createOrder( $this->orderPayload( [ $this->line( $this->stockedUnit() ) ], [], [
            'final_payment_date' => '2026-05-03 17:45:12',
        ] ) );

        $this->assertSame( '2026-05-03 17:45:12', Carbon::parse( $order->final_payment_date )->format( 'Y-m-d H:i:s' ) );
    }
}
