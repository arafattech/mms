<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use App\Services\MedicineService;
use App\Support\ScheduleSummary;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MedicineWizardTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'WIZARD_TEST_TOKEN_0123456789_abcdefghijklmn';

    private Family $family;

    private User $owner;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-25 20:30 UTC = Thursday 26 Nov 02:30 in Dhaka
        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC'));

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahim']);
        $this->device = Device::factory()->forMember($this->member)->withToken(self::TOKEN)->create(['slot_count' => 4]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'member_id' => $this->member->id,
            'name' => 'Metformin',
            'strength' => '500 mg',
            'kind' => 'oral',
            'slot' => 2,
            'times' => ['20:00', '08:00'],
            'days' => [0, 1, 2, 3, 4, 5, 6],
            'dose_text' => '1 tablet',
            'meal_relation' => 'after_meal',
        ];
    }

    private function save(array $overrides = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->owner)->post('/medicines', $this->payload($overrides));
    }

    // ---- the page -------------------------------------------------------------------------

    public function test_the_wizard_shows_members_steps_and_the_compartment_picture(): void
    {
        Medicine::factory()->create(['member_id' => $this->member->id, 'name' => 'Losartan', 'slot' => 3]);
        Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);

        $this->actingAs($this->owner)->get('/medicines/create')
            ->assertOk()
            ->assertSee('data-wizard', false)
            ->assertSee('Rahim')
            ->assertSee('Rahima')
            ->assertSee('1. Who is this medicine for?')
            ->assertSee('3. Which compartment of the box?')
            ->assertSee('No compartment')
            ->assertSee('Losartan')                 // a taken compartment shows who holds it
            ->assertSee('data-taken', false)
            ->assertSee('Morning 08:00')
            ->assertSee('Night 22:00')
            ->assertSee('Every day')
            ->assertSee('does not calculate or recommend insulin doses');
    }

    public function test_a_single_member_is_chosen_for_you_and_a_query_picks_one(): void
    {
        $this->actingAs($this->owner)->get('/medicines/create')
            ->assertSee('value="'.$this->member->id.'" class="peer sr-only"', false)
            ->assertSee('checked', false);

        $second = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);

        $html = $this->get('/medicines/create?member='.$second->id)->getContent();
        $this->assertMatchesRegularExpression('/value="'.$second->id.'"[^>]*checked/s', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$this->member->id.'"[^>]*data-has-box="1"\s*checked/s', $html);
    }

    public function test_the_wizard_sends_a_family_without_members_to_add_one_first(): void
    {
        $empty = User::factory()->owner(Family::factory()->create())->create();

        $this->actingAs($empty)->get('/medicines/create')->assertRedirect('/members/create')->assertSessionHas('warning');
        $this->get('/medicines')->assertRedirect('/members/create');
    }

    public function test_the_wizard_menu_item_and_board_button_appear(): void
    {
        $this->actingAs($this->owner)->get('/dashboard')
            ->assertSee(route('medicines.create'), false)
            ->assertSee('Add medicine')
            ->assertSee(route('medicines.index'), false);
    }

    public function test_after_errors_every_step_is_shown_at_once(): void
    {
        $this->from('/medicines/create')->save(['name' => ''])->assertRedirect('/medicines/create');

        $this->get('/medicines/create')
            ->assertSee('data-wizard-off', false)
            ->assertSee('Please type the name of the medicine.')
            ->assertSee('Save medicine');
    }

    // ---- creating -------------------------------------------------------------------------

    public function test_one_submit_creates_the_medicine_and_one_schedule_per_time(): void
    {
        $this->save()
            ->assertRedirect('/medicines?member='.$this->member->id)
            ->assertSessionHas('success', "Rahim's box will beep at 08:00 and 20:00 and light compartment 2.");

        $medicine = Medicine::query()->sole();
        $this->assertSame($this->member->id, $medicine->member_id);
        $this->assertSame('Metformin', $medicine->name);
        $this->assertSame('500 mg', $medicine->strength);
        $this->assertSame('oral', $medicine->kind);
        $this->assertNull($medicine->insulin_type);
        $this->assertSame(2, $medicine->slot);
        $this->assertTrue($medicine->active);

        $schedules = Schedule::query()->orderBy('time')->get();
        $this->assertCount(2, $schedules);
        $this->assertSame(['08:00', '20:00'], $schedules->map->timeHm()->all());
        foreach ($schedules as $schedule) {
            $this->assertSame($this->member->id, $schedule->member_id);
            $this->assertSame($medicine->id, $schedule->medicine_id);
            $this->assertSame(127, $schedule->days_mask);
            $this->assertSame('1 tablet', $schedule->dose_text);
            $this->assertSame('after_meal', $schedule->meal_relation);
            $this->assertNull($schedule->insulin_units);
            $this->assertTrue($schedule->enabled);
        }

        $this->assertTrue(ActivityLog::where('action', 'medicine.created')->exists());
        $this->assertSame(2, ActivityLog::where('action', 'schedule.created')->count());
    }

    public function test_duplicate_and_unsorted_times_and_days_are_cleaned_up(): void
    {
        $this->save(['times' => ['20:00', '08:00', '20:00', ' 13:30 '], 'days' => [1, 3, 3, 5]]);

        $this->assertSame(['08:00', '13:30', '20:00'], Schedule::query()->orderBy('time')->get()->map->timeHm()->all());
        $this->assertSame(Schedule::maskFromDays([1, 3, 5]), Schedule::query()->first()->days_mask);
    }

    public function test_the_boxs_version_changes_and_the_next_sync_carries_the_new_schedules_with_the_slot(): void
    {
        $version = $this->device->fresh()->schedule_version;

        $this->save();

        $this->assertGreaterThan($version, $this->device->fresh()->schedule_version);

        $response = $this->postJson('/api/device/sync', ['schedule_version' => $version], ['X-Device-Token' => self::TOKEN])->assertOk();

        $this->assertSame(['08:00', '20:00'], collect($response->json('schedules'))->pluck('time')->all());
        $this->assertSame([2, 2], collect($response->json('schedules'))->pluck('slot')->all());
        $this->assertSame('Metformin', $response->json('schedules.0.name'));
        $this->assertSame('after_meal', $response->json('schedules.0.meal'));
        $this->assertSame(127, $response->json('schedules.0.days'));
    }

    public function test_todays_doses_exist_straight_away_and_show_on_the_board(): void
    {
        $this->save();

        // 08:00 and 20:00 local today (26 Nov) and tomorrow = 4 doses, made now, not at the next hourly run
        $this->assertSame(4, DoseLog::query()->where('member_id', $this->member->id)->count());

        $this->get('/dashboard')->assertOk()->assertSee('Metformin 500 mg')->assertSee('0/2 taken')->assertSee('Slot 2');
    }

    public function test_start_and_end_dates_and_days_are_saved(): void
    {
        $this->save(['days' => [1, 3], 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'meal_relation' => null]);

        $schedule = Schedule::query()->first();
        $this->assertSame(Schedule::maskFromDays([1, 3]), $schedule->days_mask);
        $this->assertSame('2026-12-01', $schedule->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-31', $schedule->end_date->format('Y-m-d'));
        $this->assertSame('any', $schedule->meal_relation);
    }

    public function test_insulin_needs_a_type_and_units_and_makes_the_dose_text(): void
    {
        $this->save(['name' => 'Insulin', 'kind' => 'insulin', 'slot' => 3, 'dose_text' => '', 'meal_relation' => 'before_meal'])
            ->assertSessionHasErrors([
                'insulin_type' => 'Please choose the type of insulin.',
                'insulin_units' => 'Please type the number of insulin units your doctor prescribed.',
            ]);
        $this->assertSame(0, Medicine::query()->count());

        $this->save(['name' => 'Insulin', 'kind' => 'insulin', 'insulin_type' => 'rapid', 'slot' => 3, 'dose_text' => '', 'insulin_units' => '8', 'meal_relation' => 'before_meal', 'times' => ['07:45']])
            ->assertSessionHasNoErrors();

        $medicine = Medicine::query()->sole();
        $schedule = Schedule::query()->sole();
        $this->assertSame('insulin', $medicine->kind);
        $this->assertSame('rapid', $medicine->insulin_type);
        $this->assertEquals(8.0, $schedule->insulin_units);
        $this->assertSame('8 units', $schedule->dose_text);
        $this->assertSame('before_meal', $schedule->meal_relation);
    }

    public function test_half_units_are_kept_and_the_box_gets_insulin_details(): void
    {
        $this->save(['name' => 'Insulin', 'kind' => 'insulin', 'insulin_type' => 'rapid', 'slot' => 3, 'insulin_units' => '7.5', 'dose_text' => '', 'times' => ['07:45']]);

        $this->assertSame('7.5 units', Schedule::query()->sole()->dose_text);

        $schedule = $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->json('schedules.0');
        $this->assertSame('insulin', $schedule['kind']);
        $this->assertSame(7.5, $schedule['units']);
        $this->assertSame(3, $schedule['slot']);
    }

    public function test_tablet_fields_are_ignored_for_insulin_and_insulin_fields_for_tablets(): void
    {
        $this->save(['insulin_type' => 'long', 'insulin_units' => '20']);

        $this->assertNull(Medicine::query()->sole()->insulin_type);
        $this->assertNull(Schedule::query()->first()->insulin_units);
    }

    // ---- compartments ---------------------------------------------------------------------

    public function test_a_compartment_can_hold_many_medicines(): void
    {
        Medicine::factory()->create(['member_id' => $this->member->id, 'name' => 'Metformin', 'slot' => 2]);

        $this->save(['name' => 'Aspirin', 'slot' => 2])->assertSessionHasNoErrors();

        $this->assertSame(['Aspirin', 'Metformin'], Medicine::query()->where('slot', 2)->orderBy('name')->pluck('name')->all());
    }

    public function test_a_switched_off_medicine_does_not_stop_a_new_one_using_the_compartment(): void
    {
        Medicine::factory()->create(['member_id' => $this->member->id, 'name' => 'Old', 'slot' => 2, 'active' => false]);

        $this->save(['name' => 'New', 'slot' => 2])->assertSessionHasNoErrors();

        $this->assertSame(2, Medicine::query()->count());
    }

    public function test_the_same_compartment_may_be_used_by_different_members(): void
    {
        $other = Member::factory()->create(['family_id' => $this->family->id]);
        Device::factory()->forMember($other)->create(['slot_count' => 4]);
        Medicine::factory()->create(['member_id' => $other->id, 'slot' => 2]);

        $this->save()->assertSessionHasNoErrors();
    }

    public function test_the_compartment_must_exist_on_the_members_box(): void
    {
        $this->save(['slot' => 5])->assertSessionHasErrors(['slot' => 'This box has compartments 1 to 4.']);
        $this->save(['slot' => 0])->assertSessionHasErrors(['slot' => 'This box has compartments 1 to 4.']);

        $this->device->update(['slot_count' => 6]);
        $this->save(['slot' => 6])->assertSessionHasNoErrors();
    }

    public function test_no_compartment_is_allowed_and_a_member_without_a_box_cannot_pick_one(): void
    {
        $this->save(['slot' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Medicine::query()->sole()->slot);

        $boxless = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);
        $this->save(['member_id' => $boxless->id, 'slot' => 1])
            ->assertSessionHasErrors(['slot' => 'Rahima has no box yet. Give a box first, or choose "No compartment".']);

        $this->save(['member_id' => $boxless->id, 'slot' => ''])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Rahima has no box yet. Once a box is given it will beep at 08:00 and 20:00.');
    }

    public function test_the_service_lets_two_medicines_share_a_compartment_and_still_checks_it_exists(): void
    {
        $service = app(MedicineService::class);
        $schedule = ['days_mask' => 127, 'dose_text' => '1 tablet', 'insulin_units' => null, 'meal_relation' => 'any', 'start_date' => null, 'end_date' => null];

        $service->create($this->member, ['name' => 'First', 'kind' => 'oral', 'slot' => 1], ['08:00'], $schedule);
        $service->create($this->member, ['name' => 'Second', 'kind' => 'oral', 'slot' => 1], ['09:00'], $schedule);

        $this->assertSame(['First', 'Second'], Medicine::query()->orderBy('id')->pluck('name')->all());

        try {
            $service->create($this->member, ['name' => 'Third', 'kind' => 'oral', 'slot' => 9], ['10:00'], $schedule);
            $this->fail('A compartment the box does not have should be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame('This box has compartments 1 to 4.', $exception->errors()['slot'][0]);
        }

        $this->assertSame(2, Medicine::query()->count());
    }

    // ---- validation -----------------------------------------------------------------------

    public function test_the_form_validates_with_friendly_messages(): void
    {
        $this->save(['member_id' => '', 'name' => '', 'times' => [], 'days' => [], 'dose_text' => ''])
            ->assertSessionHasErrors([
                'member_id' => 'Please choose who this medicine is for.',
                'name' => 'Please type the name of the medicine.',
                'times' => 'Please add at least one time.',
                'days' => 'Please choose at least one day.',
                'dose_text' => 'Please say how much to take, for example "1 tablet".',
            ]);

        $this->save(['times' => ['8am']])->assertSessionHasErrors('times.0');
        $this->save(['times' => ['25:00']])->assertSessionHasErrors('times.0');
        $this->save(['days' => [9]])->assertSessionHasErrors('days.0');
        $this->save(['kind' => 'syrup'])->assertSessionHasErrors('kind');
        $this->save(['start_date' => '2026-12-10', 'end_date' => '2026-12-01'])
            ->assertSessionHasErrors(['end_date' => 'The end date cannot be before the start date.']);
        // a leftover value in the hidden insulin field of a tablet is ignored
        $this->save(['insulin_units' => '0', 'name' => 'Tablet'])->assertSessionHasNoErrors();

        $this->assertSame(1, Medicine::query()->count());
        $this->assertNull(Schedule::query()->first()->insulin_units);
    }

    public function test_at_most_twelve_times(): void
    {
        $times = array_map(fn ($hour) => sprintf('%02d:00', $hour), range(6, 18));

        $this->save(['times' => $times])->assertSessionHasErrors(['times' => 'You can add up to 12 times.']);
        $this->save(['times' => array_slice($times, 0, 12), 'name' => 'Twelve'])->assertSessionHasNoErrors();
    }

    public function test_insulin_units_must_be_a_sensible_number(): void
    {
        $base = ['kind' => 'insulin', 'insulin_type' => 'rapid', 'slot' => '', 'dose_text' => ''];

        $this->save($base + ['insulin_units' => 'a lot'])->assertSessionHasErrors('insulin_units');
        $this->save($base + ['insulin_units' => '0.2'])->assertSessionHasErrors('insulin_units');
        $this->save($base + ['insulin_units' => '1000'])->assertSessionHasErrors('insulin_units');
        $this->assertSame(0, Medicine::query()->count());
    }

    // ---- who may do it --------------------------------------------------------------------

    public function test_a_relative_can_add_a_medicine(): void
    {
        $relative = User::factory()->familyUser($this->family)->create();

        $this->save([], $relative)->assertSessionHasNoErrors();

        $this->assertSame(1, Medicine::query()->count());
    }

    public function test_a_member_of_another_family_is_refused_and_nothing_is_saved(): void
    {
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id]);
        Device::factory()->forMember($stranger)->create();

        $this->save(['member_id' => $stranger->id, 'slot' => 1])
            ->assertSessionHasErrors(['member_id' => 'Please choose one of your family members.']);

        $this->assertSame(0, Medicine::query()->count());
        $this->assertSame(0, Schedule::query()->count());
    }

    public function test_the_company_and_guests_cannot_use_the_wizard(): void
    {
        $this->post('/medicines', $this->payload())->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/medicines/create')->assertForbidden();
        $this->post('/medicines', $this->payload())->assertForbidden();
    }

    // ---- the sentence ---------------------------------------------------------------------

    public function test_the_summary_sentence_reads_naturally(): void
    {
        $this->assertSame("Rahim's box will beep at 08:00 and 20:00 and light compartment 2.", ScheduleSummary::describe('Rahim', true, ['20:00', '08:00'], 2));
        $this->assertSame("Rahim's box will beep at 08:00 and light compartment 1.", ScheduleSummary::describe('Rahim', true, ['08:00'], 1));
        $this->assertSame("Rahim's box will beep at 08:00, 13:00 and 20:00 and light compartment 4.", ScheduleSummary::describe('Rahim', true, ['08:00', '13:00', '20:00'], 4));
        $this->assertSame("Rahim's box will beep at 08:00 and 20:00.", ScheduleSummary::describe('Rahim', true, ['08:00', '20:00'], null));
        $this->assertSame("Rahim's box will beep at 08:00 (Mon, Wed) and light compartment 2.", ScheduleSummary::describe('Rahim', true, ['08:00'], 2, Schedule::maskFromDays([1, 3])));
        $this->assertSame('Rahim has no box yet. Once a box is given it will beep at 08:00.', ScheduleSummary::describe('Rahim', false, ['08:00'], null));
    }
}
