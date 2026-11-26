<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Formats stored UTC times for screens that have no box timezone (company admin pages).
 */
class Display
{
    public static function dateTime(?CarbonInterface $time): string
    {
        return $time === null ? '-' : $time->copy()->timezone(config('smartmms.timezone'))->format('d M Y, H:i');
    }

    public static function date(?CarbonInterface $time): string
    {
        return $time === null ? '-' : $time->copy()->timezone(config('smartmms.timezone'))->format('d M Y');
    }
}
