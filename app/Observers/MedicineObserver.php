<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Medicine;
use App\Models\Member;

class MedicineObserver
{
    public function created(Medicine $medicine): void
    {
        $this->touchDevice($medicine);
        $this->log('medicine.created', $medicine);
    }

    public function updated(Medicine $medicine): void
    {
        $this->touchDevice($medicine);
        $this->log('medicine.updated', $medicine);

        // Switching a medicine off cancels its open doses (see ScheduleObserver::updated).
        if ($medicine->wasChanged('active') && ! $medicine->active) {
            DoseLog::query()
                ->whereIn('schedule_id', $medicine->schedules()->select('id'))
                ->whereIn('status', [DoseLog::STATUS_PENDING, DoseLog::STATUS_SNOOZED])
                ->delete();
        }
    }

    public function deleted(Medicine $medicine): void
    {
        $this->touchDevice($medicine);
        $this->log('medicine.deleted', $medicine);
    }

    private function touchDevice(Medicine $medicine): void
    {
        Device::bumpForMember(array_filter([
            $medicine->member_id,
            $medicine->wasChanged('member_id') ? $medicine->getOriginal('member_id') : null,
        ]));
    }

    private function log(string $action, Medicine $medicine): void
    {
        ActivityLog::record($action, [
            'medicine_id' => $medicine->id,
            'name' => $medicine->name,
            'member_id' => $medicine->member_id,
            'slot' => $medicine->slot,
        ], Member::familyIdOf((int) $medicine->member_id));
    }
}
