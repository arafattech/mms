<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use App\Services\DoseLogGenerator;
use App\Services\WeeklyTimetable;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineManagementTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'MANAGE_TEST_TOKEN_0123456789_abcdefghijklmn';

    private Family $family;

    private User $owner;

    private User $relative;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC')); // Thu 26 Nov 02:30 in Dhaka

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->relative = User::factory()->familyUser($this->family)->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahim']);
        $this->device = Device::factory()->forMember($this->member)->withToken(self::TOKEN)->online()->create(['slot_count' => 4, 'sync_interval_sec' => 45]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function medicine(array $attributes = [], array $times = ['08:00']): Medicine
    {
        $medicine = Medicine::factory()->create($attributes + ['member_id' => $this->member->id, 'slot' => null]);

        foreach ($times as $time) {
            Schedule::factory()->at($time)->create([
                'medicine_id' => $medicine->id,
                'member_id' => $medicine->member_id,
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);
        }

        return $medicine;
    }

    private function strangerMedicine(): Medicine
    {
        $member = Member::factory()->create(['family_id' => Family::factory()->create()->id]);
        Device::factory()->forMember($member)->create();

        return Medicine::factory()->create(['member_id' => $member->id, 'slot' => 1, 'name' => 'StrangerMed']);
    }

    // ---- the page -------------------------------------------------------------------------

    public function test_the_page_lists_medicines_with_dose_times_and_the_box(): void
    {
        $this->medicine(['name' => 'Metformin', 'strength' => '500 mg', 'slot' => 1], ['08:00', '20:00']);
        $this->medicine(['name' => 'Old pill', 'slot' => 2, 'active' => false]);
        Medicine::factory()->insulin('rapid')->create(['member_id' => $this->member->id, 'name' => 'Insulin', 'slot' => 3]);

        $this->actingAs($this->owner)->get('/medicines')
            ->assertOk()
            ->assertSee('Metformin 500 mg')
            ->assertSee('Slot 1')
            ->assertSee('08:00')
            ->assertSee('20:00')
            ->assertSee('Every day')
            ->assertSee('1 tablet')
            ->assertSee('Switched off')
            ->assertSee('Insulin · rapid')
            ->assertSee('Test box')
            ->assertSee($this->device->serial)
            ->assertSee('within 45 seconds')
            ->assertSee('Add medicine for Rahim');
    }

    public function test_it_shows_one_member_at_a_time_and_ignores_other_familys_members(): void
    {
        $second = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);
        $this->medicine(['name' => 'RahimMed']);
        Medicine::factory()->create(['member_id' => $second->id, 'name' => 'RahimaMed', 'slot' => null]);
        $stranger = $this->strangerMedicine();

        $this->actingAs($this->owner)->get('/medicines')->assertSee('RahimMed')->assertDontSee('RahimaMed');
        $this->get('/medicines?member='.$second->id)->assertSee('RahimaMed')->assertDontSee('RahimMed');

        // someone else's member id falls back to the first of OUR members, never shows theirs
        $this->get('/medicines?member='.$stranger->member_id)->assertOk()->assertSee('RahimMed')->assertDontSee('StrangerMed');
    }

    public function test_a_member_without_a_box_is_told_so(): void
    {
        $boxless = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);

        $this->actingAs($this->owner)->get('/medicines?member='.$boxless->id)
            ->assertSee('Rahima has no box yet.')
            ->assertSee('Give a box')
            ->assertDontSee('Test box')
            ->assertSee('No medicines for Rahima yet');
    }

    public function test_the_weekly_timetable_puts_each_dose_on_the_right_days(): void
    {
        $this->medicine(['name' => 'EveryDayMed', 'slot' => 1], ['08:00']);
        $this->medicine(['name' => 'MonWedMed', 'slot' => 2], ['08:00']);
        Schedule::query()->whereHas('medicine', fn ($q) => $q->where('name', 'MonWedMed'))->update(['days_mask' => Schedule::maskFromDays([1, 3])]);
        $this->medicine(['name' => 'OffMed', 'slot' => 3], ['09:00']);
        Schedule::query()->whereHas('medicine', fn ($q) => $q->where('name', 'OffMed'))->update(['enabled' => false]);

        $timetable = app(WeeklyTimetable::class)->forMember($this->member);

        $this->assertCount(1, $timetable, 'only one time slot: 08:00 (the switched off 09:00 is not planned)');
        $this->assertSame('08:00', $timetable[0]['time']);
        $names = fn (int $day) => collect($timetable[0]['days'][$day])->map(fn ($s) => $s->medicine->name)->sort()->values()->all();
        $this->assertSame(['EveryDayMed'], $names(0));                 // Sunday
        $this->assertSame(['EveryDayMed', 'MonWedMed'], $names(1));    // Monday
        $this->assertSame(['EveryDayMed'], $names(2));                 // Tuesday
        $this->assertSame(['EveryDayMed', 'MonWedMed'], $names(3));    // Wednesday

        $this->actingAs($this->owner)->get('/medicines')->assertSee('The week at a glance')->assertDontSee('OffMed 09:00');
    }

    public function test_an_empty_week_says_nothing_is_planned(): void
    {
        $this->actingAs($this->owner)->get('/medicines')->assertSee('Nothing is planned yet.');
    }

    // ---- test box -------------------------------------------------------------------------

    public function test_test_box_queues_the_command_and_the_box_gets_it_once(): void
    {
        $this->actingAs($this->relative)->post("/boxes/{$this->device->id}/test")
            ->assertSessionHas('success', 'Test sent. The box will beep and chase its lights within 45 seconds.');

        $this->assertSame('test', $this->device->fresh()->pending_command);

        $this->get('/medicines')->assertSee('Test is waiting for the box');

        $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->assertJsonPath('commands', ['test']);
        $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->assertJsonPath('commands', []);
    }

    public function test_another_familys_box_cannot_be_tested(): void
    {
        $foreign = Device::factory()->create(['family_id' => Family::factory()->create()->id]);
        $stock = Device::factory()->create();

        $this->actingAs($this->owner)->post("/boxes/{$foreign->id}/test")->assertForbidden();
        $this->post("/boxes/{$stock->id}/test")->assertForbidden();

        $this->assertNull($foreign->fresh()->pending_command);
        $this->assertNull($stock->fresh()->pending_command);
    }

    // ---- edit a medicine ------------------------------------------------------------------

    public function test_the_edit_page_shows_the_medicine_its_times_and_the_compartments(): void
    {
        $medicine = $this->medicine(['name' => 'Metformin', 'slot' => 1], ['08:00', '20:00']);
        $this->medicine(['name' => 'Aspirin', 'slot' => 3]);

        $this->actingAs($this->owner)->get("/medicines/{$medicine->id}/edit")
            ->assertOk()
            ->assertSee('value="Metformin"', false)
            ->assertSee('Aspirin')              // compartment 3 is greyed with its holder
            ->assertSee('Dose times')
            ->assertSee('08:00')
            ->assertSee('20:00')
            ->assertSee('Add times')
            ->assertSee('Switch off')
            ->assertSee('Delete for good');

        $html = $this->get("/medicines/{$medicine->id}/edit")->getContent();
        $this->assertMatchesRegularExpression('/name="slot" value="1"[^>]*checked/s', $html, 'its own compartment is selected and free');
    }

    public function test_editing_a_medicine(): void
    {
        $medicine = $this->medicine(['name' => 'Old', 'slot' => 1]);
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->relative)->put("/medicines/{$medicine->id}", [
            'name' => 'New name', 'strength' => '10 mg', 'slot' => 2, 'instructions' => 'With water', 'kind' => 'insulin',
        ])->assertRedirect("/medicines/{$medicine->id}/edit");

        $medicine->refresh();
        $this->assertSame('New name', $medicine->name);
        $this->assertSame('10 mg', $medicine->strength);
        $this->assertSame(2, $medicine->slot);
        $this->assertSame('With water', $medicine->instructions);
        $this->assertSame('oral', $medicine->kind, 'the kind cannot be changed');
        $this->assertGreaterThan($version, $this->device->fresh()->schedule_version);
    }

    public function test_the_edit_form_refuses_a_missing_compartment_and_a_missing_insulin_type(): void
    {
        $first = $this->medicine(['name' => 'First', 'slot' => 1]);
        $second = $this->medicine(['name' => 'Second', 'slot' => 2]);
        $insulin = Medicine::factory()->insulin('rapid')->create(['member_id' => $this->member->id, 'slot' => 3]);

        // a compartment may hold many medicines
        $this->actingAs($this->owner)->put("/medicines/{$second->id}", ['name' => 'Second', 'slot' => 1])->assertSessionHasNoErrors();
        $this->put("/medicines/{$second->id}", ['name' => 'Second', 'slot' => 9])
            ->assertSessionHasErrors(['slot' => 'This box has compartments 1 to 4.']);
        $this->put("/medicines/{$insulin->id}", ['name' => 'Insulin', 'slot' => 3, 'insulin_type' => ''])
            ->assertSessionHasErrors(['insulin_type' => 'Please choose the type of insulin.']);
        $this->put("/medicines/{$first->id}", ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Please type the name of the medicine.']);

        $this->put("/medicines/{$second->id}", ['name' => 'Second renamed', 'slot' => 2])->assertSessionHasNoErrors();
    }

    public function test_a_switched_off_medicine_may_keep_its_compartment(): void
    {
        $this->medicine(['name' => 'Holder', 'slot' => 1]);
        $off = $this->medicine(['name' => 'Off', 'slot' => 1, 'active' => false]);

        $this->actingAs($this->owner)->put("/medicines/{$off->id}", ['name' => 'Off', 'slot' => 1])->assertSessionHasNoErrors();
    }

    // ---- switch off and on ----------------------------------------------------------------

    public function test_switching_off_stops_the_box_and_removes_open_doses(): void
    {
        $medicine = $this->medicine(['name' => 'Metformin', 'slot' => 1], ['08:00']);
        app(DoseLogGenerator::class)->generateForMember($this->member);
        $this->assertGreaterThan(0, DoseLog::query()->count());

        $this->actingAs($this->owner)->patch("/medicines/{$medicine->id}/toggle")
            ->assertSessionHas('success', 'Metformin is switched off. The box stops reminding for it.');

        $this->assertFalse($medicine->fresh()->active);
        $this->assertSame(0, DoseLog::query()->whereIn('status', ['pending', 'snoozed'])->count());
        $this->assertSame([], $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->json('schedules'));

        // the freed compartment can be used by a new medicine
        $this->actingAs($this->owner)->post('/medicines', [
            'member_id' => $this->member->id, 'name' => 'Newcomer', 'kind' => 'oral', 'slot' => 1,
            'times' => ['09:00'], 'days' => [0, 1, 2, 3, 4, 5, 6], 'dose_text' => '1 tablet',
        ])->assertSessionHasNoErrors();
    }

    public function test_switching_on_again_works_even_when_the_compartment_has_other_medicines_and_makes_the_doses(): void
    {
        $medicine = $this->medicine(['name' => 'Off', 'slot' => 1, 'active' => false], ['20:00']);
        $this->medicine(['name' => 'Holder', 'slot' => 1]);

        $this->actingAs($this->owner)->patch("/medicines/{$medicine->id}/toggle")
            ->assertSessionHas('success', 'Off is switched on again.');
        $this->assertTrue($medicine->fresh()->active);
        $this->assertGreaterThan(0, DoseLog::query()->count(), 'doses are made right after switching on');
    }

    // ---- delete ---------------------------------------------------------------------------

    public function test_deleting_a_medicine_removes_its_times_and_history_and_updates_the_box(): void
    {
        $medicine = $this->medicine(['name' => 'Gone', 'slot' => 1], ['08:00', '20:00']);
        app(DoseLogGenerator::class)->generateForMember($this->member);
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->owner)->delete("/medicines/{$medicine->id}")
            ->assertRedirect('/medicines?member='.$this->member->id)
            ->assertSessionHas('success', 'Gone was deleted with its dose times and history.');

        $this->assertSame(0, Medicine::query()->count());
        $this->assertSame(0, Schedule::query()->count());
        $this->assertSame(0, DoseLog::query()->count());
        $this->assertGreaterThan($version, $this->device->fresh()->schedule_version);
    }

    // ---- dose times -----------------------------------------------------------------------

    public function test_adding_more_times_to_a_medicine(): void
    {
        $medicine = $this->medicine(['name' => 'Metformin', 'slot' => 2], ['08:00']);

        $this->actingAs($this->owner)->get("/medicines/{$medicine->id}/times/create")
            ->assertOk()->assertSee('Chosen times')->assertSee('Every day');

        $this->post("/medicines/{$medicine->id}/times", [
            'times' => ['13:00', '21:30'], 'days' => [1, 2, 3, 4, 5], 'dose_text' => '2 tablets', 'meal_relation' => 'after_meal',
        ])->assertRedirect("/medicines/{$medicine->id}/edit")
            ->assertSessionHas('success', "Rahim's box will beep at 13:00 and 21:30 (Mon, Tue, Wed, Thu, Fri) and light compartment 2.");

        $this->assertSame(['08:00', '13:00', '21:30'], $medicine->schedules()->orderBy('time')->get()->map->timeHm()->all());
        $new = $medicine->schedules()->where('time', '13:00:00')->first();
        $this->assertSame('2 tablets', $new->dose_text);
        $this->assertSame(Schedule::maskFromDays([1, 2, 3, 4, 5]), $new->days_mask);
    }

    public function test_adding_times_validates(): void
    {
        $medicine = $this->medicine(['name' => 'Metformin'], ['08:00']);

        $this->actingAs($this->owner)->post("/medicines/{$medicine->id}/times", ['times' => [], 'days' => [], 'dose_text' => ''])
            ->assertSessionHasErrors(['times', 'days', 'dose_text']);

        $insulin = Medicine::factory()->insulin('rapid')->create(['member_id' => $this->member->id, 'slot' => null]);
        $this->post("/medicines/{$insulin->id}/times", ['times' => ['07:00'], 'days' => [1]])
            ->assertSessionHasErrors(['insulin_units' => 'Please type the number of insulin units your doctor prescribed.']);

        $this->post("/medicines/{$insulin->id}/times", ['times' => ['07:00'], 'days' => [1], 'insulin_units' => '6'])->assertSessionHasNoErrors();
        $this->assertEquals(6.0, $insulin->schedules()->first()->insulin_units);
    }

    public function test_editing_a_dose_time_changes_it_and_cancels_the_open_dose_of_the_old_time(): void
    {
        $medicine = $this->medicine(['name' => 'Metformin', 'slot' => 1], ['08:00']);
        $schedule = $medicine->schedules()->first();
        app(DoseLogGenerator::class)->generateForMember($this->member);
        $open = DoseLog::query()->where('schedule_id', $schedule->id)->orderBy('scheduled_for')->first();
        $this->assertNotNull($open);
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->owner)->get("/times/{$schedule->id}/edit")->assertOk()->assertSee('value="08:00"', false);

        $this->put("/times/{$schedule->id}", [
            'time' => '09:30', 'days' => [1, 3], 'dose_text' => '2 tablets', 'meal_relation' => 'before_meal',
            'start_date' => '2026-12-01', 'end_date' => '',
        ])->assertRedirect("/medicines/{$medicine->id}/edit");

        $schedule->refresh();
        $this->assertSame('09:30', $schedule->timeHm());
        $this->assertSame(Schedule::maskFromDays([1, 3]), $schedule->days_mask);
        $this->assertSame('2 tablets', $schedule->dose_text);
        $this->assertSame('before_meal', $schedule->meal_relation);
        $this->assertSame('2026-12-01', $schedule->start_date->format('Y-m-d'));
        $this->assertNull($schedule->end_date);
        $this->assertGreaterThan($version, $this->device->fresh()->schedule_version);
        $this->assertNull(DoseLog::query()->find($open->id), 'the open dose of the old time is gone');
    }

    public function test_editing_a_dose_time_validates(): void
    {
        $schedule = $this->medicine(['slot' => 1])->schedules()->first();

        $this->actingAs($this->owner)->put("/times/{$schedule->id}", ['time' => '', 'days' => [], 'dose_text' => ''])
            ->assertSessionHasErrors(['time' => 'Please choose the time.', 'days', 'dose_text']);
        $this->put("/times/{$schedule->id}", ['time' => '9am', 'days' => [1], 'dose_text' => 'x'])->assertSessionHasErrors('time');
    }

    public function test_switching_a_dose_time_off_and_on(): void
    {
        $medicine = $this->medicine(['slot' => 1], ['20:00']);
        $schedule = $medicine->schedules()->first();

        $this->actingAs($this->owner)->patch("/times/{$schedule->id}/toggle")
            ->assertSessionHas('success', 'The dose time is switched off. The box will not remind for it.');
        $this->assertFalse($schedule->fresh()->enabled);
        $this->assertSame([], $this->postJson('/api/device/sync', [], ['X-Device-Token' => self::TOKEN])->json('schedules'));

        $this->patch("/times/{$schedule->id}/toggle")->assertSessionHas('success', 'The dose time is switched on again.');
        $this->assertTrue($schedule->fresh()->enabled);
        $this->assertGreaterThan(0, DoseLog::query()->count());
    }

    public function test_deleting_a_dose_time(): void
    {
        $medicine = $this->medicine(['slot' => 1], ['08:00', '20:00']);
        $schedule = $medicine->schedules()->orderBy('time')->first();

        $this->actingAs($this->owner)->delete("/times/{$schedule->id}")
            ->assertRedirect("/medicines/{$medicine->id}/edit")
            ->assertSessionHas('success', 'The dose time was deleted.');

        $this->assertSame(['20:00'], $medicine->schedules()->get()->map->timeHm()->all());
    }

    // ---- other families and the company ---------------------------------------------------

    public function test_another_familys_medicine_and_times_give_a_403_for_every_action(): void
    {
        $stranger = $this->strangerMedicine();
        $schedule = Schedule::factory()->create(['medicine_id' => $stranger->id, 'member_id' => $stranger->member_id]);
        $this->actingAs($this->owner);

        $this->get("/medicines/{$stranger->id}/edit")->assertForbidden()->assertSee('You cannot open this page');
        $this->put("/medicines/{$stranger->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->patch("/medicines/{$stranger->id}/toggle")->assertForbidden();
        $this->delete("/medicines/{$stranger->id}")->assertForbidden();
        $this->get("/medicines/{$stranger->id}/times/create")->assertForbidden();
        $this->post("/medicines/{$stranger->id}/times", ['times' => ['08:00'], 'days' => [1], 'dose_text' => 'x'])->assertForbidden();
        $this->get("/times/{$schedule->id}/edit")->assertForbidden();
        $this->put("/times/{$schedule->id}", ['time' => '08:00', 'days' => [1], 'dose_text' => 'x'])->assertForbidden();
        $this->patch("/times/{$schedule->id}/toggle")->assertForbidden();
        $this->delete("/times/{$schedule->id}")->assertForbidden();

        $this->assertSame('StrangerMed', $stranger->fresh()->name);
        $this->assertTrue($stranger->fresh()->active);
        $this->assertNotNull($schedule->fresh());
    }

    public function test_the_company_cannot_open_any_medicine_page(): void
    {
        $medicine = $this->medicine(['slot' => 1]);
        $schedule = $medicine->schedules()->first();
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        foreach (['/medicines', '/medicines/create', "/medicines/{$medicine->id}/edit", "/times/{$schedule->id}/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch("/medicines/{$medicine->id}/toggle")->assertForbidden();
        $this->post("/boxes/{$this->device->id}/test")->assertForbidden();
    }
}
