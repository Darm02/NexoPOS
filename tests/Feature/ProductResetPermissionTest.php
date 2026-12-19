<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnitQuantity;
use App\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithRoleUser;

class ProductResetPermissionTest extends TestCase
{
    use DatabaseTransactions, WithRoleUser;

    private function anyStockedProduct(): Product
    {
        return Product::whereHas( 'unit_quantities' )->where( 'product_type', '<>', 'variable' )->firstOrFail();
    }

    public function test_resetting_the_stock_needs_the_delete_products_permission(): void
    {
        $product = $this->anyStockedProduct();
        $count = ProductUnitQuantity::where( 'product_id', $product->id )->count();

        // a role that can only read the products
        $user = $this->createUserWithRole( 'user' );
        $role = Role::namespace( 'user' );
        $role->addPermissions( [ 'nexopos.read.products' ] );

        Sanctum::actingAs( $user, ['*'] );

        $this->getJson( 'api/products/' . $product->id . '/reset' )->assertStatus( 405 );
        $this->postJson( 'api/products/' . $product->id . '/reset' )->assertStatus( 403 );

        $this->assertEquals( $count, ProductUnitQuantity::where( 'product_id', $product->id )->count() );
    }

    public function test_a_store_administrator_can_reset_a_product(): void
    {
        $product = $this->anyStockedProduct();

        Sanctum::actingAs( $this->createUserWithRole( 'nexopos.store.administrator' ), ['*'] );

        $this->postJson( 'api/products/' . $product->id . '/reset' )->assertOk();
    }
}
