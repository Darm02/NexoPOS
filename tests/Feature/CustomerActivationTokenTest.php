<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class CustomerActivationTokenTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    private function createPendingCustomer(): User
    {
        $customer = $this->createUserWithRole( 'nexopos.store.customer' );

        User::where( 'id', $customer->id )->update( [
            'first_name' => 'Pending' . Str::random( 8 ),
            'activation_token' => 'tok' . Str::random( 17 ),
            'activation_expiration' => now()->addDay(),
            // the customer list only shows customers having an author
            'author_id' => $customer->id,
        ] );

        return $customer->fresh();
    }

    private function searchList( string $search )
    {
        return $this->getJson( 'api/crud/ns.customers?search=' . urlencode( $search ) );
    }

    public function test_the_activation_token_is_not_returned_to_the_cashier(): void
    {
        $customer = $this->createPendingCustomer();

        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.cashier' ), ['*'] );

        $search = $this->json( 'POST', 'api/customers/search', [ 'search' => $customer->first_name ] );
        $search->assertOk();
        $search->assertSee( $customer->first_name );
        $search->assertDontSee( $customer->activation_token );
        $search->assertDontSee( 'activation_token' );

        $list = $this->searchList( $customer->first_name );
        $list->assertOk();
        $this->assertCount( 1, $list->json( 'data' ) );
        $list->assertDontSee( $customer->activation_token );
    }

    public function test_hidden_columns_can_not_be_searched(): void
    {
        $customer = $this->createPendingCustomer();

        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.cashier' ), ['*'] );

        $response = $this->searchList( $customer->activation_token );

        $response->assertOk();
        $this->assertCount( 0, $response->json( 'data' ) );
    }
}
