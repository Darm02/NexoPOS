<?php

namespace Tests\Feature;

use App\Models\Unit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;

class CrudExportFormulaTest extends TestCase
{
    use DatabaseTransactions, WithAuthentication;

    /**
     * Exports the units and returns the value of the name column
     * for the unit that has the provided name.
     */
    private function exportedCells( string $name ): array
    {
        $unit = Unit::firstOrFail();
        $unit->name = $name;
        $unit->saveQuietly();

        $url = $this->json( 'POST', 'api/crud/ns.units/export', [ 'entries' => [ $unit->id ] ] )
            ->assertOk()
            ->json( 'url' );

        $path = Cache::get( basename( $url ) );
        $lines = preg_split( '/\R/', trim( Storage::disk( 'local' )->get( $path ) ) );

        Storage::disk( 'local' )->delete( $path );

        return str_getcsv( $lines[1], escape: '' );
    }

    public function test_formulas_are_exported_as_text(): void
    {
        $this->attemptAuthenticate();

        foreach ( [ '=1+1', '+1+1', '-1+1', '@SUM(1+1)', '=HYPERLINK("http://example.com","x")' ] as $payload ) {
            $this->assertContains( "'" . $payload, $this->exportedCells( $payload ), $payload );
        }
    }

    public function test_negative_amounts_are_not_altered(): void
    {
        $this->attemptAuthenticate();

        foreach ( [ '-5', '-$1,250.50', 'Regular unit' ] as $value ) {
            $this->assertContains( $value, $this->exportedCells( $value ), $value );
        }
    }
}
