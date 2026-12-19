<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderRefund;
use App\Models\Procurement;
use App\Models\Product;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;

/**
 * The dashboard content is compiled by Vue: any text rendered by the server
 * inside of it must be excluded from the compilation, otherwise the data
 * typed by the users is executed as a template expression.
 */
class DashboardViewsInterpolationTest extends TestCase
{
    use DatabaseTransactions, WithAuthentication;

    private const PAYLOAD = '{{ 7*7 }}';

    private function poisonOrder( Order $order ): void
    {
        DB::table( 'nexopos_users' )->where( 'id', $order->customer_id )->update( [ 'first_name' => 'Ana ' . self::PAYLOAD ] );
        DB::table( 'nexopos_orders' )->where( 'id', $order->id )->update( [ 'note' => 'Note ' . self::PAYLOAD, 'note_visibility' => 'visible' ] );
        DB::table( 'nexopos_orders_products' )->where( 'order_id', $order->id )->update( [ 'name' => 'Item ' . self::PAYLOAD ] );
        DB::table( 'nexopos_products' )
            ->whereIn( 'id', DB::table( 'nexopos_orders_products' )->where( 'order_id', $order->id )->pluck( 'product_id' ) )
            ->update( [ 'name' => 'Item ' . self::PAYLOAD ] );
    }

    private function createRefund(): OrderRefund
    {
        return OrderRefund::withoutEvents( function () {
            $refund = new OrderRefund;
            $refund->order_id = OrderPayment::firstOrFail()->order_id;
            $refund->author_id = $this->attemptGetAnyUserFromRole( 'admin' )->id;
            $refund->total = 1;
            $refund->tax_value = 0;
            $refund->shipping = 0;
            $refund->payment_method = 'cash-payment';
            $refund->save();

            return $refund;
        } );
    }

    private function query( string $html, string $query ): \DOMNodeList
    {
        libxml_use_internal_errors( true );
        $document = new DOMDocument;
        $document->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
        libxml_clear_errors();

        return ( new DOMXPath( $document ) )->query( $query );
    }

    private function assertNotCompiled( string $url, ?string $template = null ): void
    {
        $response = $this->get( $url );
        $response->assertOk();

        $html = $response->getContent();
        $root = '//*[@id="dashboard-content"]';

        if ( $template !== null ) {
            // libxml doesn't keep the markup of a script tag, hence the expression.
            preg_match( '#<script type="text/x-template" id="' . $template . '">(.*?)</script>#s', $html, $matches );
            $html = $matches[1];
            $root = '//body';
        }

        $nodes = $this->query( $html, $root . '//text()[contains(., "7*7")]' );
        $this->assertGreaterThan( 0, $nodes->length, 'The payload is not displayed on ' . $url );

        $exposed = $this->query( $html, $root . '//text()[contains(., "7*7")][not(ancestor::*[@v-pre])]' );
        $this->assertSame( 0, $exposed->length, $exposed->item( 0 )?->textContent . ' is compiled on ' . $url );
    }

    private function actingAsAdministrator(): void
    {
        $this->actingAs( $this->attemptGetAnyUserFromRole( 'admin' ), 'web' );
    }

    public function test_order_documents_are_not_compiled(): void
    {
        $this->actingAsAdministrator();

        $refund = OrderRefund::first() ?? $this->createRefund();
        $order = $refund->order;
        $payment = OrderPayment::where( 'order_id', $order->id )->firstOrFail();

        $this->poisonOrder( $order );

        $this->assertNotCompiled( 'dashboard/orders/invoice/' . $order->id );
        $this->assertNotCompiled( 'dashboard/orders/receipt/' . $order->id );
        $this->assertNotCompiled( 'dashboard/orders/payment-receipt/' . $payment->id );

        /**
         * The refund receipt currently fails to render refunded products (it
         * calls a class that doesn't exist), so only its header is checked.
         */
        DB::table( 'nexopos_orders_products_refunds' )->where( 'order_refund_id', $refund->id )->delete();
        ns()->option->set( 'ns_invoice_receipt_column_a', 'Column ' . self::PAYLOAD );
        $this->assertNotCompiled( 'dashboard/orders/refund-receipt/' . $refund->id );
    }

    public function test_page_titles_are_not_compiled(): void
    {
        $this->actingAsAdministrator();

        $customer = Customer::firstOrFail();
        DB::table( 'nexopos_users' )->where( 'id', $customer->id )->update( [ 'first_name' => 'Ana ' . self::PAYLOAD ] );
        $product = Product::firstOrFail();
        DB::table( 'nexopos_products' )->where( 'id', $product->id )->update( [ 'name' => 'Item ' . self::PAYLOAD ] );

        $this->assertNotCompiled( 'dashboard/customers/' . $customer->id . '/account-history' );
        $this->assertNotCompiled( 'dashboard/products/' . $product->id . '/history' );
    }

    public function test_a_page_title_is_not_rendered_as_html(): void
    {
        $this->actingAsAdministrator();

        $customer = Customer::firstOrFail();
        DB::table( 'nexopos_users' )->where( 'id', $customer->id )->update( [ 'first_name' => '<img src=x onerror=alert(1)>' ] );

        $this->get( 'dashboard/customers/' . $customer->id . '/account-history' )
            ->assertOk()
            ->assertDontSee( '<img src=x onerror=alert(1)>', false );
    }

    public function test_the_procurement_invoice_is_not_compiled(): void
    {
        $this->actingAsAdministrator();

        $procurement = Procurement::firstOrFail();
        DB::table( 'nexopos_providers' )->update( [ 'first_name' => 'Acme ' . self::PAYLOAD ] );
        DB::table( 'nexopos_procurements' )->update( [ 'name' => 'Purchase ' . self::PAYLOAD ] );
        DB::table( 'nexopos_procurements_products' )->update( [ 'name' => 'Item ' . self::PAYLOAD ] );

        $url = 'dashboard/procurements/edit/' . $procurement->id . '/invoice';

        $this->assertNotCompiled( $url );
        $this->assertNotCompiled( $url, template: 'ns-procurement-invoice' );
    }
}
