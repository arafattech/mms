<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FamilyBoardTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-25 20:30 UTC = Thursday 26 Nov 02:30 in Dhaka (+06:00)
        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC'));

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function member(array $attributes = [], bool $withBox = true): Member
    {
        $member = Member::factory()->create($attributes + ['family_id' => $this->family->id]);

        if ($withBox) {
            Device::factory()->forMember($member)->online()->create(['time_valid' => true]);
        }

        return $member;
    }

    private function dose(Member $member, string $utc, array $medicine = [], array $schedule = [], string $status = 'pending'): DoseLog
    {
        $medicine = Medicine::factory()->create($medicine + ['member_id' => $member->id, 'slot' => 1]);
        $schedule = Schedule::factory()->create($schedule + ['medicine_id' => $medicine->id, 'member_id' => $member->id]);

        return DoseLog::factory()->create([
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse($utc, 'UTC'),
            'status' => $status,
        ]);
    }

    private function board()
    {
        // assertOk first: a crashed page (debug error page) must never satisfy an assertSee.
        return $this->actingAs($this->owner)->get('/dashboard')->assertOk();
    }

    // ---- cards ----------------------------------------------------------------------------

    public function test_board_shows_a_card_per_member_with_relation_type_and_colour(): void
    {
        $this->member(['name' => 'Rahima', 'relation' => 'mother', 'age' => 62, 'color' => '#e11d48']);
        $this->member(['name' => 'Karim', 'relation' => 'father', 'type' => 'diabetic', 'diabetes_type' => 'type2']);

        $this->board()
            ->assertOk()
            ->assertSee('Rahima')
            ->assertSee('Mother')
            ->assertSee('62 years')
            ->assertSee('background-color: #e11d48', false)
            ->assertSee('Karim')
            ->assertSee('Diabetic')
            ->assertSee('Thursday, 26 November');
    }

    public function test_board_shows_only_the_own_familys_members(): void
    {
        $this->member(['name' => 'Rahima']);
        $other = Family::factory()->create();
        Member::factory()->create(['family_id' => $other->id, 'name' => 'Stranger']);

        $this->board()->assertSee('Rahima')->assertDontSee('Stranger');
    }

    public function test_a_relative_login_sees_the_same_board(): void
    {
        $this->member(['name' => 'Rahima']);
        $relative = User::factory()->familyUser($this->family)->create();

        $this->actingAs($relative)->get('/dashboard')->assertOk()->assertSee('Rahima');
    }

    public function test_empty_family_gets_a_friendly_start(): void
    {
        $this->board()
            ->assertOk()
            ->assertSee('No family members yet')
            ->assertSee('Add the first member')
            ->assertSee(route('members.create'), false)
            ->assertDontSee('No problems right now');
    }

    public function test_member_without_a_box_says_so_and_offers_to_give_one(): void
    {
        $member = $this->member(['name' => 'Rahima'], withBox: false);

        $this->board()
            ->assertSee('No box yet')
            ->assertSee('Give a box')
            ->assertSee(route('members.edit', $member), false);
    }

    // ---- today's doses --------------------------------------------------------------------

    public function test_doses_are_sorted_by_local_time_and_show_slot_dose_and_progress(): void
    {
        $member = $this->member(['name' => 'Karim']);

        // 03:30 UTC = 09:30 local, 02:00 UTC = 08:00 local, 14:00 UTC = 20:00 local
        $this->dose($member, '2026-11-26 03:30:00', ['name' => 'Vitamin'], ['dose_text' => '2 capsules'], 'confirmed');
        $this->dose($member, '2026-11-26 02:00:00', ['name' => 'Metformin', 'strength' => '500 mg', 'slot' => 1], ['dose_text' => '1 tablet'], 'confirmed');
        $this->dose($member, '2026-11-26 14:00:00', ['name' => 'Insulin rapid', 'kind' => 'insulin', 'insulin_type' => 'rapid', 'slot' => 2], ['dose_text' => '8 units', 'meal_relation' => 'before_meal']);

        $this->board()
            ->assertSeeInOrder(['08:00', 'Metformin 500 mg', '09:30', 'Vitamin', '20:00', 'Insulin rapid'])
            ->assertSee('2/3 taken')
            ->assertSee('Slot 1')
            ->assertSee('Slot 2')
            ->assertSee('1 tablet')
            ->assertSee('8 units')
            ->assertSee('before meal')
            ->assertSee('Insulin');
    }

    public function test_today_means_the_local_day_of_the_box_not_the_utc_day(): void
    {
        $member = $this->member(['name' => 'Karim']);

        // Local day is 26 Nov (UTC 25 Nov 18:00 .. 26 Nov 18:00)
        $this->dose($member, '2026-11-25 19:00:00', ['name' => 'EarlyToday']);      // 26 Nov 01:00 local - today
        $this->dose($member, '2026-11-25 17:00:00', ['name' => 'YesterdayLate']);   // 25 Nov 23:00 local - yesterday
        $this->dose($member, '2026-11-26 17:30:00', ['name' => 'LateToday']);       // 26 Nov 23:30 local - today
        $this->dose($member, '2026-11-26 18:00:00', ['name' => 'TomorrowStart']);   // 27 Nov 00:00 local - tomorrow

        $this->board()
            ->assertSee('EarlyToday')
            ->assertSee('LateToday')
            ->assertDontSee('YesterdayLate')
            ->assertDontSee('TomorrowStart');
    }

    public function test_the_day_follows_each_boxs_own_timezone(): void
    {
        $member = $this->member(['name' => 'Karim'], withBox: false);
        Device::factory()->forMember($member)->online()->create(['tz_offset_min' => 0, 'time_valid' => true]);

        // UTC box: today is 25 Nov (00:00-24:00 UTC)
        $this->dose($member, '2026-11-25 08:00:00', ['name' => 'UtcToday']);
        $this->dose($member, '2026-11-26 02:00:00', ['name' => 'UtcTomorrow']);

        $this->board()->assertSee('UtcToday')->assertDontSee('UtcTomorrow')->assertSee('Wednesday, 25 November');
    }

    public function test_each_status_gets_its_own_plain_label(): void
    {
        $member = $this->member(['name' => 'Karim']);

        $this->dose($member, '2026-11-25 19:00:00', ['name' => 'MedA'], [], 'confirmed');
        $this->dose($member, '2026-11-25 19:10:00', ['name' => 'MedB'], [], 'missed');
        $this->dose($member, '2026-11-25 19:20:00', ['name' => 'MedC'], [], 'snoozed');
        $this->dose($member, '2026-11-25 20:00:00', ['name' => 'MedD']);              // pending, time has passed
        $this->dose($member, '2026-11-26 14:00:00', ['name' => 'MedE']);              // pending, in the future

        $this->board()
            ->assertSee('✔ Taken')
            ->assertSee('✖ Missed')
            ->assertSee('⏰ Snoozed')
            ->assertSee('🔔 Due now')
            ->assertSee('Waiting')
            ->assertSee('1/5 taken');
    }

    public function test_open_doses_of_a_disabled_schedule_or_medicine_are_hidden_but_taken_ones_stay(): void
    {
        $member = $this->member(['name' => 'Karim']);

        $this->dose($member, '2026-11-26 02:00:00', ['name' => 'StillOn']);
        $this->dose($member, '2026-11-26 03:00:00', ['name' => 'ScheduleOff'], ['enabled' => false]);
        $this->dose($member, '2026-11-26 04:00:00', ['name' => 'MedicineOff', 'active' => false]);
        $this->dose($member, '2026-11-25 19:00:00', ['name' => 'TakenThenDisabled', 'active' => false], [], 'confirmed');

        $this->board()
            ->assertSee('StillOn')
            ->assertDontSee('ScheduleOff')
            ->assertDontSee('MedicineOff')
            ->assertSee('TakenThenDisabled')
            ->assertSee('1/2 taken');
    }

    public function test_member_with_nothing_today_says_so(): void
    {
        $this->member(['name' => 'Karim']);

        $this->board()->assertSee('No medicine to take today.');
    }

    // ---- alerts ---------------------------------------------------------------------------

    public function test_no_alerts_shows_a_green_all_good_message(): void
    {
        $member = $this->member(['name' => 'Karim']);
        $this->dose($member, '2026-11-26 14:00:00');

        $this->board()->assertSee('No problems right now')->assertDontSee('is offline');
    }

    public function test_offline_box_raises_an_amber_alert_and_chip(): void
    {
        $member = $this->member(['name' => 'Karim'], withBox: false);
        Device::factory()->forMember($member)->create(['last_seen_at' => now()->subHours(2)]);

        $this->board()
            ->assertSee("Karim's box is offline")
            ->assertSee('last seen 2 hours ago')
            ->assertSee('Offline - last seen')
            ->assertDontSee('No problems right now');
    }

    public function test_a_box_that_never_connected_is_called_out(): void
    {
        $member = $this->member(['name' => 'Karim'], withBox: false);
        Device::factory()->forMember($member)->create();

        $this->board()->assertSee("Karim's box is offline (has not connected yet)")->assertSee('Never connected');
    }

    public function test_temperature_alarm_is_a_red_alert(): void
    {
        $member = $this->member(['name' => 'Karim'], withBox: false);
        Device::factory()->forMember($member)->online()->create(['temp_alarm' => true, 'last_temp_c' => 11.46]);

        $this->board()
            ->assertSee("Karim's box: storage temperature alarm (11.5 °C)")
            ->assertSee('Temperature alarm');
    }

    public function test_missed_doses_today_are_a_red_alert(): void
    {
        $member = $this->member(['name' => 'Karim']);
        $this->dose($member, '2026-11-25 19:00:00', [], [], 'missed');
        $this->dose($member, '2026-11-25 19:10:00', [], [], 'missed');

        $this->board()->assertSee('Karim missed 2 doses today.')->assertSee('2 missed');

        $single = $this->member(['name' => 'Rahima']);
        $this->dose($single, '2026-11-25 19:00:00', [], [], 'missed');
        $this->board()->assertSee('Rahima missed 1 dose today.');
    }

    public function test_out_of_range_glucose_in_the_last_day_is_an_alert(): void
    {
        $member = $this->member(['name' => 'Karim', 'type' => 'diabetic', 'diabetes_type' => 'type2', 'glucose_low' => 70, 'glucose_high' => 180]);

        GlucoseReading::factory()->create(['member_id' => $member->id, 'value_mgdl' => 240, 'measured_at' => now()->subHours(3)]);
        $this->board()->assertSee("Karim's last glucose was HIGH: 240 mg/dL.");

        GlucoseReading::factory()->create(['member_id' => $member->id, 'value_mgdl' => 55, 'measured_at' => now()->subHour()]);
        $this->board()->assertSee("Karim's last glucose was LOW: 55 mg/dL.")->assertDontSee('HIGH: 240');
    }

    public function test_in_range_or_old_glucose_is_not_an_alert(): void
    {
        $member = $this->member(['name' => 'Karim', 'type' => 'diabetic', 'diabetes_type' => 'type2']);

        GlucoseReading::factory()->create(['member_id' => $member->id, 'value_mgdl' => 120, 'measured_at' => now()->subHour()]);
        $this->board()->assertDontSee('last glucose was')->assertSee('No problems right now');

        GlucoseReading::query()->delete();
        GlucoseReading::factory()->create(['member_id' => $member->id, 'value_mgdl' => 300, 'measured_at' => now()->subHours(30)]);
        $this->board()->assertDontSee('last glucose was');
    }

    public function test_glucose_alerts_only_apply_to_diabetic_members(): void
    {
        $member = $this->member(['name' => 'Rahima']);
        GlucoseReading::factory()->create(['member_id' => $member->id, 'value_mgdl' => 300, 'measured_at' => now()->subHour()]);

        $this->board()->assertDontSee('last glucose was');
    }

    public function test_clock_not_set_is_shown_for_online_boxes(): void
    {
        $member = $this->member(['name' => 'Karim'], withBox: false);
        Device::factory()->forMember($member)->online()->create(['time_valid' => false]);

        $this->board()->assertSee('Clock not set');
    }

    public function test_red_alerts_come_before_amber_ones(): void
    {
        $offline = $this->member(['name' => 'Offliner'], withBox: false);
        Device::factory()->forMember($offline)->create(['last_seen_at' => now()->subDay()]);
        $missed = $this->member(['name' => 'Misser']);
        $this->dose($missed, '2026-11-25 19:00:00', [], [], 'missed');

        $this->board()->assertSeeInOrder(['Misser missed 1 dose today.', "Offliner's box is offline"]);
    }

    public function test_the_add_medicine_button_waits_for_the_wizard_route(): void
    {
        $this->member(['name' => 'Karim']);

        // Phase 7 adds medicines.create; until then the board must not show a dead button.
        $response = $this->board()->assertOk();
        if (Route::has('medicines.create')) {
            $response->assertSee('Add medicine');
        } else {
            $response->assertDontSee('Add medicine');
        }
    }

    public function test_the_board_reloads_itself_every_minute(): void
    {
        $this->board()->assertSee('location.reload()', false)->assertSee('60000', false);
    }
}
