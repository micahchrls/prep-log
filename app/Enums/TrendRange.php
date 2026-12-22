<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum TrendRange: string
{
    case FourWeeks = '4w';
    case TwelveWeeks = '12w';
    case AllTime = 'all';

    /**
     * The first date of the range ending today, or null when it has no start.
     */
    public function firstDate(CarbonImmutable $today): ?CarbonImmutable
    {
        return match ($this) {
            self::FourWeeks => $today->subDays(4 * 7 - 1),
            self::TwelveWeeks => $today->subDays(12 * 7 - 1),
            self::AllTime => null,
        };
    }
}
