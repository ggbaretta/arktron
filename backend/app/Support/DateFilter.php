<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Turns filter input into UTC instants. Date-only values ("2026-12-10") cover the whole day in the business timezone.
 */
final class DateFilter
{
    public static function start(?string $value): ?CarbonImmutable
    {
        return self::parse($value, endOfDay: false);
    }

    public static function end(?string $value): ?CarbonImmutable
    {
        return self::parse($value, endOfDay: true);
    }

    private static function parse(?string $value, bool $endOfDay): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $timezone = (string) config('app.business_timezone');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $timezone);
            assert($day instanceof CarbonImmutable);

            return ($endOfDay ? $day->endOfDay() : $day)->utc();
        }

        return CarbonImmutable::parse($value, $timezone)->utc();
    }
}
