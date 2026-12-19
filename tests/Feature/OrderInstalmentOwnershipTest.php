<?php

namespace Tests\Feature;

use App\Models\OrderInstalment;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderInstalmentOwnershipTest extends TestCase
{
    use WithOrderGuardFixtures;

    public function test_an_instalment_can_only_be_updated_through_its_order(): void
    {
        $this->bootOrderFixtures();

        $unit = $this->stockedUnit();
        $order = $this->createOrder( $this->orderPayload( [ $this->line( $unit ) ], [] ) );
        $other = $this->createOrder( $this->orderPayload( [ $this->line( $unit ) ], [] ) );

        $instalment = new OrderInstalment;
        $instalment->order_id = $other->id;
        $instalment->amount = 10;
        $instalment->date = ns()->date->toDateTimeString();
        $instalment->paid = false;
        $instalment->save();

        $payload = [ 'instalment' => [ 'amount' => 1 ] ];

        $this->putJson( 'api/orders/' . $order->id . '/instalments/' . $instalment->id, $payload )->assertStatus( 403 );
        $this->assertSame( 10.0, (float) $instalment->fresh()->amount );

        $this->putJson( 'api/orders/' . $other->id . '/instalments/' . $instalment->id, $payload )->assertOk();
        $this->assertSame( 1.0, (float) $instalment->fresh()->amount );
    }
}
