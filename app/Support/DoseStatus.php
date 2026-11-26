<?php

namespace App\Support;

use App\Models\DoseLog;
use Carbon\CarbonInterface;

/**
 * Plain-language label and colour for a dose, shared by the board, history and diabetes pages.
 */
class DoseStatus
{
    /**
     * @return array{key: string, label: string, tone: string}
     */
    public static function present(DoseLog $log, CarbonInterface $now): array
    {
        return match ($log->status) {
            DoseLog::STATUS_CONFIRMED => ['key' => 'confirmed', 'label' => '✔ Taken', 'tone' => 'green'],
            DoseLog::STATUS_MISSED => ['key' => 'missed', 'label' => '✖ Missed', 'tone' => 'red'],
            DoseLog::STATUS_SNOOZED => ['key' => 'snoozed', 'label' => '⏰ Snoozed', 'tone' => 'amber'],
            default => $log->scheduled_for->lte($now)
                ? ['key' => 'due', 'label' => '🔔 Due now', 'tone' => 'amber']
                : ['key' => 'pending', 'label' => 'Waiting', 'tone' => 'gray'],
        };
    }
}
