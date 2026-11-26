<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Member;
use InvalidArgumentException;

class DeviceObserver
{
    /**
     * Keep the box consistent: its member must belong to its family.
     */
    public function saving(Device $device): void
    {
        // Moving a box to another family (or removing it from one) drops the old member link.
        if ($device->isDirty('family_id') && ! $device->isDirty('member_id')) {
            $device->member_id = null;
        }

        if ($device->member_id === null) {
            return;
        }

        $memberFamilyId = Member::familyIdOf((int) $device->member_id);

        if ($memberFamilyId === null || $device->family_id === null || (int) $memberFamilyId !== (int) $device->family_id) {
            throw new InvalidArgumentException('The member does not belong to the same family as this box.');
        }
    }

    public function created(Device $device): void
    {
        ActivityLog::record('device.created', [
            'serial' => $device->serial,
            'slot_count' => $device->slot_count,
        ], $device->family_id);
    }

    public function deleted(Device $device): void
    {
        ActivityLog::record('device.deleted', [
            'serial' => $device->serial,
        ], $device->family_id);
    }

    public function updated(Device $device): void
    {
        if ($device->wasChanged(Device::SETTING_COLUMNS) && ! $device->wasChanged('schedule_version')) {
            Device::query()->whereKey($device->getKey())->increment('schedule_version');
            $device->schedule_version = (int) $device->schedule_version + 1;
            $device->syncOriginalAttribute('schedule_version');
        }

        if ($device->wasChanged(['family_id', 'member_id'])) {
            ActivityLog::record('device.assigned', [
                'serial' => $device->serial,
                'family_id' => $device->family_id,
                'member_id' => $device->member_id,
            ], $device->family_id ?? $device->getOriginal('family_id'));
        }

        if ($device->wasChanged('token_hash')) {
            ActivityLog::record('device.token_regenerated', [
                'serial' => $device->serial,
            ], $device->family_id);
        }
    }
}
