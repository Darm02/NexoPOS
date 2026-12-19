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
use Tests\TestCase;

class CashRegisterInUseGuardTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Role::namespace( 'admin' )->users->first();

        Sanctum::actingAs( $this->admin, ['*'] );
    }

    public function test_a_register_in_use_cannot_be_edited(): void
    {
        $register = $this->openRegister();

        $this->putJson( 'api/crud/ns.cash-registers/' . $register->id, [
            'name' => $register->name,
            'general' => [ 'status' => Register::STATUS_CLOSED ],
        ] )->assertForbidden();

        $register->refresh();
        $this->assertSame( Register::STATUS_OPENED, $register->status );
        $this->assertEquals( $this->admin->id, $register->used_by );
    }

    public static function unsupportedStatuses(): array
    {
        return [ [ Register::STATUS_OPENED ], [ 'anything' ] ];
    }

    #[DataProvider( 'unsupportedStatuses' )]
    public function test_the_form_only_accepts_closed_or_disabled( string $status ): void
    {
        $register = $this->createRegister();

        $this->putJson( 'api/crud/ns.cash-registers/' . $register->id, [
            'name' => $register->name,
            'general' => [ 'status' => $status ],
        ] )->assertStatus( 422 );

        $this->assertSame( Register::STATUS_CLOSED, $register->fresh()->status );
    }

    public function test_bulk_delete_skips_registers_in_use(): void
    {
        $opened = $this->openRegister();
        $closed = $this->createRegister();

        $this->postJson( 'api/crud/ns.cash-registers/bulk-actions', [
            'action' => 'delete_selected',
            'entries' => [ $opened->id, $closed->id ],
        ] )->assertOk();

        $this->assertNotNull( Register::find( $opened->id ) );
        $this->assertNull( Register::find( $closed->id ) );
    }

    public function test_order_records_can_be_removed_after_the_register_was_deleted(): void
    {
        $register = $this->createRegister();

        $history = new RegisterHistory;
        $history->register_id = $register->id;
        $history->order_id = 999999;
        $history->action = RegisterHistory::ACTION_ORDER_PAYMENT;
        $history->author_id = $this->admin->id;
        $history->value = 10;
        $history->save();

        $register->delete();

        $result = app( CashRegistersService::class )->deleteRegisterHistoryUsingOrder( (object) [
            'id' => 999999,
            'register_id' => $register->id,
        ] );

        $this->assertSame( 'success', $result[ 'status' ] );
        $this->assertSame( 0, RegisterHistory::where( 'order_id', 999999 )->count() );
    }

    private function createRegister(): Register
    {
        $register = new Register;
        $register->name = 'In use guard test ' . uniqid();
        $register->status = Register::STATUS_CLOSED;
        $register->author_id = $this->admin->id;
        $register->balance = 0;
        $register->save();

        return $register;
    }

    private function openRegister(): Register
    {
        $register = $this->createRegister();

        app( CashRegistersService::class )->openRegister( $register, 100, null );

        return $register->fresh();
    }
}
