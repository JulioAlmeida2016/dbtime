<?php

namespace Tests\Unit;

use App\Services\TimeBankCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TimeBankCalculatorTest extends TestCase
{
    private TimeBankCalculator $calculator;
    protected function setUp(): void { $this->calculator = new TimeBankCalculator(); }

    public function test_weekday_credits_one_hundred_percent(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 16:00'), new DateTimeImmutable('2026-11-23 19:00'));
        self::assertSame(180, $result['worked_minutes']);
        self::assertSame(180, $result['overtime_minutes']);
        self::assertSame(360, $result['credit_minutes']);
    }

    public function test_weekday_morning_also_credits_one_hundred_percent(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 06:00'), new DateTimeImmutable('2026-11-23 08:00'));
        self::assertSame(120, $result['worked_minutes']);
        self::assertSame(240, $result['credit_minutes']);
    }

    public function test_saturday_credits_one_hundred_percent(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-28 07:00'), new DateTimeImmutable('2026-11-28 15:00'));
        self::assertSame(480, $result['worked_minutes']);
        self::assertSame(960, $result['credit_minutes']);
        self::assertEquals(2.0, $result['days_equivalent']);
    }

    public function test_sunday_credits_one_hundred_percent(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-29 08:00'), new DateTimeImmutable('2026-11-29 12:00'));
        self::assertSame(480, $result['credit_minutes']);
    }

    public function test_configured_holiday_has_no_special_rate(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 09:00'), new DateTimeImmutable('2026-11-23 11:00'), ['2026-11-23']);
        self::assertSame(240, $result['credit_minutes']);
    }

    public function test_national_state_and_municipal_holidays_all_use_one_hundred_percent(): void
    {
        $holidayDates = [
            '2026-12-25',
            '2026-07-09',
            '2026-01-25',
        ];

        foreach ($holidayDates as $date) {
            $start = new DateTimeImmutable($date.' 09:00');
            $end = new DateTimeImmutable($date.' 12:00');
            $result = $this->calculator->calculate($start, $end, [$date]);
            self::assertSame(360, $result['credit_minutes'], 'Falha no feriado '.$date);
        }
    }

    public function test_overnight_work_is_split_by_calendar_date(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 23:00'), new DateTimeImmutable('2026-11-24 01:00'));
        self::assertCount(2, $result['segments']);
        self::assertSame(120, $result['overtime_minutes']);
        self::assertSame(240, $result['credit_minutes']);
    }

    public function test_overnight_weekday_to_holiday_keeps_same_one_hundred_percent_rate(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 23:00'), new DateTimeImmutable('2026-11-24 01:00'), ['2026-11-24']);
        self::assertSame(120, $result['segments'][0]['credit_minutes']);
        self::assertSame(120, $result['segments'][1]['credit_minutes']);
        self::assertSame(240, $result['credit_minutes']);
    }

    public function test_three_hours_after_seventeen_generate_six_hours(): void
    {
        $result = $this->calculator->calculate(new DateTimeImmutable('2026-11-23 17:00'), new DateTimeImmutable('2026-11-23 20:00'));
        self::assertSame(180, $result['worked_minutes']);
        self::assertSame(360, $result['credit_minutes']);
    }

    public function test_end_must_be_after_start(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->calculate(new DateTimeImmutable('2026-11-23 10:00'), new DateTimeImmutable('2026-11-23 10:00'));
    }
}
