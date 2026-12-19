<?php

namespace Tests\Feature;

use App\Crud\UnitCrud;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;

class CrudSortingTest extends TestCase
{
    use WithAuthentication;

    public function test_unit_columns_are_keyed_by_their_identifier(): void
    {
        $columns = ( new UnitCrud )->getColumns();

        $this->assertSame( 'value', $columns['value']['identifier'] );
        $this->assertArrayHasKey( 'created_at', $columns );
    }

    public function test_crud_can_be_sorted_by_a_declared_column(): void
    {
        $this->attemptAuthenticate();

        $this->getJson( '/api/crud/ns.units?active=value&direction=asc' )->assertOk();
        $this->getJson( '/api/crud/ns.users?active=username&direction=desc' )->assertOk();
    }

    public function test_crud_refuses_to_sort_by_an_undeclared_column(): void
    {
        $this->attemptAuthenticate();

        $this->getJson( '/api/crud/ns.users?active=password&direction=asc' )->assertStatus( 403 );

        $this->getJson( '/api/crud/ns.procurements?active=missing&direction=asc' )->assertStatus( 403 );
    }
}
