<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DoseLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * Marks doses as missed when the box could not report it (box offline, power cut, Wi-Fi down).
 *
 * A pending or snoozed dose becomes "missed" once it is older than
 * scheduled_for + the box's missed_after_minutes + a grace period.
 */
class DoseSweeper
{
    /**
     * Grace period on top of missed_after_minutes, so the box can report its own "missed" first.
     */
    public const GRACE_MINUTES = 5;

    /**
     * Used for members that no longer have a box (matches the devices column default).
     */
    public const DEFAULT_MISSED_AFTER_MINUTES = 30;

    /**
     * @return int number of dose logs changed to missed
     */
    public function sweep(): int
    {
        $changed = 0;
        $memberIdsWithBox = [];

        Device::query()
            ->whereNotNull('member_id')
            ->orderBy('id')
            ->each(function (Device $device) use (&$changed, &$memberIdsWithBox) {
                $memberIdsWithBox[] = $device->member_id;

                $changed += $this->markMissed(
                    DoseLog::query()->where('member_id', $device->member_id),
                    (int) $device->missed_after_minutes
                );
            });

        // Old open doses of members whose box was taken away.
        $changed += $this->markMissed(
            DoseLog::query()->whereNotIn('member_id', $memberIdsWithBox),
            self::DEFAULT_MISSED_AFTER_MINUTES
        );

        return $changed;
    }

    /**
     * @param  Builder<DoseLog>  $query
     */
    private function markMissed($query, int $missedAfterMinutes): int
    {
        $cutoff = now()->subMinutes($missedAfterMinutes + self::GRACE_MINUTES);

        return $query
            ->whereIn('status', [DoseLog::STATUS_PENDING, DoseLog::STATUS_SNOOZED])
            ->where('scheduled_for', '<', $cutoff)
            ->update([
                'status' => DoseLog::STATUS_MISSED,
                'updated_at' => now(),
            ]);
    }
}
