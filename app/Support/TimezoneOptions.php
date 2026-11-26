<?php

namespace App\Support;

/**
 * The timezones a family can choose for a box. A box keeps a fixed offset from UTC (minutes east),
 * the same way the firmware receives it as tz_offset_min.
 */
class TimezoneOptions
{
    /**
     * @var array<int, string> minutes => places that use it
     */
    private const HINTS = [
        -480 => 'US Pacific',
        -420 => 'US Mountain',
        -360 => 'US Central',
        -300 => 'US East',
        0 => 'UK, West Africa',
        60 => 'Central Europe',
        120 => 'Egypt, South Africa',
        180 => 'Saudi Arabia, Kuwait, Qatar',
        210 => 'Iran',
        240 => 'UAE, Oman',
        270 => 'Afghanistan',
        300 => 'Pakistan',
        330 => 'India, Sri Lanka',
        345 => 'Nepal',
        360 => 'Bangladesh (Dhaka)',
        390 => 'Myanmar',
        420 => 'Thailand, Vietnam',
        480 => 'Malaysia, Singapore, China',
        540 => 'Japan, Korea',
        600 => 'Australia (East)',
        720 => 'New Zealand',
    ];

    /**
     * @return array<int, string> minutes => label, from early to late
     */
    public static function all(): array
    {
        $minutes = array_values(array_unique(array_merge(range(-720, 840, 60), array_keys(self::HINTS))));
        sort($minutes);

        $options = [];

        foreach ($minutes as $offset) {
            $options[$offset] = self::label($offset);
        }

        return $options;
    }

    /**
     * The list, plus the box's current offset if it is not in the list (set by the company).
     *
     * @return array<int, string>
     */
    public static function forCurrent(?int $current): array
    {
        $options = self::all();

        if ($current !== null && ! isset($options[$current])) {
            $options[$current] = self::label($current);
            ksort($options);
        }

        return $options;
    }

    public static function label(int $minutes): string
    {
        $sign = $minutes < 0 ? '-' : '+';
        $abs = abs($minutes);
        $text = sprintf('UTC%s%02d:%02d', $sign, intdiv($abs, 60), $abs % 60);

        return isset(self::HINTS[$minutes]) ? $text.' · '.self::HINTS[$minutes] : $text;
    }
}
