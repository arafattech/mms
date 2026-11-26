<?php

namespace App\Services;

use App\Models\GlucoseReading;
use Illuminate\Support\Collection;

/**
 * The alert strip at the top of the family board: red = a problem, amber = a warning.
 */
class BoardAlerts
{
    /**
     * A glucose reading older than this is not an alert any more.
     */
    private const GLUCOSE_HOURS = 24;

    /**
     * @param  Collection<int, array<string, mixed>>  $cards  results of TodayDoses::forMember()
     * @return list<array{tone: string, icon: string, text: string}>
     */
    public function build(Collection $cards): array
    {
        $red = [];
        $amber = [];

        foreach ($cards as $card) {
            $member = $card['member'];
            $device = $card['device'];
            $name = $member->name;

            if ($device !== null && $device->temp_alarm) {
                $temperature = $device->last_temp_c !== null ? ' ('.number_format($device->last_temp_c, 1).' °C)' : '';
                $red[] = ['tone' => 'red', 'icon' => '🌡️', 'text' => "{$name}'s box: storage temperature alarm{$temperature}. Check the medicine."];
            }

            if ($card['missed'] > 0) {
                $word = $card['missed'] === 1 ? 'dose' : 'doses';
                $red[] = ['tone' => 'red', 'icon' => '✖', 'text' => "{$name} missed {$card['missed']} {$word} today."];
            }

            if ($member->isDiabetic()) {
                $reading = GlucoseReading::query()
                    ->where('member_id', $member->id)
                    ->where('measured_at', '>=', now()->subHours(self::GLUCOSE_HOURS))
                    ->latest('measured_at')
                    ->first();

                if ($reading !== null) {
                    $level = $reading->level($member);

                    if ($level !== GlucoseReading::LEVEL_IN_RANGE) {
                        $word = $level === GlucoseReading::LEVEL_LOW ? 'LOW' : 'HIGH';
                        $red[] = ['tone' => 'red', 'icon' => '🩸', 'text' => "{$name}'s last glucose was {$word}: {$reading->value_mgdl} mg/dL."];
                    }
                }
            }

            if ($device !== null && ! $device->isOnline()) {
                $since = $device->last_seen_at === null
                    ? 'has not connected yet'
                    : 'last seen '.$device->lastSeenText();
                $amber[] = ['tone' => 'amber', 'icon' => '📶', 'text' => "{$name}'s box is offline ({$since}). Reminders may not reach it."];
            }
        }

        return array_merge($red, $amber);
    }
}
