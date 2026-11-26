<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves medicines and their dose times. Every write is one transaction, and the slot rule is
 * checked again inside it (with a lock) so two people saving at once cannot take the same compartment.
 */
class MedicineService
{
    public function __construct(
        private readonly SlotAllocator $slots,
        private readonly DoseLogGenerator $doses,
    ) {
    }

    /**
     * Create a medicine and one schedule per time.
     *
     * @param  array<string, mixed>  $medicine  name, strength, kind, insulin_type, slot, instructions
     * @param  list<string>  $times  "HH:MM"
     * @param  array<string, mixed>  $schedule  see ScheduleFields::scheduleData()
     */
    public function create(Member $member, array $medicine, array $times, array $schedule): Medicine
    {
        $created = DB::transaction(function () use ($member, $medicine, $times, $schedule) {
            $this->assertSlotValid($member, $medicine['slot'] ?? null);

            $new = new Medicine($medicine);
            $new->member_id = $member->id;
            $new->active = true;
            $new->save();

            $this->createSchedules($new, $times, $schedule);

            return $new;
        });

        // The board shows the new doses straight away instead of after the next hourly run.
        $this->doses->generateForMember($member);

        return $created;
    }

    /**
     * Add more dose times to an existing medicine.
     *
     * @param  list<string>  $times
     * @param  array<string, mixed>  $schedule
     */
    public function addTimes(Medicine $medicine, array $times, array $schedule): void
    {
        DB::transaction(fn () => $this->createSchedules($medicine, $times, $schedule));

        $this->doses->generateForMember($medicine->member);
    }

    /**
     * Update a medicine. Changing the slot of an active medicine is checked under a lock.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Medicine $medicine, array $attributes): void
    {
        DB::transaction(function () use ($medicine, $attributes) {
            $this->assertSlotValid($medicine->member, $attributes['slot'] ?? null);

            $medicine->update($attributes);
        });
    }

    /**
     * Switch a medicine on or off.
     */
    public function setActive(Medicine $medicine, bool $active): void
    {
        $medicine->update(['active' => $active]);

        if ($active) {
            $this->doses->generateForMember($medicine->member);
        }
    }

    public function setScheduleEnabled(Schedule $schedule, bool $enabled): void
    {
        $schedule->update(['enabled' => $enabled]);

        if ($enabled) {
            $this->doses->generateForMember($schedule->member);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateSchedule(Schedule $schedule, array $attributes): void
    {
        $schedule->update($attributes);

        $this->doses->generateForMember($schedule->member);
    }

    /**
     * @param  list<string>  $times
     * @param  array<string, mixed>  $schedule
     */
    private function createSchedules(Medicine $medicine, array $times, array $schedule): void
    {
        foreach ($times as $time) {
            $row = new Schedule($schedule);
            $row->member_id = $medicine->member_id;
            $row->medicine_id = $medicine->id;
            $row->time = $time.':00';
            $row->enabled = true;
            $row->save();
        }
    }

    private function assertSlotValid(Member $member, ?int $slot): void
    {
        $error = $this->slots->error($member, $slot);

        if ($error !== null) {
            throw ValidationException::withMessages(['slot' => $error]);
        }
    }
}
