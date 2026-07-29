<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum WeekDaysEnum: string
{
    case SUNDAY = 'Sunday';

    case MONDAY = 'Monday';

    case TUESDAY = 'Tuesday';

    case WEDNESDAY = 'Wednesday';

    case THURSDAY = 'Thursday';

    case FRIDAY = 'Friday';

    case SATURDAY = 'Saturday';

    public static function fromDate(CarbonInterface $date): self
    {
        return self::from($date->format('l'));
    }
}
