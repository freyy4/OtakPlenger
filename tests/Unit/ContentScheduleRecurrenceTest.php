<?php

namespace Tests\Unit;

use App\Services\ContentScheduleRecurrence;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ContentScheduleRecurrenceTest extends TestCase
{
    public function test_month_boundary_uses_the_last_valid_day_when_next_month_is_shorter(): void
    {
        $recurrence = new ContentScheduleRecurrence;
        $start = CarbonImmutable::create(2027, 1, 31, 0, 0, 0, 'Asia/Jakarta');

        $this->assertSame('2027-02-28', $recurrence->endDate($start)->toDateString());
        $this->assertTrue($recurrence->matchesParity('odd', $start));
    }

    public function test_only_even_or_odd_month_day_patterns_are_generated(): void
    {
        $recurrence = new ContentScheduleRecurrence;
        $end = CarbonImmutable::create(2027, 2, 2, 0, 0, 0, 'Asia/Jakarta');

        $this->assertSame(
            'RRULE:FREQ=MONTHLY;BYMONTHDAY=2,4,6,8,10,12,14,16,18,20,22,24,26,28,30;UNTIL=20270202',
            $recurrence->rule('even', $end)
        );
        $this->assertSame(
            'RRULE:FREQ=MONTHLY;BYMONTHDAY=1,3,5,7,9,11,13,15,17,19,21,23,25,27,29,31;UNTIL=20270202',
            $recurrence->rule('odd', $end)
        );
    }

    public function test_unknown_parity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ContentScheduleRecurrence)->rule('daily', CarbonImmutable::now());
    }
}
