<?php

namespace App\Support;

use App\Models\Schedule;

/**
 * The sentence a family reads before and after saving: what the box will do.
 * The wizard's JavaScript builds the same sentence for the preview.
 */
class ScheduleSummary
{
    /**
     * "Rahim's box will beep at 08:00 and 20:00 and light compartment 2."
     *
     * @param  list<string>  $times  "HH:MM"
     */
    public static function describe(string $memberName, bool $hasBox, array $times, ?int $slot, int $daysMask = Schedule::ALL_DAYS_MASK): string
    {
        $times = array_values($times);
        sort($times);

        $when = self::joinList($times);

        if ($daysMask !== Schedule::ALL_DAYS_MASK) {
            $days = [];
            for ($day = 0; $day <= 6; $day++) {
                if (($daysMask & (1 << $day)) !== 0) {
                    $days[] = Schedule::DAY_NAMES[$day];
                }
            }
            $when .= ' ('.implode(', ', $days).')';
        }

        if (! $hasBox) {
            return "{$memberName} has no box yet. Once a box is given it will beep at {$when}.";
        }

        $sentence = "{$memberName}'s box will beep at {$when}";

        return $slot !== null && $slot > 0
            ? "{$sentence} and light compartment {$slot}."
            : "{$sentence}.";
    }

    /**
     * @param  list<string>  $items
     */
    public static function joinList(array $items): string
    {
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }

        $last = array_pop($items);

        return implode(', ', $items).' and '.$last;
    }
}
