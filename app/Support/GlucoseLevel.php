<?php

namespace App\Support;

use App\Models\GlucoseReading;

/**
 * Plain-language label and colour for a glucose reading compared with the member's target range.
 */
class GlucoseLevel
{
    /**
     * @var array<string, string>
     */
    public const CONTEXTS = [
        'fasting' => 'Fasting',
        'before_meal' => 'Before a meal',
        'after_meal' => 'After a meal',
        'bedtime' => 'Bedtime',
        'random' => 'Any other time',
    ];

    /**
     * @return array{label: string, text: string, tone: string}
     */
    public static function present(string $level): array
    {
        return match ($level) {
            GlucoseReading::LEVEL_LOW => ['label' => '⬇ Low', 'text' => 'Low', 'tone' => 'red'],
            GlucoseReading::LEVEL_HIGH => ['label' => '⬆ High', 'text' => 'High', 'tone' => 'amber'],
            default => ['label' => '✔ In range', 'text' => 'In range', 'tone' => 'green'],
        };
    }

    public static function context(?string $context): string
    {
        return self::CONTEXTS[$context] ?? '-';
    }
}
