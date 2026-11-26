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
use App\Services\GlucoseStats;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiabetesTest extends TestCase
{
    use RefreshDatabase;

    private const DISCLAIMER = "SmartMMS is a reminder and logging tool. It does not calculate or recommend insulin doses and is not a medical device. Follow your doctor's prescription.";

    private Family $family;

    private User $owner;

    private User $relative;

    private Member $karim;

    private Device $box;

    protected function setUp(): void
    {
        parent::setUp();

        // Thu 26 Nov 02:30 in Dhaka
        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC'));

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->relative = User::factory()->familyUser($this->family)->create();
        $this->karim = Member::factory()->diabetic('type2')->create([
            'family_id' => $this->family->id, 'name' => 'Karim', 'glucose_low' => 70, 'glucose_high' => 180,
        ]);
        $this->box = Device::factory()->forMember($this->karim)->online()->create([
            'slot_count' => 4, 'last_temp_c' => 5.2, 'temp_min' => 2.0, 'temp_max' => 8.0, 'time_valid' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function reading(int $value, string $when = '-1 hour', array $attributes = []): GlucoseReading
    {
        return GlucoseReading::factory()->create($attributes + [
            'member_id' => $this->karim->id,
            'value_mgdl' => $value,
            'measured_at' => Carbon::parse($when),
            'context' => 'random',
        ]);
    }

    private function dose(Medicine $medicine, string $localTime, string $status = 'pending', array $schedule = []): DoseLog
    {
        $row = Schedule::factory()->at($localTime)->create($schedule + ['medicine_id' => $medicine->id, 'member_id' => $medicine->member_id]);

        return DoseLog::factory()->create([
            'schedule_id' => $row->id,
            'scheduled_for' => Carbon::parse('2026-11-26 '.$localTime.':00', '+06:00')->utc(),
            'status' => $status,
        ]);
    }

    // ---- who can open it ------------------------------------------------------------------

    public function test_the_menu_group_shows_only_for_a_family_with_a_diabetic_member(): void
    {
        $this->actingAs($this->owner)->get('/dashboard')->assertSee('Diabetes care')->assertSee(route('diabetes.index'), false);

        $plain = User::factory()->owner(Family::factory()->create())->create();
        $this->actingAs($plain)->get('/dashboard')->assertOk()->assertDontSee('Diabetes care');

        $this->actingAs($this->relative)->get('/dashboard')->assertSee('Diabetes care');
    }

    public function test_one_diabetic_member_opens_straight_away_and_several_get_a_picker(): void
    {
        $this->actingAs($this->owner)->get('/diabetes')->assertRedirect("/diabetes/{$this->karim->id}");

        $second = Member::factory()->diabetic('type1')->create(['family_id' => $this->family->id, 'name' => 'Rahima']);
        $this->reading(250);

        $this->get('/diabetes')
            ->assertOk()
            ->assertSee('Karim')
            ->assertSee('Rahima')
            ->assertSee('Type 2 diabetes')
            ->assertSee('Type 1 diabetes')
            ->assertSee('250')
            ->assertSee('⬆ High')
            ->assertSee('No reading yet');
        $this->assertNotNull($second);
    }

    public function test_the_picker_for_a_family_without_diabetic_members_explains_what_to_do(): void
    {
        $plain = User::factory()->owner(Family::factory()->create())->create();

        $this->actingAs($plain)->get('/diabetes')->assertOk()->assertSee('No diabetic member')->assertSee('Diabetic member');
    }

    public function test_only_diabetic_members_of_your_own_family_can_be_opened(): void
    {
        $general = Member::factory()->create(['family_id' => $this->family->id]);
        $stranger = Member::factory()->diabetic()->create(['family_id' => Family::factory()->create()->id]);
        $this->actingAs($this->owner);

        foreach ([$general] as $member) {
            $this->get("/diabetes/{$member->id}")->assertNotFound();
            $this->get("/diabetes/{$member->id}/glucose")->assertNotFound();
            $this->get("/diabetes/{$member->id}/insulin")->assertNotFound();
            $this->post("/diabetes/{$member->id}/glucose", $this->payload())->assertNotFound();
        }

        $this->get("/diabetes/{$stranger->id}")->assertForbidden();
        $this->get("/diabetes/{$stranger->id}/glucose")->assertForbidden();
        $this->get("/diabetes/{$stranger->id}/insulin")->assertForbidden();
        $this->get("/diabetes/{$stranger->id}/glucose/export")->assertForbidden();
        $this->post("/diabetes/{$stranger->id}/glucose", $this->payload())->assertForbidden();

        $this->assertSame(0, GlucoseReading::query()->count());
    }

    public function test_guests_and_the_company_cannot_open_the_diabetes_pages(): void
    {
        $this->get('/diabetes')->assertRedirect('/login');
        $this->get("/diabetes/{$this->karim->id}")->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/diabetes')->assertForbidden();
        $this->get("/diabetes/{$this->karim->id}/glucose")->assertForbidden();
    }

    public function test_every_diabetes_page_carries_the_disclaimer(): void
    {
        $reading = $this->reading(120);
        $second = Member::factory()->diabetic()->create(['family_id' => $this->family->id]);
        $this->actingAs($this->owner);

        foreach (['/diabetes', "/diabetes/{$this->karim->id}", "/diabetes/{$this->karim->id}/glucose", "/diabetes/{$this->karim->id}/insulin", "/glucose/{$reading->id}/edit"] as $url) {
            $this->get($url)->assertOk()->assertSee(self::DISCLAIMER, false);
        }
        $this->assertNotNull($second);
    }

    // ---- overview -------------------------------------------------------------------------

    public function test_the_overview_shows_the_latest_reading_against_the_targets(): void
    {
        $this->reading(130, '-5 hours');
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")
            ->assertOk()->assertSee('130')->assertSee('✔ In range')->assertSee('Target range: 70 to 180 mg/dL');

        $this->reading(55, '-1 hour');
        $this->get("/diabetes/{$this->karim->id}")->assertSee('55')->assertSee('⬇ Low')->assertDontSee('✔ In range');

        $this->reading(260, '-10 minutes');
        $this->get("/diabetes/{$this->karim->id}")->assertSee('260')->assertSee('⬆ High');
    }

    public function test_a_member_without_readings_is_invited_to_add_one(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")->assertSee('No reading yet. Add the first one below.');
    }

    public function test_the_seven_day_average_and_time_in_range_match_a_hand_calculation(): void
    {
        foreach ([60, 100, 120, 200, 250] as $i => $value) {
            $this->reading($value, '-'.($i + 1).' days');
        }
        $this->reading(400, '-8 days');   // outside the 7 days
        $this->reading(40, '-9 days');

        $summary = app(GlucoseStats::class)->summary($this->karim, now()->subDays(7));

        // 60, 100, 120, 200, 250: average 146, in range 100 and 120 = 2 of 5 = 40 %
        $this->assertSame(5, $summary['count']);
        $this->assertSame(146, $summary['average']);
        $this->assertSame(60, $summary['lowest']);
        $this->assertSame(250, $summary['highest']);
        $this->assertSame(1, $summary['low']);
        $this->assertSame(2, $summary['high']);
        $this->assertSame(2, $summary['in_range']);
        $this->assertSame(40, $summary['in_range_percent']);

        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")->assertSee('146')->assertSee('40%')->assertSee('7-day average');
    }

    public function test_the_range_limits_belong_to_the_member_and_are_inclusive(): void
    {
        $this->karim->update(['glucose_low' => 90, 'glucose_high' => 140]);
        foreach ([89, 90, 140, 141] as $value) {
            $this->reading($value);
        }

        $summary = app(GlucoseStats::class)->summary($this->karim->fresh(), now()->subDay());

        $this->assertSame(1, $summary['low']);
        $this->assertSame(1, $summary['high']);
        $this->assertSame(2, $summary['in_range']);
        $this->assertSame(50, $summary['in_range_percent']);
    }

    public function test_an_empty_window_has_no_numbers_instead_of_zeros(): void
    {
        $summary = app(GlucoseStats::class)->summary($this->karim, now()->subDays(7));

        $this->assertSame(0, $summary['count']);
        $this->assertNull($summary['average']);
        $this->assertNull($summary['in_range_percent']);
        $this->assertNull($summary['lowest']);
    }

    public function test_other_members_readings_never_count(): void
    {
        $other = Member::factory()->diabetic()->create(['family_id' => $this->family->id]);
        GlucoseReading::factory()->create(['member_id' => $other->id, 'value_mgdl' => 400, 'measured_at' => now()->subHour()]);
        $this->reading(100);

        $summary = app(GlucoseStats::class)->summary($this->karim, now()->subDays(7));

        $this->assertSame(1, $summary['count']);
        $this->assertSame(100, $summary['average']);
    }

    public function test_todays_doses_are_split_into_insulin_and_tablets_with_their_details(): void
    {
        $rapid = Medicine::factory()->insulin('rapid')->create(['member_id' => $this->karim->id, 'name' => 'Insulin rapid', 'slot' => 2]);
        $long = Medicine::factory()->insulin('long')->create(['member_id' => $this->karim->id, 'name' => 'Insulin long', 'slot' => 3]);
        $tablet = Medicine::factory()->create(['member_id' => $this->karim->id, 'name' => 'Metformin', 'strength' => '500 mg', 'slot' => 1]);

        $this->dose($rapid, '07:45', 'confirmed', ['insulin_units' => 8.0, 'dose_text' => '8 units', 'meal_relation' => 'before_meal']);
        $this->dose($long, '22:00', 'pending', ['insulin_units' => 20.0, 'dose_text' => '20 units']);
        $this->dose($tablet, '08:00', 'missed', ['dose_text' => '1 tablet', 'meal_relation' => 'after_meal']);

        $page = $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")->assertOk();

        $page->assertSee('💉 Insulin')
            ->assertSee('💊 Tablets and other')
            ->assertSee('Insulin rapid')
            ->assertSee('8 units')
            ->assertSee('20 units')
            ->assertSee('rapid')
            ->assertSee('long')
            ->assertSee('before meal')
            ->assertSee('after meal')
            ->assertSee('Slot 2')
            ->assertSee('Slot 3')
            ->assertSee('Metformin 500 mg')
            ->assertSee('1 tablet')
            ->assertSee('✔ Taken')
            ->assertSee('Waiting')
            ->assertSee('✖ Missed');

        // each column holds the right doses
        $html = $page->getContent();
        $insulinColumn = substr($html, strpos($html, '💉 Insulin'), strpos($html, '💊 Tablets and other') - strpos($html, '💉 Insulin'));
        $this->assertStringContainsString('Insulin long', $insulinColumn);
        $this->assertStringNotContainsString('Metformin', $insulinColumn);
        $tabletColumn = substr($html, strpos($html, '💊 Tablets and other'));
        $this->assertStringContainsString('Metformin', $tabletColumn);
    }

    public function test_empty_columns_say_so(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")
            ->assertSee('No insulin today.')
            ->assertSee('No tablets or other medicine today.');
    }

    // ---- insulin storage ------------------------------------------------------------------

    public function test_the_storage_panel_shows_temperature_limits_and_the_helper_text(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")
            ->assertSee('Insulin storage')
            ->assertSee('5.2 °C')
            ->assertSee('In range')
            ->assertSee('2.0 to 8.0 °C')
            ->assertSee('Check your insulin label. Unopened insulin is usually kept in a fridge (2-8 C); in-use insulin is usually at room temperature. Adjust the limits in box settings.')
            ->assertSee(route('boxes.edit', $this->box), false);
    }

    public function test_the_storage_panel_shows_each_state(): void
    {
        $this->box->update(['last_temp_c' => 12.0]);
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/insulin")->assertSee('12.0 °C')->assertSee('Out of range');

        $this->box->update(['temp_alarm' => true]);
        $this->get("/diabetes/{$this->karim->id}/insulin")->assertSee('Alarm');

        $this->box->update(['temp_alarm' => false, 'temp_monitor' => false]);
        $this->get("/diabetes/{$this->karim->id}/insulin")->assertSee('Not watched')->assertSee('The temperature watch is switched off');
    }

    public function test_without_a_box_the_panel_asks_for_one(): void
    {
        $this->box->update(['member_id' => null]);

        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")->assertSee('has no box yet')->assertSee('Check your insulin label.');
    }

    // ---- insulin schedule -----------------------------------------------------------------

    public function test_the_insulin_page_lists_only_insulin_with_units_and_days(): void
    {
        $rapid = Medicine::factory()->insulin('rapid')->create(['member_id' => $this->karim->id, 'name' => 'Insulin rapid', 'slot' => 2]);
        Schedule::factory()->at('07:45')->insulin(8)->create(['medicine_id' => $rapid->id, 'member_id' => $this->karim->id, 'meal_relation' => 'before_meal', 'days_mask' => Schedule::maskFromDays([1, 3])]);
        Schedule::factory()->at('19:30')->insulin(7.5)->create(['medicine_id' => $rapid->id, 'member_id' => $this->karim->id, 'enabled' => false]);
        $off = Medicine::factory()->insulin('long')->create(['member_id' => $this->karim->id, 'name' => 'Old long', 'slot' => 3, 'active' => false]);
        Medicine::factory()->create(['member_id' => $this->karim->id, 'name' => 'Metformin']);

        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/insulin")
            ->assertOk()
            ->assertSee('Insulin rapid')
            ->assertSee('07:45')
            ->assertSee('8 units')
            ->assertSee('7.5 units')
            ->assertSee('Mon, Wed')
            ->assertSee('before meal')
            ->assertSee('rapid acting')
            ->assertSee('Slot 2')
            ->assertSee('Old long')
            ->assertSee('Switched off')
            ->assertSee('off')
            ->assertDontSee('Metformin');
        $this->assertNotNull($off);
    }

    public function test_an_empty_insulin_page_offers_to_add_insulin(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/insulin")
            ->assertSee('No insulin yet')
            ->assertSee(route('medicines.create', ['member' => $this->karim->id]), false);
    }

    // ---- adding readings ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + ['value_mgdl' => 126, 'context' => 'fasting', 'measured_at' => '2026-11-25T14:30', 'note' => 'Before breakfast'];
    }

    public function test_the_form_defaults_to_now_in_the_members_timezone(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose")
            ->assertOk()
            ->assertSee('value="2026-11-26T02:30"', false)
            ->assertSee('Fasting')->assertSee('Before a meal')->assertSee('After a meal')->assertSee('Bedtime')->assertSee('Any other time');
    }

    public function test_a_reading_is_saved_in_utc_from_the_local_time_the_user_typed(): void
    {
        $this->actingAs($this->relative)->post("/diabetes/{$this->karim->id}/glucose", $this->payload())
            ->assertRedirect("/diabetes/{$this->karim->id}/glucose")
            ->assertSessionHas('success', 'Saved: 126 mg/dL (In range).')
            ->assertSessionMissing('warning');

        $reading = GlucoseReading::query()->sole();
        $this->assertSame($this->karim->id, $reading->member_id);
        $this->assertSame(126, $reading->value_mgdl);
        $this->assertSame('fasting', $reading->context);
        $this->assertSame('Before breakfast', $reading->note);
        $this->assertSame($this->relative->id, $reading->entered_by);
        $this->assertSame('2026-11-25 08:30:00', $reading->measured_at->utc()->format('Y-m-d H:i:s'), '14:30 in Dhaka is 08:30 UTC');
    }

    public function test_the_result_word_follows_the_members_targets(): void
    {
        $this->actingAs($this->owner)->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 65]))->assertSessionHas('success', 'Saved: 65 mg/dL (Low).');
        $this->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 210]))->assertSessionHas('success', 'Saved: 210 mg/dL (High).');
    }

    public function test_extreme_numbers_get_a_calm_safety_note_without_dose_advice(): void
    {
        $this->actingAs($this->owner)->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 45]))
            ->assertSessionHas('warning', 'This number is far outside the usual range. If the person feels unwell, call their doctor or the emergency number.');
        $this->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 450]))->assertSessionHas('warning');
        $this->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 54]))->assertSessionMissing('warning');
        $this->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 400]))->assertSessionMissing('warning');
    }

    public function test_the_form_validates_with_friendly_messages(): void
    {
        $url = "/diabetes/{$this->karim->id}/glucose";

        $this->actingAs($this->owner)->post($url, [])->assertSessionHasErrors([
            'value_mgdl' => 'Please type the glucose number from the meter.',
            'context' => 'Please choose when it was measured.',
            'measured_at' => 'Please choose the date and time.',
        ]);
        $this->post($url, $this->payload(['value_mgdl' => 5]))->assertSessionHasErrors(['value_mgdl' => 'Please check the number. A glucose reading is usually between 20 and 600 mg/dL.']);
        $this->post($url, $this->payload(['value_mgdl' => 900]))->assertSessionHasErrors('value_mgdl');
        $this->post($url, $this->payload(['value_mgdl' => 12.5]))->assertSessionHasErrors(['value_mgdl' => 'Please type the number without a decimal point, for example 126.']);
        $this->post($url, $this->payload(['value_mgdl' => 'high']))->assertSessionHasErrors('value_mgdl');
        $this->post($url, $this->payload(['context' => 'whenever']))->assertSessionHasErrors('context');
        $this->post($url, $this->payload(['measured_at' => 'yesterday']))->assertSessionHasErrors(['measured_at' => 'Please choose the date and time again.']);
        $this->post($url, $this->payload(['measured_at' => '2026-11-26T09:00']))->assertSessionHasErrors(['measured_at' => 'The time cannot be in the future.']);
        $this->post($url, $this->payload(['note' => str_repeat('x', 300)]))->assertSessionHasErrors('note');

        $this->assertSame(0, GlucoseReading::query()->count());
    }

    public function test_a_time_a_few_minutes_ahead_is_accepted_for_clock_differences(): void
    {
        $this->actingAs($this->owner)->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['measured_at' => '2026-11-26T02:34']))->assertSessionHasNoErrors();
    }

    public function test_the_overview_form_also_saves(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}")->assertSee(route('diabetes.glucose.store', $this->karim), false);
        $this->post("/diabetes/{$this->karim->id}/glucose", $this->payload(['value_mgdl' => 99]))->assertSessionHas('success');
    }

    // ---- change and delete ----------------------------------------------------------------

    public function test_editing_a_reading_shows_the_local_time_and_saves_changes(): void
    {
        $reading = $this->reading(150, '2026-11-25 08:30:00', ['context' => 'after_meal', 'note' => 'old']);

        $this->actingAs($this->relative)->get("/glucose/{$reading->id}/edit")
            ->assertOk()->assertSee('value="150"', false)->assertSee('value="2026-11-25T14:30"', false)->assertSee('value="old"', false);

        $this->put("/glucose/{$reading->id}", $this->payload(['value_mgdl' => 155, 'context' => 'bedtime', 'measured_at' => '2026-11-25T22:00', 'note' => '']))
            ->assertRedirect("/diabetes/{$this->karim->id}/glucose")->assertSessionHas('success', 'The reading was saved.');

        $reading->refresh();
        $this->assertSame(155, $reading->value_mgdl);
        $this->assertSame('bedtime', $reading->context);
        $this->assertNull($reading->note);
        $this->assertSame('2026-11-25 16:00:00', $reading->measured_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_editing_validates_too(): void
    {
        $reading = $this->reading(150);

        $this->actingAs($this->owner)->put("/glucose/{$reading->id}", $this->payload(['value_mgdl' => 1]))->assertSessionHasErrors('value_mgdl');
        $this->assertSame(150, $reading->fresh()->value_mgdl);
    }

    public function test_deleting_a_reading(): void
    {
        $reading = $this->reading(150);

        $this->actingAs($this->relative)->delete("/glucose/{$reading->id}")
            ->assertRedirect("/diabetes/{$this->karim->id}/glucose")->assertSessionHas('success', 'The reading was deleted.');

        $this->assertNull(GlucoseReading::query()->find($reading->id));
    }

    public function test_another_familys_reading_gives_a_403_and_stays_untouched(): void
    {
        $stranger = Member::factory()->diabetic()->create(['family_id' => Family::factory()->create()->id]);
        $foreign = GlucoseReading::factory()->create(['member_id' => $stranger->id, 'value_mgdl' => 111, 'measured_at' => now()->subHour()]);
        $this->actingAs($this->owner);

        $this->get("/glucose/{$foreign->id}/edit")->assertForbidden();
        $this->put("/glucose/{$foreign->id}", $this->payload())->assertForbidden();
        $this->delete("/glucose/{$foreign->id}")->assertForbidden();

        $this->assertSame(111, $foreign->fresh()->value_mgdl);
    }

    // ---- the log, the chart and the window -----------------------------------------------

    public function test_the_log_shows_local_times_results_context_notes_and_who_entered_them(): void
    {
        $this->reading(250, '2026-11-25 08:30:00', ['context' => 'after_meal', 'note' => 'big lunch', 'entered_by' => $this->relative->id]);
        $this->reading(65, '2026-11-24 16:00:00', ['context' => 'bedtime', 'entered_by' => null]);

        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose")
            ->assertSee('14:30')->assertSee('Wed, 25 Nov 2026')
            ->assertSee('250')->assertSee('⬆ High')->assertSee('After a meal')->assertSee('big lunch')->assertSee('by '.$this->relative->name)
            ->assertSee('65')->assertSee('⬇ Low')->assertSee('Bedtime')
            ->assertSeeInOrder(['250', '65']);
    }

    public function test_the_window_buttons_choose_seven_fourteen_or_thirty_days(): void
    {
        $this->reading(111, '-2 days');
        $this->reading(222, '-10 days');
        $this->reading(133, '-20 days');
        $this->reading(144, '-45 days');
        $url = "/diabetes/{$this->karim->id}/glucose";

        $seven = $this->actingAs($this->owner)->get($url)->assertSee('111')->assertDontSee('222')->assertSee('7 days')->assertSee('14 days')->assertSee('30 days');
        $this->assertSame(1, $seven->viewData('summary')['count']);

        $this->assertSame(2, $this->get($url.'?days=14')->viewData('summary')['count']);
        $this->assertSame(3, $this->get($url.'?days=30')->viewData('summary')['count']);
        $this->assertSame(1, $this->get($url.'?days=999')->viewData('summary')['count'], 'an unknown window falls back to 7 days');
        $this->get($url.'?days=30')->assertSee('133')->assertDontSee('144');
    }

    public function test_the_summary_on_the_log_page_follows_the_window(): void
    {
        $this->reading(100, '-1 day');
        $this->reading(200, '-2 days');

        $page = $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose");

        $summary = $page->viewData('summary');
        $this->assertSame(150, $summary['average']);
        $this->assertSame(50, $summary['in_range_percent']);
        $page->assertSee('lowest 100 · highest 200');
    }

    public function test_the_chart_gets_local_times_the_target_band_and_the_chart_library(): void
    {
        $this->reading(120, '2026-11-25 08:30:00');
        $this->reading(210, '2026-11-25 14:00:00', ['context' => 'after_meal']);

        $page = $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose?days=14")
            ->assertOk()
            ->assertSee('id="glucoseChart"', false)
            ->assertSee('cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js', false)
            ->assertSee('The green band is the target range (70 to 180 mg/dL).')
            ->assertSee("fill: '-1'", false);

        $chart = $page->viewData('chart');
        $this->assertSame(70, $chart['low']);
        $this->assertSame(180, $chart['high']);
        $this->assertCount(2, $chart['points']);
        $this->assertSame((Carbon::parse('2026-11-25 08:30:00', 'UTC')->timestamp + 360 * 60) * 1000, $chart['points'][0]['x'], 'times are shifted to local (UTC+06:00)');
        $this->assertSame(['in_range', 'high'], array_column($chart['points'], 'level'));
        $this->assertSame('After a meal', $chart['points'][1]['context']);
        $this->assertSame((now()->subDays(14)->timestamp + 360 * 60) * 1000, $chart['from']);
    }

    public function test_without_readings_there_is_a_message_instead_of_a_chart(): void
    {
        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose")
            ->assertSee('No readings in the last 7 days.')
            ->assertSee('No readings in this time.')
            ->assertDontSee('id="glucoseChart"', false)
            ->assertDontSee('chart.umd.min.js', false);
    }

    public function test_the_log_is_paginated_by_twenty(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $this->reading(100 + $i, '-'.($i * 10 + 1).' minutes');
        }

        $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose?days=7")->assertSee('page=2', false);
        $this->assertCount(20, $this->get("/diabetes/{$this->karim->id}/glucose?days=7")->viewData('readings')->items());
        $this->assertCount(3, $this->get("/diabetes/{$this->karim->id}/glucose?days=7&page=2")->viewData('readings')->items());
    }

    public function test_readings_in_the_future_do_not_show_up_in_the_latest(): void
    {
        $this->reading(130, '-1 hour');
        GlucoseReading::factory()->create(['member_id' => $this->karim->id, 'value_mgdl' => 500, 'measured_at' => now()->addDay()]);

        $this->assertSame(130, app(GlucoseStats::class)->latest($this->karim)->value_mgdl);
    }

    // ---- CSV ------------------------------------------------------------------------------

    public function test_the_csv_has_the_readings_of_the_window_in_local_time(): void
    {
        $this->reading(250, '2026-11-25 08:30:00', ['context' => 'after_meal', 'note' => 'big lunch', 'entered_by' => $this->relative->id]);
        $this->reading(65, '2026-11-24 16:00:00', ['context' => 'bedtime', 'entered_by' => null]);
        $this->reading(120, '-20 days');

        $response = $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose/export?days=7")->assertOk();
        $content = $response->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", str_replace("\r", '', preg_replace('/^\xEF\xBB\xBF/', '', $content)))));

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('smartmms-glucose-Karim-last-7-days.csv', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertSame(['Date', 'Time', 'Glucose (mg/dL)', 'Result', 'When measured', 'Note', 'Entered by'], $rows[0]);
        $this->assertCount(3, $rows, 'header + the two readings of the last 7 days');
        $this->assertSame(['2026-11-25', '14:30', '250', 'High', 'After a meal', 'big lunch', $this->relative->name], $rows[1]);
        $this->assertSame(['2026-11-24', '22:00', '65', 'Low', 'Bedtime', '', ''], $rows[2]);

        $longer = $this->get("/diabetes/{$this->karim->id}/glucose/export?days=30")->streamedContent();
        $this->assertSame(4, substr_count(trim($longer), "\n") + 1);
    }

    public function test_spreadsheet_formulas_in_notes_are_made_harmless(): void
    {
        $this->reading(120, '-1 hour', ['note' => '=SUM(A1:A9)']);

        $csv = $this->actingAs($this->owner)->get("/diabetes/{$this->karim->id}/glucose/export")->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A9)", $csv);
        $this->assertStringNotContainsString(',=SUM(A1:A9)', $csv);
    }
}
