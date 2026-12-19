<?php

namespace Tests\Feature;

use App\Exceptions\NotAllowedException;
use App\Models\Coupon;
use App\Services\CustomerService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CouponValidHoursTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        ns()->date->setDateTime( 2026, 6, 15, 12, 0, 0 );
    }

    /**
     * The coupon form stores a date and a time, only the time is relevant.
     */
    private function assertCoupon( bool $accepted, string $start, string $end ): void
    {
        $coupon = Coupon::factory()->create( [
            'author_id' => 1,
            'valid_hours_start' => '2026-01-01 ' . $start,
            'valid_hours_end' => '2026-01-01 ' . $end,
        ] );
        $clock = ns()->date->toDateTimeString();

        try {
            app( CustomerService::class )->checkCouponExistence( [ 'coupon_id' => $coupon->id ], [] );
            $result = true;
        } catch ( NotAllowedException $exception ) {
            $result = false;
        }

        $this->assertSame( $accepted, $result, sprintf( 'Coupon valid from %s to %s', $start, $end ) );
        $this->assertSame( $clock, ns()->date->toDateTimeString(), 'The store clock must not be changed.' );
    }

    public function test_coupon_is_accepted_during_its_valid_hours(): void
    {
        $this->assertCoupon( true, '09:00:00', '18:00:00' );
    }

    public function test_coupon_is_refused_outside_its_valid_hours(): void
    {
        $this->assertCoupon( false, '14:00:00', '18:00:00' );
        $this->assertCoupon( false, '08:00:00', '10:00:00' );
    }

    public function test_valid_hours_can_span_midnight(): void
    {
        $this->assertCoupon( true, '22:00:00', '13:00:00' );
        $this->assertCoupon( true, '11:00:00', '02:00:00' );
        $this->assertCoupon( false, '22:00:00', '02:00:00' );
    }
}
