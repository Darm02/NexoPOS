<?php

namespace Tests\Feature;

use App\Models\Register;
use App\Models\RegisterHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\CashRegistersService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CashRegisterAmountValidationTest extends TestCase
{
    use DatabaseTransactions;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashier = Role::namespace( 'admin' )->users->first();

        Sanctum::actingAs( $this->cashier, ['*'] );
    }

    public static function invalidOpenings(): array
    {
        return [
            'missing amount' => [ [] ],
            'text amount' => [ [ 'amount' => 'abc' ] ],
            'negative amount' => [ [ 'amount' => -100 ] ],
        ];
    }

    #[DataProvider( 'invalidOpenings' )]
    public function test_invalid_opening_amount_leaves_the_register_untouched( array $payload ): void
    {
        $register = $this->createRegister();

        $this->postJson( 'api/cash-registers/open/' . $register->id, $payload )->assertStatus( 422 );

        $register->refresh();
        $this->assertSame( Register::STATUS_CLOSED, $register->status );
        $this->assertNull( $register->used_by );
        $this->assertSame( 0, $register->history()->count() );
    }

    public function test_opening_with_zero_is_accepted(): void
    {
        $register = $this->createRegister();

        $this->postJson( 'api/cash-registers/open/' . $register->id, [ 'amount' => 0 ] )->assertOk();

        $this->assertSame( Register::STATUS_OPENED, $register->fresh()->status );
    }

    public static function invalidMovements(): array
    {
        $cases = [];

        foreach ( [ 'close', RegisterHistory::ACTION_CASHING, RegisterHistory::ACTION_CASHOUT ] as $action ) {
            $cases[ $action . ' missing amount' ] = [ $action, [] ];
            $cases[ $action . ' text amount' ] = [ $action, [ 'amount' => 'abc' ] ];
            $cases[ $action . ' negative amount' ] = [ $action, [ 'amount' => -5 ] ];
        }

        return $cases;
    }

    #[DataProvider( 'invalidMovements' )]
    public function test_invalid_movement_amount_is_rejected( string $action, array $payload ): void
    {
        $register = $this->createRegister();
        $this->postJson( 'api/cash-registers/open/' . $register->id, [ 'amount' => 100 ] )->assertOk();

        $this->postJson( 'api/cash-registers/' . $action . '/' . $register->id, $payload )->assertStatus( 422 );

        $register->refresh();
        $this->assertSame( Register::STATUS_OPENED, $register->status );
        $this->assertEquals( 100, $register->balance );
        $this->assertSame( 1, $register->history()->count() );
    }

    public function test_failed_opening_is_rolled_back(): void
    {
        $register = $this->createRegister();

        RegisterHistory::creating( fn() => throw new RuntimeException( 'history failure' ) );

        try {
            app( CashRegistersService::class )->openRegister( $register, 100, null );
            $this->fail( 'The opening should have failed.' );
        } catch ( RuntimeException $exception ) {
            $this->assertSame( 'history failure', $exception->getMessage() );
        }

        $this->assertSame( Register::STATUS_CLOSED, $register->fresh()->status );
    }

    public function test_failed_closing_is_rolled_back(): void
    {
        $register = $this->createRegister();
        $this->postJson( 'api/cash-registers/open/' . $register->id, [ 'amount' => 100 ] )->assertOk();
        $register->refresh();

        Register::updating( function ( Register $updated ) {
            if ( $updated->status === Register::STATUS_CLOSED ) {
                throw new RuntimeException( 'register failure' );
            }
        } );

        try {
            app( CashRegistersService::class )->closeRegister( $register, 100, null );
            $this->fail( 'The closing should have failed.' );
        } catch ( RuntimeException $exception ) {
            $this->assertSame( 'register failure', $exception->getMessage() );
        }

        $register->refresh();
        $this->assertSame( Register::STATUS_OPENED, $register->status );
        $this->assertEquals( 100, $register->balance );
        $this->assertSame( 1, $register->history()->count() );
    }

    public function test_opened_register_without_history_does_not_break_the_register_list(): void
    {
        $register = $this->createRegister( Register::STATUS_OPENED );

        $this->getJson( 'api/cash-registers' )->assertOk();
        $this->getJson( 'api/cash-registers/' . $register->id )
            ->assertOk()
            ->assertJsonPath( 'opening_balance', 0 );

        $result = app( CashRegistersService::class )->refreshCashRegister( $register->fresh() );

        $this->assertSame( 'failed', $result[ 'status' ] );
    }

    private function createRegister( string $status = Register::STATUS_CLOSED ): Register
    {
        $register = new Register;
        $register->name = 'Amount validation test';
        $register->status = $status;
        $register->used_by = $status === Register::STATUS_OPENED ? $this->cashier->id : null;
        $register->author_id = $this->cashier->id;
        $register->balance = 0;
        $register->save();

        return $register;
    }
}
