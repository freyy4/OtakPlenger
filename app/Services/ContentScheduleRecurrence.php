<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class ContentScheduleRecurrence
{
    public function endDate(CarbonInterface $startsOn): CarbonImmutable
    {
        return CarbonImmutable::instance($startsOn)->startOfDay()->addMonthNoOverflow();
    }

    public function matchesParity(string $parity, CarbonInterface $date): bool
    {
        return ($date->day % 2 === 0 ? 'even' : 'odd') === $parity;
    }

    public function rule(string $parity, CarbonInterface $endsOn): string
    {
        if (! in_array($parity, ['even', 'odd'], true)) {
            throw new InvalidArgumentException('Parity must be even or odd.');
        }

        $monthDays = array_filter(range(1, 31), fn (int $day) => ($day % 2 === 0 ? 'even' : 'odd') === $parity);

        return 'RRULE:FREQ=MONTHLY;BYMONTHDAY='.implode(',', $monthDays).';UNTIL='.CarbonImmutable::instance($endsOn)->format('Ymd');
    }
}
