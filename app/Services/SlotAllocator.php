<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Medicine;
use App\Models\Member;

/**
 * Rules for the compartments (slots) of a member's box.
 * A compartment stands for a time of day, so it can hold any number of medicines.
 */
class SlotAllocator
{
    /**
     * Compartments of the member's box (0 when the member has no box yet).
     */
    public function slotCount(Member $member): int
    {
        return (int) Device::query()->where('member_id', $member->id)->value('slot_count');
    }

    /**
     * What every compartment holds right now: slot number => names of the active medicines in it.
     * A compartment is a time of day (Morning, Noon, Night), so it can hold many medicines.
     *
     * @return array<int, list<string>>
     */
    public function contents(Member $member, ?int $exceptMedicineId = null): array
    {
        return Medicine::query()
            ->where('member_id', $member->id)
            ->where('active', true)
            ->whereNotNull('slot')
            ->when($exceptMedicineId !== null, fn ($query) => $query->where('id', '!=', $exceptMedicineId))
            ->orderBy('name')
            ->get(['name', 'slot'])
            ->groupBy('slot')
            ->map(fn ($medicines) => $medicines->pluck('name')->all())
            ->all();
    }

    /**
     * Friendly error text for a slot choice, or null when it is fine.
     */
    public function error(Member $member, ?int $slot): ?string
    {
        if ($slot === null) {
            return null;
        }

        $count = $this->slotCount($member);

        if ($count === 0) {
            return "{$member->name} has no box yet. Give a box first, or choose \"No compartment\".";
        }

        if ($slot < 1 || $slot > $count) {
            return "This box has compartments 1 to {$count}.";
        }

        return null;
    }
}
