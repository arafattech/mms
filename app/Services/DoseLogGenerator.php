<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Member;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Creates the pending dose_logs for "today" and "tomorrow" in the box's local time.
 *
 * Safe to run any number of times (one row per schedule + scheduled_for). Phase 7 also calls
 * generateForMember() right after a schedule is saved, so the family board shows the new
 * dose immediately instead of after the next hourly run.
 */
class DoseLogGenerator
{
    /**
     * Local days to cover, counted from today (0 = today, 1 = tomorrow).
     *
     * @var list<int>
     */
    private const DAY_OFFSETS = [0, 1];

    /**
     * Generate for every box that has a member and belongs to an active family.
     *
     * @return int number of new dose logs
     */
    public function generateAll(): int
    {
        $created = 0;

        Device::query()
            ->whereNotNull('member_id')
            ->whereHas('family', fn ($query) => $query->where('active', true))
            ->orderBy('id')
            ->each(function (Device $device) use (&$created) {
                $created += $this->generateForDevice($device);
            });

        return $created;
    }

    /**
     * @return int number of new dose logs
     */
    public function generateForMember(Member $member): int
    {
        $device = Device::query()->where('member_id', $member->id)->first();

        return $device === null ? 0 : $this->generateForDevice($device);
    }

    /**
     * @return int number of new dose logs
     */
    public function generateForDevice(Device $device): int
    {
        if ($device->member_id === null) {
            return 0;
        }

        $schedules = Schedule::query()
            ->where('member_id', $device->member_id)
            ->where('enabled', true)
            ->whereHas('medicine', fn ($query) => $query->where('active', true))
            ->get();

        if ($schedules->isEmpty()) {
            return 0;
        }

        $timezone = $device->localTimezone();
        $today = $device->localNow()->startOfDay();
        $created = 0;

        foreach (self::DAY_OFFSETS as $offset) {
            $localDate = $today->copy()->addDays($offset);

            foreach ($schedules as $schedule) {
                if (! $schedule->appliesOnLocalDate($localDate)) {
                    continue;
                }

                $scheduledFor = Carbon::parse($localDate->toDateString().' '.$schedule->timeHm(), $timezone)->utc();

                // The box only learns about a schedule when it is saved. A dose time that had
                // already passed by then was never due, so it must not turn into a "missed" dose.
                if ($schedule->updated_at !== null && $scheduledFor->lt($schedule->updated_at->copy()->startOfMinute())) {
                    continue;
                }

                if ($this->createIfMissing($schedule, $scheduledFor)) {
                    $created++;
                }
            }
        }

        return $created;
    }

    private function createIfMissing(Schedule $schedule, Carbon $scheduledFor): bool
    {
        try {
            $log = DoseLog::query()->firstOrCreate(
                ['schedule_id' => $schedule->id, 'scheduled_for' => $scheduledFor],
                ['member_id' => $schedule->member_id, 'status' => DoseLog::STATUS_PENDING]
            );
        } catch (UniqueConstraintViolationException) {
            // The box reported this dose at the same moment; the row exists, which is all we need.
            return false;
        }

        return $log->wasRecentlyCreated;
    }
}
