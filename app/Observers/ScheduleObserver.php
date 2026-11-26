<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Member;
use App\Models\Schedule;

class ScheduleObserver
{
    public function created(Schedule $schedule): void
    {
        $this->touchDevice($schedule);
        $this->log('schedule.created', $schedule);
    }

    public function updated(Schedule $schedule): void
    {
        $this->touchDevice($schedule);
        $this->log('schedule.updated', $schedule);

        // A dose that is still open for the OLD time (or days, or while switched off) was never going
        // to happen. Left alone, the sweeper would turn it into a false "missed" dose.
        if ($schedule->wasChanged(['enabled', 'time', 'days_mask', 'start_date', 'end_date', 'member_id'])) {
            DoseLog::query()
                ->where('schedule_id', $schedule->id)
                ->whereIn('status', [DoseLog::STATUS_PENDING, DoseLog::STATUS_SNOOZED])
                ->delete();
        }
    }

    public function deleted(Schedule $schedule): void
    {
        $this->touchDevice($schedule);
        $this->log('schedule.deleted', $schedule);
    }

    private function touchDevice(Schedule $schedule): void
    {
        Device::bumpForMember(array_filter([
            $schedule->member_id,
            $schedule->wasChanged('member_id') ? $schedule->getOriginal('member_id') : null,
        ]));
    }

    private function log(string $action, Schedule $schedule): void
    {
        ActivityLog::record($action, [
            'schedule_id' => $schedule->id,
            'medicine_id' => $schedule->medicine_id,
            'member_id' => $schedule->member_id,
            'time' => $schedule->timeHm(),
        ], Member::familyIdOf((int) $schedule->member_id));
    }
}
