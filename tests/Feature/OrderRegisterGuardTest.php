<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Register;
use App\Models\RegisterHistory;
use App\Services\CashRegistersService;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Tests\Traits\WithOrderGuardFixtures;

class OrderRegisterGuardTest extends TestCase
{
    use WithOrderGuardFixtures;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootOrderFixtures();

        ns()->option->set( 'ns_pos_registers_enabled', 'yes' );
    }

    protected function tearDown(): void
    {
        ns()->option->set( 'ns_pos_registers_enabled', 'no' );

        parent::tearDown();
    }

    private function register( string $status = Register::STATUS_OPENED ): Register
    {
        $register = new Register;
        $register->name = 'Guard ' . uniqid();
        $register->status = Register::STATUS_CLOSED;
        $register->author_id = Auth::id();
        $register->balance = 0;
        $register->save();

        if ( $status === Register::STATUS_OPENED ) {
            app( CashRegistersService::class )->openRegister( $register, 100, 'test' );
        }

        return $register->fresh();
    }

    private function unpaidOrder( Register $register ): Order
    {
        return $this->createOrder( $this->orderPayload(
            [ $this->line( $this->stockedUnit() ) ],
            [],
            [ 'register_id' => $register->id ]
        ) );
    }

    private function creditedRegister( Order $order ): int
    {
        return (int) RegisterHistory::where( 'order_id', $order->id )
            ->where( 'action', RegisterHistory::ACTION_ORDER_PAYMENT )
            ->firstOrFail()
            ->register_id;
    }

    public function test_a_later_payment_is_credited_to_the_register_receiving_it(): void
    {
        $first = $this->register();
        $second = $this->register();
        $order = $this->unpaidOrder( $first );

        $this->postJson( 'api/orders/' . $order->id . '/payments', $this->cash( 10 ) + [ 'register_id' => $second->id ] )->assertOk();

        $this->assertSame( $second->id, $this->creditedRegister( $order ) );
        $this->assertSame( $second->id, (int) $order->fresh()->register_id );
    }

    public function test_a_payment_without_register_keeps_the_order_register(): void
    {
        $register = $this->register();
        $order = $this->unpaidOrder( $register );

        $this->postJson( 'api/orders/' . $order->id . '/payments', $this->cash( 10 ) )->assertOk();

        $this->assertSame( $register->id, $this->creditedRegister( $order ) );
        $this->assertSame( $register->id, (int) $order->fresh()->register_id );
    }

    public function test_editing_an_order_without_register_keeps_the_order_register(): void
    {
        $register = $this->register();
        $order = $this->unpaidOrder( $register );

        $this->updateOrder( $order, $this->orderPayload( [ $this->existingLine( $order->products()->first() ) ], [] ) )->assertOk();

        $this->assertSame( $register->id, (int) $order->fresh()->register_id );
    }

    public function test_a_sale_is_refused_on_a_closed_register(): void
    {
        $register = $this->register( Register::STATUS_CLOSED );
        $orders = Order::count();
        $payments = OrderPayment::count();

        $response = $this->postJson( 'api/orders', $this->orderPayload(
            [ $this->line( $this->stockedUnit() ) ],
            null,
            [ 'register_id' => $register->id ]
        ) );

        $this->assertSame( 403, $response->status(), (string) $response->json( 'message' ) );
        $this->assertSame( $orders, Order::count() );
        $this->assertSame( $payments, OrderPayment::count() );
    }

    public function test_an_order_can_still_be_held_without_an_opened_register(): void
    {
        $register = $this->register( Register::STATUS_CLOSED );

        $this->createOrder( $this->orderPayload(
            [ $this->line( $this->stockedUnit() ) ],
            [],
            [ 'register_id' => $register->id, 'payment_status' => Order::PAYMENT_HOLD ]
        ) );
    }
}
