<?php

namespace App\Support;

/**
 * The colours a family can give a member (shown as a dot on the board). Easy to tell apart.
 */
class MemberColors
{
    public const DEFAULT = '#006699';

    /**
     * @var array<string, string> hex => name
     */
    public const PALETTE = [
        '#006699' => 'Blue',
        '#e11d48' => 'Red',
        '#16a34a' => 'Green',
        '#f59e0b' => 'Orange',
        '#7c3aed' => 'Purple',
        '#0891b2' => 'Teal',
        '#db2777' => 'Pink',
        '#65a30d' => 'Lime',
    ];

    /**
     * Palette plus the member's current colour if it is not part of it, so editing never loses a colour.
     *
     * @return array<string, string>
     */
    public static function optionsFor(?string $current): array
    {
        $options = self::PALETTE;

        if ($current !== null && ! isset($options[strtolower($current)]) && ! isset($options[$current])) {
            $options[$current] = 'Current';
        }

        return $options;
    }
}
