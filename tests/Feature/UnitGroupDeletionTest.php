<?php

namespace Tests\Feature;

use App\Models\UnitGroup;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithStockFixtures;

class UnitGroupDeletionTest extends TestCase
{
    use WithAuthentication, WithStockFixtures;

    public function test_deleting_a_unit_group(): void
    {
        $this->attemptAuthenticate();

        $empty = UnitGroup::create( [ 'name' => 'Empty group', 'author_id' => auth()->id() ] );
        [ $unit ] = $this->unitsGroupedWithValues( [ 1 ] );

        $this->json( 'DELETE', 'api/units-groups/' . $empty->id )->assertOk();
        $this->assertNull( UnitGroup::find( $empty->id ) );

        $this->json( 'DELETE', 'api/units-groups/' . $unit->group_id )->assertStatus( 403 );
        $this->assertNotNull( UnitGroup::find( $unit->group_id ) );

        $this->json( 'DELETE', 'api/units-groups/999999' )->assertStatus( 404 );
    }
}
