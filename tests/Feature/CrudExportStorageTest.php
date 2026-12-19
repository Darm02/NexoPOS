<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;

class CrudExportStorageTest extends TestCase
{
    use WithAuthentication;

    private function publicExports(): array
    {
        return File::glob( storage_path( 'app/public/exports/*.csv' ) );
    }

    public function test_exports_are_not_written_into_the_public_folder(): void
    {
        $admin = $this->attemptGetAnyUserFromRole( 'admin' );
        $this->attemptAuthenticate( $admin );

        $before = $this->publicExports();

        $response = $this->json( 'POST', 'api/crud/ns.users/export' );
        $response->assertOk();

        $created = array_diff( $this->publicExports(), $before );
        File::delete( $created );

        $this->assertSame( [], array_values( $created ) );

        $download = $this->actingAs( $admin, 'web' )->get( $response->json( 'url' ) );
        $download->assertOk();
        $download->assertDownload();

        $relativePath = 'exports/' . $this->fileName( $download->headers->get( 'content-disposition' ) );

        /**
         * The name must not be something that can be guessed from
         * the resource name and the current time.
         */
        $this->assertMatchesRegularExpression( '/-[A-Za-z0-9]{40}\.csv$/', $relativePath );

        Storage::disk( 'local' )->delete( $relativePath );
    }

    private function fileName( string $disposition ): string
    {
        preg_match( '/filename="?([^";]+)/', $disposition, $matches );

        return $matches[1] ?? '';
    }
}
