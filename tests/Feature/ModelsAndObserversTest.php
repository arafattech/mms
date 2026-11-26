<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class ModelsAndObserversTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{family: Family, member: Member, device: Device, medicine: Medicine}
     */
    private function boxSetup(): array
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $device = Device::factory()->forMember($member)->create();
        $medicine = Medicine::factory()->inSlot(1)->create(['member_id' => $member->id]);

        return compact('family', 'member', 'device', 'medicine');
    }

    public function test_all_tables_exist(): void
    {
        foreach ([
            'families', 'users', 'members', 'devices', 'medicines', 'schedules', 'dose_logs',
            'device_events', 'glucose_readings', 'activity_logs', 'registration_requests',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }

        foreach (['role', 'family_id', 'active', 'must_change_password'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "users.{$column} missing");
        }
    }

    public function test_creating_a_schedule_bumps_the_members_device_version(): void
    {
        ['device' => $device, 'medicine' => $medicine, 'member' => $member] = $this->boxSetup();
        $before = $device->fresh()->schedule_version;

        $schedule = Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $member->id]);
        $this->assertSame($before + 1, $device->fresh()->schedule_version);

        $schedule->update(['time' => '09:30:00']);
        $this->assertSame($before + 2, $device->fresh()->schedule_version);

        $schedule->delete();
        $this->assertSame($before + 3, $device->fresh()->schedule_version);
    }

    public function test_changing_or_deleting_a_medicine_bumps_the_device_version(): void
    {
        ['device' => $device, 'medicine' => $medicine] = $this->boxSetup();
        $before = $device->fresh()->schedule_version;

        $medicine->update(['active' => false]);
        $this->assertSame($before + 1, $device->fresh()->schedule_version);

        $medicine->delete();
        $this->assertSame($before + 2, $device->fresh()->schedule_version);
    }

    public function test_schedules_of_other_members_do_not_bump_this_device(): void
    {
        ['device' => $device, 'family' => $family] = $this->boxSetup();
        $other = Member::factory()->create(['family_id' => $family->id]);
        $otherMedicine = Medicine::factory()->create(['member_id' => $other->id]);
        $before = $device->fresh()->schedule_version;

        Schedule::factory()->create(['medicine_id' => $otherMedicine->id, 'member_id' => $other->id]);

        $this->assertSame($before, $device->fresh()->schedule_version);
    }

    public function test_device_setting_change_bumps_version_but_status_update_does_not(): void
    {
        ['device' => $device] = $this->boxSetup();
        $device = $device->fresh();
        $before = $device->schedule_version;

        $device->update(['last_seen_at' => now(), 'last_ip' => '192.168.0.50', 'last_rssi' => -60, 'last_temp_c' => 5.4]);
        $this->assertSame($before, $device->fresh()->schedule_version);

        $device->update(['snooze_minutes' => 10]);
        $this->assertSame($before + 1, $device->fresh()->schedule_version);
        $this->assertSame($before + 1, $device->schedule_version);
    }

    public function test_assigning_a_member_bumps_version_and_is_logged(): void
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $device = Device::factory()->create(['family_id' => $family->id]);
        $before = $device->schedule_version;

        $device->update(['member_id' => $member->id]);

        $this->assertSame($before + 1, $device->fresh()->schedule_version);
        $this->assertTrue(ActivityLog::where('action', 'device.assigned')->where('family_id', $family->id)->exists());
    }

    public function test_device_member_must_belong_to_device_family(): void
    {
        $member = Member::factory()->create();
        $otherFamily = Family::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        Device::factory()->create(['family_id' => $otherFamily->id, 'member_id' => $member->id]);
    }

    public function test_moving_a_device_to_another_family_clears_its_member(): void
    {
        ['device' => $device] = $this->boxSetup();
        $newFamily = Family::factory()->create();

        $device->update(['family_id' => $newFamily->id]);

        $this->assertNull($device->fresh()->member_id);
        $this->assertSame($newFamily->id, $device->fresh()->family_id);
    }

    public function test_deleting_a_member_unassigns_the_box_and_bumps_version(): void
    {
        ['device' => $device, 'member' => $member] = $this->boxSetup();
        $before = $device->fresh()->schedule_version;

        $member->delete();

        $fresh = $device->fresh();
        $this->assertNull($fresh->member_id);
        $this->assertSame($before + 1, $fresh->schedule_version);
    }

    public function test_one_box_per_member_is_enforced(): void
    {
        ['member' => $member] = $this->boxSetup();

        $this->expectException(QueryException::class);

        Device::factory()->forMember($member)->create();
    }

    public function test_token_hashing_and_lookup(): void
    {
        $device = Device::factory()->make();
        $plain = $device->issueToken();
        $device->save();

        $this->assertSame(Device::TOKEN_LENGTH, strlen($plain));
        $this->assertSame(hash('sha256', $plain), $device->token_hash);
        $this->assertSame(64, strlen($device->token_hash));
        $this->assertTrue(Device::findByPlainToken($plain)->is($device));
        $this->assertNull(Device::findByPlainToken('wrong-token'));
        $this->assertArrayNotHasKey('token_hash', $device->toArray());
    }

    public function test_serial_suggestion_follows_the_sequence(): void
    {
        $this->assertSame('SMMS-0001', Device::suggestSerial());

        Device::factory()->create(['serial' => 'SMMS-0007']);

        $this->assertSame('SMMS-0008', Device::suggestSerial());
    }

    public function test_online_status_uses_three_sync_intervals(): void
    {
        $device = Device::factory()->make(['sync_interval_sec' => 60]);

        $this->assertFalse($device->isOnline());

        $device->last_seen_at = now()->subSeconds(170);
        $this->assertTrue($device->isOnline());

        $device->last_seen_at = now()->subSeconds(200);
        $this->assertFalse($device->isOnline());
    }

    public function test_local_time_conversion_uses_the_box_offset(): void
    {
        $device = Device::factory()->make(['tz_offset_min' => 360]);

        $local = $device->toLocal(Carbon::parse('2026-11-25 20:00:00', 'UTC'));

        $this->assertSame('2026-11-26 02:00:00', $local->format('Y-m-d H:i:s'));
    }

    public function test_days_mask_helpers(): void
    {
        $this->assertSame(127, Schedule::maskFromDays([0, 1, 2, 3, 4, 5, 6]));
        $this->assertSame(0b0100010, Schedule::maskFromDays([1, 5]));

        $schedule = new Schedule(['days_mask' => Schedule::maskFromDays([1, 5]), 'time' => '08:00:00']);

        $this->assertSame([1, 5], $schedule->days());
        $this->assertSame('Mon, Fri', $schedule->daysLabel());
        $this->assertSame('08:00', $schedule->timeHm());
        $this->assertSame('Every day', (new Schedule(['days_mask' => 127]))->daysLabel());
    }

    public function test_schedule_applies_on_local_date_respects_mask_and_range(): void
    {
        $schedule = new Schedule([
            'days_mask' => Schedule::maskFromDays([3]), // Wednesday
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
        ]);

        $this->assertTrue($schedule->appliesOnLocalDate(Carbon::parse('2026-11-25'))); // Wednesday
        $this->assertFalse($schedule->appliesOnLocalDate(Carbon::parse('2026-11-26'))); // Thursday
        $this->assertFalse($schedule->appliesOnLocalDate(Carbon::parse('2026-10-28'))); // before start
        $this->assertFalse($schedule->appliesOnLocalDate(Carbon::parse('2027-01-06'))); // after end
    }

    public function test_family_and_login_creation_are_logged(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->owner($family)->create();
        User::factory()->superAdmin()->create();

        $this->assertTrue(ActivityLog::where('action', 'family.created')->where('family_id', $family->id)->exists());
        $this->assertTrue(ActivityLog::where('action', 'login.created')->where('family_id', $family->id)->exists());
        $this->assertSame(1, ActivityLog::where('action', 'login.created')->count());
        $this->assertSame($owner->id, $family->owner->id);
    }

    public function test_glucose_level_against_member_targets(): void
    {
        $member = Member::factory()->diabetic()->create(['glucose_low' => 70, 'glucose_high' => 180]);

        $this->assertSame(GlucoseReading::LEVEL_LOW, GlucoseReading::levelFor(60, $member));
        $this->assertSame(GlucoseReading::LEVEL_IN_RANGE, GlucoseReading::levelFor(70, $member));
        $this->assertSame(GlucoseReading::LEVEL_IN_RANGE, GlucoseReading::levelFor(180, $member));
        $this->assertSame(GlucoseReading::LEVEL_HIGH, GlucoseReading::levelFor(181, $member));
    }

    public function test_family_knows_if_it_has_a_diabetic_member(): void
    {
        $family = Family::factory()->create();
        Member::factory()->create(['family_id' => $family->id]);
        $this->assertFalse($family->hasDiabeticMember());

        Member::factory()->diabetic()->create(['family_id' => $family->id]);
        $this->assertTrue($family->hasDiabeticMember());
    }
}
