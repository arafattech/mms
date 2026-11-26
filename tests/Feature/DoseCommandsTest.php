<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Services\DoseLogGenerator;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule as ConsoleSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoseCommandsTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-25 20:30 UTC = 2026-11-26 02:30 in Dhaka (+360), so "today" locally is the 26th.
        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC'));

        $this->family = Family::factory()->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id]);
        $this->device = Device::factory()->forMember($this->member)->create(['tz_offset_min' => 360]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function schedule(array $schedule = [], array $medicine = [], ?Member $member = null): Schedule
    {
        $member ??= $this->member;
        $medicine = Medicine::factory()->create($medicine + ['member_id' => $member->id, 'slot' => 1]);

        // Saved "yesterday" by default, so every dose time of today counts as due.
        return Schedule::factory()->create($schedule + [
            'medicine_id' => $medicine->id,
            'member_id' => $member->id,
            'time' => '08:00:00',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
    }

    /**
     * @return list<string> scheduled_for values as UTC "Y-m-d H:i" strings
     */
    private function logTimes(?Schedule $schedule = null): array
    {
        return DoseLog::query()
            ->when($schedule, fn ($query) => $query->where('schedule_id', $schedule->id))
            ->orderBy('scheduled_for')
            ->get()
            ->map(fn (DoseLog $log) => $log->scheduled_for->utc()->format('Y-m-d H:i'))
            ->all();
    }

    // ---- doses:generate -------------------------------------------------------------------

    public function test_generate_creates_pending_logs_for_local_today_and_tomorrow_in_utc(): void
    {
        $schedule = $this->schedule();

        $this->artisan('doses:generate')->expectsOutputToContain('Created 2')->assertSuccessful();

        // Local 08:00 on the 26th and 27th = 02:00 UTC on the same dates.
        $this->assertSame(['2026-11-26 02:00', '2026-11-27 02:00'], $this->logTimes($schedule));

        $log = DoseLog::query()->orderBy('scheduled_for')->first();
        $this->assertSame(DoseLog::STATUS_PENDING, $log->status);
        $this->assertSame($this->member->id, $log->member_id);
        $this->assertSame(0, $log->snooze_count);
    }

    public function test_generate_can_run_twice_without_duplicates(): void
    {
        $this->schedule();

        $this->artisan('doses:generate')->expectsOutputToContain('Created 2');
        $this->artisan('doses:generate')->expectsOutputToContain('Created 0');

        $this->assertSame(2, DoseLog::query()->count());
    }

    public function test_generate_does_not_touch_existing_logs(): void
    {
        $schedule = $this->schedule();

        $confirmed = DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse('2026-11-26 02:00:00', 'UTC'),
            'status' => DoseLog::STATUS_CONFIRMED,
            'confirmed_at' => Carbon::parse('2026-11-26 02:01:00', 'UTC'),
        ]);

        $this->artisan('doses:generate')->expectsOutputToContain('Created 1');

        $this->assertSame(DoseLog::STATUS_CONFIRMED, $confirmed->fresh()->status);
        $this->assertSame(2, DoseLog::query()->count());
    }

    public function test_generate_uses_the_box_timezone(): void
    {
        $schedule = $this->schedule();

        // UTC+0 box: local now is still the 25th, so the days are the 25th and 26th at 08:00 UTC.
        $this->device->update(['tz_offset_min' => 0]);

        $this->artisan('doses:generate');

        $this->assertSame(['2026-11-25 08:00', '2026-11-26 08:00'], $this->logTimes($schedule));
    }

    public function test_generate_respects_days_of_the_week(): void
    {
        // 2026-11-26 is a Thursday (4), 2026-11-27 is a Friday (5)
        $thursdayOnly = $this->schedule(['days_mask' => Schedule::maskFromDays([4])]);
        $mondayOnly = $this->schedule(['days_mask' => Schedule::maskFromDays([1])]);

        $this->artisan('doses:generate');

        $this->assertSame(['2026-11-26 02:00'], $this->logTimes($thursdayOnly));
        $this->assertSame([], $this->logTimes($mondayOnly));
    }

    public function test_generate_respects_start_and_end_dates(): void
    {
        $startsTomorrow = $this->schedule(['start_date' => '2026-11-27']);
        $endsToday = $this->schedule(['end_date' => '2026-11-26']);

        $this->artisan('doses:generate');

        $this->assertSame(['2026-11-27 02:00'], $this->logTimes($startsTomorrow));
        $this->assertSame(['2026-11-26 02:00'], $this->logTimes($endsToday));
    }

    public function test_generate_skips_disabled_schedules_and_inactive_medicines(): void
    {
        $this->schedule(['enabled' => false]);
        $this->schedule([], ['active' => false]);

        $this->artisan('doses:generate')->expectsOutputToContain('Created 0');

        $this->assertSame(0, DoseLog::query()->count());
    }

    public function test_generate_skips_members_without_a_box_and_inactive_families(): void
    {
        $withoutBox = Member::factory()->create(['family_id' => $this->family->id]);
        $this->schedule([], [], $withoutBox);

        $inactiveFamily = Family::factory()->inactive()->create();
        $inactiveMember = Member::factory()->create(['family_id' => $inactiveFamily->id]);
        Device::factory()->forMember($inactiveMember)->create();
        $this->schedule([], [], $inactiveMember);

        $this->artisan('doses:generate')->expectsOutputToContain('Created 0');

        $this->assertSame(0, DoseLog::query()->count());
    }

    public function test_a_dose_time_that_passed_before_the_schedule_was_saved_is_not_generated(): void
    {
        // Now is 02:30 local on the 26th; the schedule (created now) is for 02:00 local = already passed.
        $schedule = $this->schedule(['time' => '02:00:00', 'updated_at' => now()]);

        $this->artisan('doses:generate')->expectsOutputToContain('Created 1');

        // only tomorrow 02:00 local = 2026-11-26 20:00 UTC
        $this->assertSame(['2026-11-26 20:00'], $this->logTimes($schedule));
    }

    public function test_a_dose_time_later_today_is_generated_for_a_new_schedule(): void
    {
        $schedule = $this->schedule(['time' => '20:00:00', 'updated_at' => now()]);

        $this->artisan('doses:generate')->expectsOutputToContain('Created 2');

        $this->assertSame(['2026-11-26 14:00', '2026-11-27 14:00'], $this->logTimes($schedule));
    }

    public function test_generate_for_member_creates_logs_straight_away(): void
    {
        $schedule = $this->schedule(['time' => '20:00:00']);

        $created = app(DoseLogGenerator::class)->generateForMember($this->member);

        $this->assertSame(2, $created);
        $this->assertSame(2, DoseLog::query()->where('schedule_id', $schedule->id)->count());
        $this->assertSame(0, app(DoseLogGenerator::class)->generateForMember(Member::factory()->create()));
    }

    // ---- doses:sweep ----------------------------------------------------------------------

    private function openLog(string $scheduledForUtc, string $status = DoseLog::STATUS_PENDING, ?Schedule $schedule = null): DoseLog
    {
        $schedule ??= $this->schedule();

        return DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse($scheduledForUtc, 'UTC'),
            'status' => $status,
        ]);
    }

    public function test_sweep_marks_old_pending_and_snoozed_doses_as_missed(): void
    {
        // now = 20:30; default cutoff is missed_after 30 + 5 grace = 35 minutes ago = 19:55
        $pending = $this->openLog('2026-11-25 19:54:00');
        $snoozed = $this->openLog('2026-11-25 19:00:00', DoseLog::STATUS_SNOOZED);

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 2')->assertSuccessful();

        $this->assertSame(DoseLog::STATUS_MISSED, $pending->fresh()->status);
        $this->assertSame(DoseLog::STATUS_MISSED, $snoozed->fresh()->status);
    }

    public function test_sweep_leaves_recent_doses_alone(): void
    {
        $recent = $this->openLog('2026-11-25 19:56:00');
        $future = $this->openLog('2026-11-25 22:00:00');

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 0');

        $this->assertSame(DoseLog::STATUS_PENDING, $recent->fresh()->status);
        $this->assertSame(DoseLog::STATUS_PENDING, $future->fresh()->status);
    }

    public function test_sweep_never_changes_confirmed_or_already_missed_doses(): void
    {
        $confirmed = $this->openLog('2026-11-25 10:00:00', DoseLog::STATUS_CONFIRMED);
        $missed = $this->openLog('2026-11-25 11:00:00', DoseLog::STATUS_MISSED);
        $missedUpdatedAt = $missed->fresh()->updated_at;

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 0');

        $this->assertSame(DoseLog::STATUS_CONFIRMED, $confirmed->fresh()->status);
        $this->assertSame(DoseLog::STATUS_MISSED, $missed->fresh()->status);
        $this->assertTrue($missedUpdatedAt->equalTo($missed->fresh()->updated_at));
    }

    public function test_sweep_uses_the_missed_after_minutes_of_each_box(): void
    {
        $this->device->update(['missed_after_minutes' => 60]); // cutoff 65 minutes = 19:25

        $stillWaiting = $this->openLog('2026-11-25 19:30:00');
        $tooOld = $this->openLog('2026-11-25 19:20:00');

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 1');

        $this->assertSame(DoseLog::STATUS_PENDING, $stillWaiting->fresh()->status);
        $this->assertSame(DoseLog::STATUS_MISSED, $tooOld->fresh()->status);
    }

    public function test_sweep_also_covers_members_whose_box_was_removed(): void
    {
        $other = Member::factory()->create(['family_id' => $this->family->id]);
        $schedule = $this->schedule([], [], $other);
        $orphan = $this->openLog('2026-11-25 10:00:00', DoseLog::STATUS_PENDING, $schedule);

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 1');

        $this->assertSame(DoseLog::STATUS_MISSED, $orphan->fresh()->status);
    }

    public function test_a_confirm_reported_after_the_sweep_still_wins(): void
    {
        // sweep marks it missed while the box is offline, the box later syncs its "confirmed" event
        $log = $this->openLog('2026-11-25 10:00:00');
        $this->artisan('doses:sweep');
        $this->assertSame(DoseLog::STATUS_MISSED, $log->fresh()->status);

        $token = 'SWEEP_TEST_TOKEN_0123456789_abcdefghijklmnopq';
        $this->device->update(['token_hash' => Device::hashToken($token)]);

        $this->postJson('/api/device/sync', [
            'schedule_version' => $this->device->fresh()->schedule_version,
            'events' => [[
                'uid' => 'LATE-1',
                'schedule_id' => $log->schedule_id,
                'type' => 'confirmed',
                'scheduled_for' => Carbon::parse('2026-11-25 10:00:00', 'UTC')->timestamp,
                'occurred_at' => Carbon::parse('2026-11-25 10:02:00', 'UTC')->timestamp,
            ]],
        ], ['X-Device-Token' => $token])->assertOk();

        $this->assertSame(DoseLog::STATUS_CONFIRMED, $log->fresh()->status);
    }

    // ---- scheduler ------------------------------------------------------------------------

    public function test_commands_are_scheduled_hourly_and_every_minute(): void
    {
        $events = collect(app(ConsoleSchedule::class)->events());

        $generate = $events->first(fn ($event) => str_contains($event->command, 'doses:generate'));
        $sweep = $events->first(fn ($event) => str_contains($event->command, 'doses:sweep'));

        $this->assertNotNull($generate, 'doses:generate is not scheduled');
        $this->assertNotNull($sweep, 'doses:sweep is not scheduled');
        $this->assertSame('0 * * * *', $generate->expression);
        $this->assertSame('* * * * *', $sweep->expression);
        $this->assertTrue($generate->withoutOverlapping);
        $this->assertTrue($sweep->withoutOverlapping);
    }
}
