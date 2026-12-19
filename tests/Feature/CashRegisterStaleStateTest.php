<?php

namespace Tests\Feature;

use App\Exceptions\NotAllowedException;
use App\Models\Register;
use App\Models\RegisterHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\CashRegistersService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Simulates two requests that loaded the same register before either of them
 * wrote to it. This doesn't cover real database concurrency: it checks that
 * every action decides using the stored row, not the copy it was given.
 */
class CashRegisterStaleStateTest extends TestCase
{
    use DatabaseTransactions;

    private User $cashier;

    private CashRegistersService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashier = Role::namespace( 'admin' )->users->first();
        $this->service = app( CashRegistersService::class );

        Sanctum::actingAs( $this->cashier, ['*'] );
    }

    public function test_a_register_cannot_be_opened_twice(): void
    {
        $register = $this->createRegister();
        $stale = Register::find( $register->id );

        $this->service->openRegister( $register, 100, null );

        $this->assertRejected( fn() => $this->service->openRegister( $stale, 100, null ) );
        $this->assertEquals( 100, $register->fresh()->balance );
        $this->assertSame( 1, $register->history()->count() );
    }

    public function test_the_same_funds_cannot_be_cashed_out_twice(): void
    {
        $register = $this->openRegister( 100 );
        $stale = Register::find( $register->id );

        $this->service->cashOut( $register, 100, null );

        $this->assertRejected( fn() => $this->service->cashOut( $stale, 100, null ) );
        $this->assertEquals( 0, $register->fresh()->balance );
    }

    public function test_closing_compares_against_the_stored_balance(): void
    {
        $register = $this->openRegister( 100 );
        $stale = Register::find( $register->id );

        $this->service->cashIng( $register, 50, null );
        $this->service->closeRegister( $stale, 150, null );

        $closing = $register->history()->where( 'action', RegisterHistory::ACTION_CLOSING )->first();

        $this->assertSame( 'unchanged', $closing->transaction_type );
        $this->assertEquals( 150, $closing->balance_before );
    }

    public function test_a_closed_register_cannot_receive_cash(): void
    {
        $register = $this->openRegister( 100 );
        $stale = Register::find( $register->id );

        $this->service->closeRegister( $register, 100, null );

        $this->assertRejected( fn() => $this->service->cashIng( $stale, 50, null ) );
    }

    public function test_closing_an_empty_register_leaves_its_balance_at_zero(): void
    {
        $register = $this->openRegister( 0 );

        $this->service->closeRegister( $register, 50, null );

        $this->assertEquals( 0, $register->fresh()->balance );
    }

    private function assertRejected( callable $action ): void
    {
        try {
            $action();
            $this->fail( 'The action should have been rejected.' );
        } catch ( NotAllowedException $exception ) {
            $this->addToAssertionCount( 1 );
        }
    }

    private function createRegister(): Register
    {
        $register = new Register;
        $register->name = 'Stale state test';
        $register->status = Register::STATUS_CLOSED;
        $register->author_id = $this->cashier->id;
        $register->balance = 0;
        $register->save();

        return $register;
    }

    private function openRegister( int $amount ): Register
    {
        $register = $this->createRegister();
        $this->service->openRegister( $register, $amount, null );

        return $register->fresh();
    }
}
