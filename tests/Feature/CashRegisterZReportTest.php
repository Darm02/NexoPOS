<?php

namespace Tests\Feature;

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
}
