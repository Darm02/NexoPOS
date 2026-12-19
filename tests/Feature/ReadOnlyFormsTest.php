<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Services\Options;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class ReadOnlyFormsTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    public function test_read_only_forms_do_not_write_options(): void
    {
        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.administrator' ), ['*'] );

        $adminRole = Role::namespace( Role::ADMIN );

        foreach ( [ 'ns.pos-addresses', 'ns.procurement' ] as $form ) {
            $response = $this->withSession( [] )->json( 'POST', 'api/forms/' . $form, [
                'general' => [
                    'delivery_status' => 'pending',
                    'payment_status' => 'unpaid',
                    'provider_id' => 1,
                ],
                'ns_registration_enabled_probe' => 'yes',
                'ns_registration_role' => $adminRole->id,
            ] );

            $response->assertStatus( 403 );

            $options = new Options;
            $this->assertNull( $options->get( 'ns_registration_enabled_probe' ), $form );
            $this->assertNotEquals( $adminRole->id, $options->get( 'ns_registration_role' ), $form );
        }
    }

    public function test_read_only_forms_can_still_be_loaded(): void
    {
        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.administrator' ), ['*'] );

        foreach ( [ 'ns.pos-addresses', 'ns.procurement' ] as $form ) {
            $this->json( 'GET', 'api/forms/' . $form )->assertOk();
        }
    }
}
