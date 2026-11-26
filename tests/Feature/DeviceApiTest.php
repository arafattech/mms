<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab';

    private Family $family;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->member = Member::factory()->diabetic()->create(['family_id' => $this->family->id]);
        $this->device = Device::factory()
            ->forMember($this->member)
            ->withToken(self::TOKEN)
            ->create(['serial' => 'SMMS-0001']);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function sync(array $body = [], ?string $token = self::TOKEN): TestResponse
    {
        $headers = $token === null ? [] : ['X-Device-Token' => $token];

        return $this->postJson('/api/device/sync', $body + ['fw' => '2.1.0', 'schedule_version' => 0, 'events' => []], $headers);
    }

    private function makeSchedule(array $medicine = [], array $schedule = []): Schedule
    {
        $medicine = Medicine::factory()->create($medicine + ['member_id' => $this->member->id]);

        return Schedule::factory()->create($schedule + ['medicine_id' => $medicine->id, 'member_id' => $this->member->id]);
    }

    private function epoch(string $utc): int
    {
        return Carbon::parse($utc, 'UTC')->timestamp;
    }

    // ---- authentication -------------------------------------------------------------------

    public function test_missing_or_invalid_token_gets_401(): void
    {
        $this->sync([], null)->assertStatus(401)->assertExactJson(['error' => 'invalid_token']);
        $this->sync([], 'wrong-token')->assertStatus(401)->assertExactJson(['error' => 'invalid_token']);
    }

    public function test_inactive_family_gets_403(): void
    {
        $this->family->update(['active' => false]);

        $this->sync()->assertStatus(403)->assertExactJson(['error' => 'family_inactive']);
    }

    public function test_the_endpoint_is_throttled_to_60_requests_a_minute(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->sync()->assertOk();
        }

        $this->sync()->assertStatus(429);
    }

    public function test_validation_errors_are_json_even_without_an_accept_header(): void
    {
        $this->call('POST', '/api/device/sync', ['rssi' => 'strong'], [], [], [
            'HTTP_X_DEVICE_TOKEN' => self::TOKEN,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['rssi' => 'strong']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('rssi');
    }

    // ---- device row -----------------------------------------------------------------------

    public function test_sync_updates_the_device_row(): void
    {
        $this->sync([
            'fw' => '2.1.0',
            'mac' => 'A1B2C3D4E5F6',
            'rssi' => -61,
            'ip' => '192.168.0.50',
            'uptime' => 1234,
            'time_valid' => true,
            'device_time' => 1764000000,
            'temp_c' => 5.4,
            'temp_alarm' => true,
        ])->assertOk();

        $device = $this->device->fresh();

        $this->assertNotNull($device->last_seen_at);
        $this->assertTrue($device->isOnline());
        $this->assertSame('2.1.0', $device->fw_version);
        $this->assertSame('A1B2C3D4E5F6', $device->mac);
        $this->assertSame(-61, $device->last_rssi);
        $this->assertSame('192.168.0.50', $device->last_ip);
        $this->assertEquals(5.4, $device->last_temp_c);
        $this->assertTrue($device->temp_alarm);
        $this->assertTrue($device->time_valid);
    }

    public function test_optional_fields_left_out_keep_their_old_values_and_status_updates_do_not_bump_the_version(): void
    {
        $this->device->update(['last_temp_c' => 4.0, 'temp_alarm' => true]);
        $version = $this->device->fresh()->schedule_version;

        $this->sync(['schedule_version' => $version])->assertOk();

        $device = $this->device->fresh();
        $this->assertEquals(4.0, $device->last_temp_c);
        $this->assertTrue($device->temp_alarm);
        $this->assertSame($version, $device->schedule_version);
    }

    public function test_a_wrong_ip_value_falls_back_to_the_request_ip(): void
    {
        $this->sync(['ip' => 'not-an-ip'])->assertOk();

        $this->assertSame('127.0.0.1', $this->device->fresh()->last_ip);
    }

    // ---- response shape -------------------------------------------------------------------

    public function test_response_has_the_exact_contract_keys_and_config(): void
    {
        $this->device->update(['tz_offset_min' => 360, 'slot_count' => 4]);

        $response = $this->sync()->assertOk();

        $response->assertJsonStructure([
            'server_time',
            'config' => [
                'tz_offset_min', 'slot_count', 'snooze_minutes', 'missed_after_minutes',
                'sync_interval_sec', 'buzzer_enabled', 'temp_monitor', 'temp_min', 'temp_max',
            ],
            'schedule_version',
            'schedules',
            'commands',
            'accepted_uids',
        ]);

        $config = $response->json('config');
        $this->assertSame(4, $config['slot_count']);
        $this->assertSame(360, $config['tz_offset_min']);
        $this->assertSame(5, $config['snooze_minutes']);
        $this->assertSame(30, $config['missed_after_minutes']);
        $this->assertSame(60, $config['sync_interval_sec']);
        $this->assertTrue($config['buzzer_enabled']);
        $this->assertTrue($config['temp_monitor']);
        $this->assertSame(2.0, $config['temp_min']);
        $this->assertSame(30.0, $config['temp_max']);
        $this->assertEqualsWithDelta(now()->timestamp, $response->json('server_time'), 5);
    }

    public function test_config_follows_device_settings(): void
    {
        $this->device->update([
            'slot_count' => 6, 'snooze_minutes' => 10, 'buzzer_enabled' => false,
            'temp_monitor' => false, 'temp_min' => 3.5, 'temp_max' => 8.0,
        ]);

        $config = $this->sync()->assertOk()->json('config');

        $this->assertSame(6, $config['slot_count']);
        $this->assertSame(10, $config['snooze_minutes']);
        $this->assertFalse($config['buzzer_enabled']);
        $this->assertFalse($config['temp_monitor']);
        $this->assertSame(3.5, $config['temp_min']);
        $this->assertSame(8.0, $config['temp_max']);
    }

    // ---- schedules ------------------------------------------------------------------------

    public function test_schedules_are_returned_with_slot_when_the_version_differs(): void
    {
        $oral = $this->makeSchedule(
            ['name' => 'Metformin', 'kind' => 'oral', 'slot' => 1],
            ['time' => '08:00:00', 'dose_text' => '1 tablet', 'meal_relation' => 'after_meal', 'start_date' => '2026-11-01']
        );
        $insulin = $this->makeSchedule(
            ['name' => 'Insulin rapid', 'kind' => 'insulin', 'insulin_type' => 'rapid', 'slot' => 2],
            ['time' => '07:45:00', 'dose_text' => '8 units', 'insulin_units' => 8.0, 'meal_relation' => 'before_meal']
        );

        $version = $this->device->fresh()->schedule_version;

        $response = $this->sync(['schedule_version' => $version - 1])->assertOk();

        $this->assertSame($version, $response->json('schedule_version'));
        $response->assertJsonCount(2, 'schedules');

        // ordered by time: insulin 07:45 first
        $this->assertSame([
            'id' => $insulin->id, 'name' => 'Insulin rapid', 'dose' => '8 units', 'kind' => 'insulin',
            'units' => 8.0, 'meal' => 'before_meal', 'slot' => 2, 'time' => '07:45', 'days' => 127,
            'start' => '', 'end' => '',
        ], $response->json('schedules.0'));

        $this->assertSame([
            'id' => $oral->id, 'name' => 'Metformin', 'dose' => '1 tablet', 'kind' => 'oral',
            'units' => 0, 'meal' => 'after_meal', 'slot' => 1, 'time' => '08:00', 'days' => 127,
            'start' => '2026-11-01', 'end' => '',
        ], $response->json('schedules.1'));
    }

    public function test_schedules_are_omitted_when_the_version_is_equal(): void
    {
        $this->makeSchedule(['slot' => 1]);
        $version = $this->device->fresh()->schedule_version;

        $response = $this->sync(['schedule_version' => $version])->assertOk();

        $this->assertArrayNotHasKey('schedules', $response->json());
        $this->assertSame($version, $response->json('schedule_version'));
    }

    public function test_a_missing_schedule_version_always_gets_schedules(): void
    {
        $this->makeSchedule(['slot' => 1]);

        $response = $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->assertOk();

        $response->assertJsonCount(1, 'schedules');
    }

    public function test_editing_a_schedule_changes_the_version_the_box_sees(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);
        $version = $this->sync()->json('schedule_version');

        $schedule->update(['time' => '09:15:00']);

        $response = $this->sync(['schedule_version' => $version])->assertOk();

        $this->assertSame($version + 1, $response->json('schedule_version'));
        $this->assertSame('09:15', $response->json('schedules.0.time'));
    }

    public function test_only_enabled_schedules_of_active_medicines_are_sent(): void
    {
        $this->makeSchedule(['name' => 'Active', 'slot' => 1]);
        $this->makeSchedule(['name' => 'Disabled schedule', 'slot' => 2], ['enabled' => false]);
        $this->makeSchedule(['name' => 'Inactive medicine', 'slot' => 3, 'active' => false]);

        $schedules = $this->sync()->assertOk()->json('schedules');

        $this->assertCount(1, $schedules);
        $this->assertSame('Active', $schedules[0]['name']);
    }

    public function test_schedules_of_other_members_are_never_sent(): void
    {
        $other = Member::factory()->create(['family_id' => $this->family->id]);
        $medicine = Medicine::factory()->create(['member_id' => $other->id, 'slot' => 1]);
        Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $other->id]);

        $this->sync()->assertOk()->assertJsonCount(0, 'schedules');
    }

    public function test_box_without_a_member_gets_an_empty_schedule_list(): void
    {
        $this->member->delete();

        $response = $this->sync()->assertOk();

        $this->assertSame([], $response->json('schedules'));
    }

    public function test_name_and_dose_are_truncated_and_slot_is_zero_without_a_compartment(): void
    {
        $this->makeSchedule(
            ['name' => 'Extraordinarily long medicine name', 'slot' => null],
            ['dose_text' => 'two large tablets with plenty of water']
        );

        $schedule = $this->sync()->assertOk()->json('schedules.0');

        $this->assertSame(23, strlen($schedule['name']));
        $this->assertSame(substr('Extraordinarily long medicine name', 0, 23), $schedule['name']);
        $this->assertSame(19, strlen($schedule['dose']));
        $this->assertSame(0, $schedule['slot']);
    }

    public function test_truncation_never_splits_a_multibyte_character(): void
    {
        $this->makeSchedule(['name' => str_repeat('ঔষধ', 10), 'slot' => 1]);

        $name = $this->sync()->assertOk()->json('schedules.0.name');

        $this->assertLessThanOrEqual(23, strlen($name));
        $this->assertTrue(mb_check_encoding($name, 'UTF-8'));
    }

    public function test_at_most_40_schedules_are_sent(): void
    {
        $medicine = Medicine::factory()->create(['member_id' => $this->member->id, 'slot' => 1]);

        for ($i = 0; $i < 45; $i++) {
            Schedule::factory()->create([
                'medicine_id' => $medicine->id,
                'member_id' => $this->member->id,
                'time' => sprintf('%02d:%02d:00', intdiv($i, 4), ($i % 4) * 15),
            ]);
        }

        $this->sync()->assertOk()->assertJsonCount(40, 'schedules');
    }

    // ---- commands -------------------------------------------------------------------------

    public function test_test_command_is_returned_once_then_cleared(): void
    {
        $this->device->update(['pending_command' => 'test']);

        $this->assertSame(['test'], $this->sync()->assertOk()->json('commands'));
        $this->assertNull($this->device->fresh()->pending_command);

        $this->assertSame([], $this->sync()->assertOk()->json('commands'));
    }

    public function test_commands_is_an_empty_array_by_default(): void
    {
        $response = $this->sync()->assertOk();

        $this->assertSame([], $response->json('commands'));
        $this->assertStringContainsString('"commands":[]', $response->getContent());
    }

    // ---- events ---------------------------------------------------------------------------

    private function event(Schedule $schedule, string $type, array $overrides = []): array
    {
        return $overrides + [
            'uid' => 'E5F6-12',
            'schedule_id' => $schedule->id,
            'type' => $type,
            'scheduled_for' => $this->epoch('2026-11-25 02:00:00'),
            'occurred_at' => $this->epoch('2026-11-25 02:00:42'),
        ];
    }

    public function test_confirmed_event_updates_the_dose_log(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $response = $this->sync(['events' => [$this->event($schedule, 'confirmed')]])->assertOk();

        $this->assertSame(['E5F6-12'], $response->json('accepted_uids'));

        $log = DoseLog::query()->where('schedule_id', $schedule->id)->sole();
        $this->assertSame(DoseLog::STATUS_CONFIRMED, $log->status);
        $this->assertSame($this->member->id, $log->member_id);
        $this->assertTrue($log->scheduled_for->equalTo(Carbon::parse('2026-11-25 02:00:00', 'UTC')));
        $this->assertTrue($log->confirmed_at->equalTo(Carbon::parse('2026-11-25 02:00:42', 'UTC')));

        $stored = DeviceEvent::query()->sole();
        $this->assertSame($this->device->id, $stored->device_id);
        $this->assertSame('confirmed', $stored->type);
    }

    public function test_confirmed_event_updates_an_existing_pending_log(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);
        $log = DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse('2026-11-25 02:00:00', 'UTC'),
        ]);

        $this->sync(['events' => [$this->event($schedule, 'confirmed')]])->assertOk();

        $this->assertSame(1, DoseLog::query()->count());
        $this->assertSame(DoseLog::STATUS_CONFIRMED, $log->fresh()->status);
    }

    public function test_duplicate_event_uid_is_accepted_twice_but_stored_once(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);
        $events = [$this->event($schedule, 'snoozed')];

        $first = $this->sync(['events' => $events])->assertOk();
        $second = $this->sync(['events' => $events])->assertOk();

        $this->assertSame(['E5F6-12'], $first->json('accepted_uids'));
        $this->assertSame(['E5F6-12'], $second->json('accepted_uids'));
        $this->assertSame(1, DeviceEvent::query()->count());

        // a repeated event must not count a second snooze
        $this->assertSame(1, DoseLog::query()->sole()->snooze_count);
    }

    public function test_snoozed_events_count_up_and_set_status_snoozed(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $this->sync(['events' => [
            $this->event($schedule, 'snoozed', ['uid' => 'A-1']),
            $this->event($schedule, 'snoozed', ['uid' => 'A-2']),
        ]])->assertOk();

        $log = DoseLog::query()->sole();
        $this->assertSame(DoseLog::STATUS_SNOOZED, $log->status);
        $this->assertSame(2, $log->snooze_count);
    }

    public function test_snooze_after_confirm_keeps_confirmed(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $this->sync(['events' => [
            $this->event($schedule, 'confirmed', ['uid' => 'A-1']),
            $this->event($schedule, 'snoozed', ['uid' => 'A-2']),
        ]])->assertOk();

        $this->assertSame(DoseLog::STATUS_CONFIRMED, DoseLog::query()->sole()->status);
    }

    public function test_missed_event_sets_missed_but_never_overrides_confirmed(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $this->sync(['events' => [$this->event($schedule, 'missed', ['uid' => 'A-1'])]])->assertOk();
        $this->assertSame(DoseLog::STATUS_MISSED, DoseLog::query()->sole()->status);

        // later the box reports the real confirm (the server swept it as missed while offline)
        $this->sync(['events' => [$this->event($schedule, 'confirmed', ['uid' => 'A-2'])]])->assertOk();
        $this->assertSame(DoseLog::STATUS_CONFIRMED, DoseLog::query()->sole()->status);

        $this->sync(['events' => [$this->event($schedule, 'missed', ['uid' => 'A-3'])]])->assertOk();
        $this->assertSame(DoseLog::STATUS_CONFIRMED, DoseLog::query()->sole()->status);
    }

    public function test_snooze_does_not_reopen_a_missed_dose(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $this->sync(['events' => [
            $this->event($schedule, 'missed', ['uid' => 'A-1']),
            $this->event($schedule, 'snoozed', ['uid' => 'A-2']),
        ]])->assertOk();

        $this->assertSame(DoseLog::STATUS_MISSED, DoseLog::query()->sole()->status);
    }

    public function test_event_for_a_deleted_schedule_is_still_accepted(): void
    {
        $response = $this->sync(['events' => [[
            'uid' => 'GONE-1',
            'schedule_id' => 999999,
            'type' => 'confirmed',
            'scheduled_for' => $this->epoch('2026-11-25 02:00:00'),
            'occurred_at' => $this->epoch('2026-11-25 02:00:42'),
        ]]])->assertOk();

        $this->assertSame(['GONE-1'], $response->json('accepted_uids'));
        $this->assertSame(1, DeviceEvent::query()->count());
        $this->assertSame(0, DoseLog::query()->count());
    }

    public function test_a_box_cannot_change_dose_logs_of_another_member(): void
    {
        $other = Member::factory()->create(['family_id' => $this->family->id]);
        $medicine = Medicine::factory()->create(['member_id' => $other->id, 'slot' => 1]);
        $foreign = Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $other->id]);

        $response = $this->sync(['events' => [$this->event($foreign, 'confirmed')]])->assertOk();

        $this->assertSame(['E5F6-12'], $response->json('accepted_uids'));
        $this->assertSame(0, DoseLog::query()->count());
    }

    public function test_a_uid_that_belongs_to_another_box_is_accepted_but_ignored(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);
        DeviceEvent::factory()->create(['uid' => 'E5F6-12', 'device_id' => Device::factory()->create()->id]);

        $response = $this->sync(['events' => [$this->event($schedule, 'confirmed')]])->assertOk();

        $this->assertSame(['E5F6-12'], $response->json('accepted_uids'));
        $this->assertSame(0, DoseLog::query()->count());
    }

    public function test_seconds_in_scheduled_for_are_dropped_to_match_generated_dose_logs(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);
        $log = DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse('2026-11-25 02:00:00', 'UTC'),
        ]);

        $this->sync(['events' => [$this->event($schedule, 'confirmed', [
            'scheduled_for' => $this->epoch('2026-11-25 02:00:17'),
        ])]])->assertOk();

        $this->assertSame(1, DoseLog::query()->count());
        $this->assertSame(DoseLog::STATUS_CONFIRMED, $log->fresh()->status);
    }

    public function test_events_without_a_uid_are_skipped_and_unknown_types_are_acknowledged_only(): void
    {
        $schedule = $this->makeSchedule(['slot' => 1]);

        $response = $this->sync(['events' => [
            ['schedule_id' => $schedule->id, 'type' => 'confirmed'],
            ['uid' => 'ODD-1', 'schedule_id' => $schedule->id, 'type' => 'exploded'],
            $this->event($schedule, 'confirmed', ['uid' => 'OK-1']),
        ]])->assertOk();

        $this->assertSame(['ODD-1', 'OK-1'], $response->json('accepted_uids'));
        $this->assertSame(1, DeviceEvent::query()->count());
    }

    public function test_accepted_uids_is_an_empty_array_without_events(): void
    {
        $response = $this->sync()->assertOk();

        $this->assertSame([], $response->json('accepted_uids'));
        $this->assertStringContainsString('"accepted_uids":[]', $response->getContent());
    }

    public function test_the_exact_curl_example_from_the_readme_works(): void
    {
        $this->postJson('/api/device/sync', ['fw' => '2.1.0', 'schedule_version' => 0, 'events' => []], [
            'X-Device-Token' => self::TOKEN,
        ])->assertOk()->assertJsonPath('config.slot_count', 4);
    }
}
