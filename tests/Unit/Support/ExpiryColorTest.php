<?php

namespace Tests\Unit\Support;

use App\Support\ExpiryColor;
use Carbon\Carbon;
use Illuminate\Support\Carbon as IlluminateCarbon;
use Tests\TestCase;

class ExpiryColorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        IlluminateCarbon::setTestNow(IlluminateCarbon::parse('2026-05-11 12:00:00'));
    }

    protected function tearDown(): void
    {
        IlluminateCarbon::setTestNow();
        parent::tearDown();
    }

    public function test_null_returns_gray(): void
    {
        $this->assertSame('gray', ExpiryColor::forDate(null));
    }

    public function test_past_date_returns_danger(): void
    {
        $this->assertSame('danger', ExpiryColor::forDate(Carbon::now()->subDays(5)));
    }

    public function test_today_returns_danger(): void
    {
        $this->assertSame('danger', ExpiryColor::forDate(Carbon::now()));
    }

    public function test_one_day_in_future_returns_danger(): void
    {
        $this->assertSame('danger', ExpiryColor::forDate(Carbon::now()->addDay()));
    }

    public function test_thirty_days_boundary_returns_danger(): void
    {
        $this->assertSame('danger', ExpiryColor::forDate(Carbon::now()->addDays(30)));
    }

    public function test_thirty_one_days_returns_warning(): void
    {
        $this->assertSame('warning', ExpiryColor::forDate(Carbon::now()->addDays(31)));
    }

    public function test_ninety_days_boundary_returns_warning(): void
    {
        $this->assertSame('warning', ExpiryColor::forDate(Carbon::now()->addDays(90)));
    }

    public function test_ninety_one_days_returns_success(): void
    {
        $this->assertSame('success', ExpiryColor::forDate(Carbon::now()->addDays(91)));
    }

    public function test_far_future_returns_success(): void
    {
        $this->assertSame('success', ExpiryColor::forDate(Carbon::now()->addYears(2)));
    }

    public function test_label_for_null_is_dash(): void
    {
        $this->assertSame('—', ExpiryColor::forDateLabel(null));
    }

    public function test_label_for_today_is_due_today(): void
    {
        $this->assertSame('Due today', ExpiryColor::forDateLabel(Carbon::now()));
    }

    public function test_label_for_past_says_expired_ago(): void
    {
        $this->assertSame('Expired 4 days ago', ExpiryColor::forDateLabel(Carbon::now()->subDays(4)));
    }

    public function test_label_for_future_says_due_in(): void
    {
        $this->assertSame('Due in 12 days', ExpiryColor::forDateLabel(Carbon::now()->addDays(12)));
    }
}
