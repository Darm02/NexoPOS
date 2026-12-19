<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Register;
use App\Models\Role;
use App\Models\User;
use App\Services\CashRegistersService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CashRegisterZReportTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Role::namespace( 'admin' )->users->first();

        $this->actingAs( $this->admin );
    }

    public function test_report_renders_for_an_opened_register(): void
    {
        $register = $this->openRegister();

        $this->zReport( $register )->assertOk();
    }

    public function test_report_renders_with_a_quick_product(): void
    {
        $register = $this->openRegister();
        $this->sell( $register, [ [ 'product_id' => 0, 'name' => 'Quick service', 'quantity' => 2, 'total_price' => 30 ] ] );

        $this->zReport( $register )
            ->assertOk()
            ->assertSee( 'Quick service (2)' )
            ->assertSee( 'Uncategorized' );
    }

    public function test_report_renders_with_a_deleted_product(): void
    {
        $register = $this->openRegister();
        $this->sell( $register, [ [ 'product_id' => 999999, 'name' => 'Removed product', 'quantity' => 1, 'total_price' => 10 ] ] );

        $this->zReport( $register )
            ->assertOk()
            ->assertSee( 'Removed product (1)' );
    }

    public function test_report_of_a_never_opened_register_explains_why(): void
    {
        $register = $this->createRegister();

        $this->zReport( $register )
            ->assertSuccessful()
            ->assertSee( 'This register has never been opened' );
    }

    public function test_category_quantity_adds_every_line(): void
    {
        $register = $this->openRegister();
        $this->sell( $register, [
            [ 'product_id' => 0, 'name' => 'First service', 'quantity' => 3, 'total_price' => 30 ],
            [ 'product_id' => 0, 'name' => 'Second service', 'quantity' => 2, 'total_price' => 10 ],
        ] );

        $report = app( CashRegistersService::class )->getZReport( $register );

        $this->assertEquals( 5, collect( $report->categories )->sum( 'quantity' ) );
    }

    public function test_products_total_adds_the_products_sold(): void
    {
        $register = $this->openRegister();
        $this->sell( $register, [
            [ 'product_id' => 0, 'name' => 'First service', 'quantity' => 1, 'total_price' => 31 ],
            [ 'product_id' => 0, 'name' => 'Second service', 'quantity' => 1, 'total_price' => 12 ],
        ] );

        $this->zReport( $register )
            ->assertOk()
            ->assertSeeInOrder( [
                'Products total (before order discounts and shipping)',
                (string) ns()->currency->define( 43 ),
            ] );
    }

    public function test_report_requires_permission_to_read_registers(): void
    {
        $register = $this->openRegister();

        $this->actingAs( $this->createUser() );

        $this->zReport( $register )->assertForbidden();
    }

    public function test_cashiers_can_read_the_report(): void
    {
        $register = $this->openRegister();
        $cashier = $this->createUser();
        $cashier->assignRole( Role::STORECASHIER );

        $this->actingAs( $cashier );

        $this->zReport( $register )->assertOk();
    }

    private function createUser(): User
    {
        $user = User::factory()->make( [ 'username' => fake()->unique()->userName(), 'active' => true ] );
        unset( $user->email_verified_at );
        User::withoutEvents( fn () => $user->save() );

        return $user;
    }

    private function zReport( Register $register )
    {
        return $this->get( '/dashboard/cash-registers/z-report/' . $register->id );
    }

    private function createRegister(): Register
    {
        $register = new Register;
        $register->name = 'Z report test';
        $register->status = Register::STATUS_CLOSED;
        $register->author_id = $this->admin->id;
        $register->balance = 0;
        $register->save();

        return $register;
    }

    private function openRegister(): Register
    {
        $register = $this->createRegister();

        app( CashRegistersService::class )->openRegister( $register, 0, null );

        return $register->fresh();
    }

    private function sell( Register $register, array $lines ): Order
    {
        return Order::withoutEvents( function () use ( $register, $lines ) {
            $total = collect( $lines )->sum( 'total_price' );

            $order = new Order;
            $order->code = 'ZREPORT-' . uniqid();
            $order->type = 'takeaway';
            $order->payment_status = Order::PAYMENT_PAID;
            $order->customer_id = 0;
            $order->author_id = $this->admin->id;
            $order->register_id = $register->id;
            $order->subtotal = $total;
            $order->total = $total;
            $order->created_at = ns()->date->getNow()->toDateTimeString();
            $order->save();

            foreach ( $lines as $line ) {
                $product = new OrderProduct;
                $product->name = $line[ 'name' ];
                $product->product_id = $line[ 'product_id' ];
                $product->quantity = $line[ 'quantity' ];
                $product->total_price = $line[ 'total_price' ];
                $product->order_id = $order->id;
                $product->unit_id = 0;
                $product->unit_quantity_id = 0;
                $product->product_category_id = 0;
                $product->save();
            }

            return $order;
        } );
    }
}
