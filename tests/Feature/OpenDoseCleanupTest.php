<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Changing or switching off a schedule must not leave open doses behind: the sweeper would
 * turn them into false "missed" doses.
 */
class OpenDoseCleanupTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Medicine $medicine;

    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 02:00:00', 'UTC')); // 08:00 in Dhaka

        $family = Family::factory()->create();
        $this->member = Member::factory()->create(['family_id' => $family->id]);
        Device::factory()->forMember($this->member)->create();
        $this->medicine = Medicine::factory()->create(['member_id' => $this->member->id, 'slot' => 1]);
        $this->schedule = Schedule::factory()->at('08:00')->create(['medicine_id' => $this->medicine->id, 'member_id' => $this->member->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function log(Schedule $schedule, string $status, string $utc = '2026-11-25 02:00:00'): DoseLog
    {
        return DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse($utc, 'UTC'),
            'status' => $status,
        ]);
    }

    public function test_changing_the_time_removes_open_doses_but_keeps_finished_ones(): void
    {
        $pending = $this->log($this->schedule, 'pending', '2026-11-25 02:00:00');
        $snoozed = $this->log($this->schedule, 'snoozed', '2026-11-26 02:00:00');
        $confirmed = $this->log($this->schedule, 'confirmed', '2026-11-24 02:00:00');
        $missed = $this->log($this->schedule, 'missed', '2026-11-23 02:00:00');

        $this->schedule->update(['time' => '09:00:00']);

        $this->assertNull($pending->fresh());
        $this->assertNull($snoozed->fresh());
        $this->assertNotNull($confirmed->fresh());
        $this->assertNotNull($missed->fresh());
    }

    public function test_the_sweeper_does_not_invent_a_missed_dose_after_a_time_change(): void
    {
        $this->log($this->schedule, 'pending', '2026-11-25 02:00:00'); // 08:00 local

        $this->schedule->update(['time' => '09:00:00']);

        $this->travelTo(Carbon::parse('2026-11-25 02:40:00', 'UTC')); // 08:40 local, past the old time + 35 min
        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 0');

        $this->assertSame(0, DoseLog::query()->where('status', 'missed')->count());
    }

    public function test_switching_a_schedule_off_removes_its_open_doses(): void
    {
        $open = $this->log($this->schedule, 'pending');

        $this->schedule->update(['enabled' => false]);

        $this->assertNull($open->fresh());
    }

    public function test_changing_days_or_dates_removes_open_doses(): void
    {
        foreach ([
            ['days_mask' => Schedule::maskFromDays([1, 3])],
            ['end_date' => '2026-11-30'],
            ['start_date' => '2026-12-01'],
        ] as $index => $change) {
            $open = $this->log($this->schedule, 'pending', '2026-11-2'.(5 + $index).' 02:00:00');

            $this->schedule->update($change);

            $this->assertNull($open->fresh(), 'open dose should go after changing '.key($change));
        }
    }

    public function test_changes_that_do_not_move_the_dose_keep_open_doses(): void
    {
        $open = $this->log($this->schedule, 'pending');

        $this->schedule->update(['dose_text' => '2 tablets', 'meal_relation' => 'after_meal']);

        $this->assertNotNull($open->fresh());
    }

    public function test_only_the_changed_schedule_is_cleaned_up(): void
    {
        $other = Schedule::factory()->at('20:00')->create(['medicine_id' => $this->medicine->id, 'member_id' => $this->member->id]);
        $otherOpen = $this->log($other, 'pending', '2026-11-25 14:00:00');
        $this->log($this->schedule, 'pending');

        $this->schedule->update(['time' => '09:00:00']);

        $this->assertNotNull($otherOpen->fresh());
    }

    public function test_switching_a_medicine_off_removes_open_doses_of_all_its_schedules(): void
    {
        $second = Schedule::factory()->at('20:00')->create(['medicine_id' => $this->medicine->id, 'member_id' => $this->member->id]);
        $open1 = $this->log($this->schedule, 'pending');
        $open2 = $this->log($second, 'snoozed', '2026-11-25 14:00:00');
        $done = $this->log($this->schedule, 'confirmed', '2026-11-24 02:00:00');

        $otherMedicine = Medicine::factory()->create(['member_id' => $this->member->id, 'slot' => 2]);
        $otherSchedule = Schedule::factory()->create(['medicine_id' => $otherMedicine->id, 'member_id' => $this->member->id]);
        $otherOpen = $this->log($otherSchedule, 'pending');

        $this->medicine->update(['active' => false]);

        $this->assertNull($open1->fresh());
        $this->assertNull($open2->fresh());
        $this->assertNotNull($done->fresh());
        $this->assertNotNull($otherOpen->fresh());
    }

    public function test_renaming_a_medicine_keeps_open_doses(): void
    {
        $open = $this->log($this->schedule, 'pending');

        $this->medicine->update(['name' => 'Renamed', 'slot' => 3]);

        $this->assertNotNull($open->fresh());
    }

    public function test_after_switching_back_on_the_generator_makes_the_next_doses(): void
    {
        $this->schedule->update(['enabled' => false]);
        $this->assertSame(0, DoseLog::query()->count());

        $this->travelTo(Carbon::parse('2026-11-25 03:00:00', 'UTC'));
        $this->schedule->update(['enabled' => true]);
        $this->artisan('doses:generate');

        // 08:00 local today already passed when it was switched on again; tomorrow 08:00 local is next
        $this->assertSame(['2026-11-26 02:00'], DoseLog::query()->get()->map(fn ($log) => $log->scheduled_for->utc()->format('Y-m-d H:i'))->all());
    }
}
