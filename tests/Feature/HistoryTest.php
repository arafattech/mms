<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private User $owner;

    private Member $rahim;

    private Member $rahima;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-25 20:30 UTC = Thu 26 Nov 02:30 in Dhaka
        Carbon::setTestNow(Carbon::parse('2026-11-25 20:30:00', 'UTC'));

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->rahim = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahim']);
        $this->rahima = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);
        Device::factory()->forMember($this->rahim)->create(['tz_offset_min' => 360]);
        Device::factory()->forMember($this->rahima)->create(['tz_offset_min' => 360]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function dose(Member $member, string $utc, string $status = 'confirmed', array $medicine = [], array $log = []): DoseLog
    {
        $medicine = Medicine::factory()->create($medicine + ['member_id' => $member->id, 'slot' => null, 'name' => 'Med'.random_int(1000, 9999)]);
        $schedule = Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $member->id]);

        return DoseLog::factory()->create($log + [
            'schedule_id' => $schedule->id,
            'scheduled_for' => Carbon::parse($utc, 'UTC'),
            'status' => $status,
            'confirmed_at' => $status === 'confirmed' ? Carbon::parse($utc, 'UTC')->addMinutes(2) : null,
        ]);
    }

    // ---- the page -------------------------------------------------------------------------

    public function test_it_shows_the_last_seven_days_by_default_newest_first(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'Yesterday']);    // 25 Nov 16:00 local
        $this->dose($this->rahim, '2026-11-19 20:00:00', 'confirmed', ['name' => 'SevenBack']);    // 20 Nov 02:00 local, inside
        $this->dose($this->rahim, '2026-11-19 17:00:00', 'confirmed', ['name' => 'TooOld']);       // 19 Nov 23:00 local, outside

        $this->actingAs($this->owner)->get('/history')
            ->assertOk()
            ->assertSeeInOrder(['Yesterday', 'SevenBack'])
            ->assertDontSee('TooOld')
            ->assertSee('value="2026-11-20"', false)
            ->assertSee('value="2026-11-26"', false);
    }

    public function test_upcoming_doses_are_not_history(): void
    {
        $this->dose($this->rahim, '2026-11-26 03:00:00', 'pending', ['name' => 'Tomorrowish']);   // later today, still in the future
        $this->dose($this->rahim, '2026-11-25 20:00:00', 'pending', ['name' => 'DueNow']);         // 30 minutes ago

        $this->actingAs($this->owner)->get('/history')->assertSee('DueNow')->assertDontSee('Tomorrowish');
    }

    public function test_dates_are_the_local_days_of_each_box(): void
    {
        $this->dose($this->rahim, '2026-11-25 19:00:00', 'confirmed', ['name' => 'LocalNov26']);   // 26 Nov 01:00 local

        $this->actingAs($this->owner)->get('/history?from=2026-11-26&to=2026-11-26')->assertSee('LocalNov26')->assertSee('01:00');
        $this->get('/history?from=2026-11-25&to=2026-11-25')->assertDontSee('LocalNov26');
    }

    public function test_each_member_uses_their_own_timezone(): void
    {
        $this->rahima->device->update(['tz_offset_min' => 0]);
        $this->dose($this->rahima, '2026-11-25 19:00:00', 'confirmed', ['name' => 'UtcBoxDose']);   // 25 Nov 19:00 in a UTC box

        $this->actingAs($this->owner)->get('/history?from=2026-11-25&to=2026-11-25')->assertSee('UtcBoxDose')->assertSee('19:00');
        $this->get('/history?from=2026-11-26&to=2026-11-26')->assertDontSee('UtcBoxDose');
    }

    public function test_filters_by_member_and_status(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'RahimTaken']);
        $this->dose($this->rahim, '2026-11-25 11:00:00', 'missed', ['name' => 'RahimMissed']);
        $this->dose($this->rahima, '2026-11-25 12:00:00', 'confirmed', ['name' => 'RahimaTaken']);

        $this->actingAs($this->owner)->get('/history?member='.$this->rahim->id)
            ->assertSee('RahimTaken')->assertSee('RahimMissed')->assertDontSee('RahimaTaken');

        $this->get('/history?status=missed')
            ->assertSee('RahimMissed')->assertDontSee('RahimTaken')->assertDontSee('RahimaTaken');

        $this->get('/history?member='.$this->rahima->id.'&status=missed')->assertDontSee('RahimMissed')->assertSee('Nothing found');
    }

    public function test_summary_counts_and_rate_follow_the_filters(): void
    {
        $this->dose($this->rahim, '2026-11-25 06:00:00', 'confirmed');
        $this->dose($this->rahim, '2026-11-25 07:00:00', 'confirmed');
        $this->dose($this->rahim, '2026-11-25 08:00:00', 'confirmed');
        $this->dose($this->rahim, '2026-11-25 09:00:00', 'missed');
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'snoozed');
        $this->dose($this->rahima, '2026-11-25 11:00:00', 'missed');

        $page = $this->actingAs($this->owner)->get('/history');
        $stats = $page->viewData('summary');
        $this->assertSame(3, $stats['confirmed']);
        $this->assertSame(2, $stats['missed']);
        $this->assertSame(1, $stats['snoozed']);
        $this->assertSame(6, $stats['total']);
        $this->assertSame(60, $stats['rate']);                  // 3 of 5 decided
        $page->assertSee('60%')->assertSee('6 doses');

        $only = $this->get('/history?member='.$this->rahim->id)->viewData('summary');
        $this->assertSame(5, $only['total']);
        $this->assertSame(75, $only['rate']);                   // 3 of 4 decided
    }

    public function test_an_empty_history_says_so_and_the_rate_is_a_dash(): void
    {
        $this->actingAs($this->owner)->get('/history')->assertOk()->assertSee('Nothing found')->assertSee('0 doses');
        $this->assertNull($this->get('/history')->viewData('summary')['rate']);
    }

    public function test_status_labels_and_taken_time_and_snoozes_are_shown(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'TakenMed'], ['snooze_count' => 2]);
        $this->dose($this->rahim, '2026-11-25 11:00:00', 'missed', ['name' => 'MissedMed']);

        $this->actingAs($this->owner)->get('/history')
            ->assertSee('✔ Taken')->assertSee('✖ Missed')
            ->assertSee('at 16:02')       // confirmed 2 minutes after 16:00 local
            ->assertSee('snoozed 2×');
    }

    public function test_the_list_is_paginated(): void
    {
        for ($i = 0; $i < 27; $i++) {
            $this->dose($this->rahim, Carbon::parse('2026-11-25 12:00:00', 'UTC')->subMinutes($i * 5)->toDateTimeString());
        }

        $this->actingAs($this->owner)->get('/history')->assertOk()->assertSee('page=2', false);
        $this->assertCount(25, $this->get('/history')->viewData('logs')->items());
        $this->assertCount(2, $this->get('/history?page=2')->viewData('logs')->items());
    }

    public function test_other_families_doses_never_show_and_their_members_cannot_be_filtered(): void
    {
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id, 'name' => 'Stranger']);
        Device::factory()->forMember($stranger)->create();
        $this->dose($stranger, '2026-11-25 10:00:00', 'confirmed', ['name' => 'StrangerMed']);
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'OwnMed']);

        $this->actingAs($this->owner)->get('/history')->assertSee('OwnMed')->assertDontSee('StrangerMed')->assertDontSee('Stranger');
        $this->get('/history?member='.$stranger->id)->assertSessionHasErrors(['member' => 'Please choose one of your family members.']);
    }

    public function test_bad_filters_get_friendly_messages(): void
    {
        $this->actingAs($this->owner)->get('/history?from=2026-11-25&to=2026-11-01')->assertSessionHasErrors(['to' => 'The end date cannot be before the start date.']);
        $this->get('/history?from=yesterday')->assertSessionHasErrors('from');
        $this->get('/history?status=exploded')->assertSessionHasErrors('status');
    }

    public function test_a_very_long_range_is_cut_to_one_year(): void
    {
        $filters = $this->actingAs($this->owner)->get('/history?from=2000-01-01&to=2026-11-25')->viewData('filters');

        $this->assertSame('2026-11-25', $filters['to']);
        $this->assertSame('2025-11-25', $filters['from']);
    }

    public function test_guests_and_the_company_have_no_history(): void
    {
        $this->get('/history')->assertRedirect('/login');
        $this->get('/history/export')->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/history')->assertForbidden();
        $this->get('/history/export')->assertForbidden();
    }

    // ---- CSV ------------------------------------------------------------------------------

    private function csv(string $query = ''): array
    {
        $response = $this->actingAs($this->owner)->get('/history/export'.$query)->assertOk();
        $content = $response->streamedContent();

        return [$response, $content, array_map('str_getcsv', array_filter(explode("\n", str_replace("\r", '', preg_replace('/^\xEF\xBB\xBF/', '', $content)))))];
    }

    public function test_the_csv_downloads_with_a_name_headers_and_a_byte_order_mark(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'Metformin', 'strength' => '500 mg', 'slot' => 2], ['snooze_count' => 1]);

        [$response, $content, $rows] = $this->csv();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('smartmms-history-2026-11-20_to_2026-11-26.csv', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertSame(['Date', 'Time', 'Member', 'Medicine', 'Strength', 'Compartment', 'Dose', 'Status', 'Taken at', 'Snoozes'], $rows[0]);
        $this->assertSame(['2026-11-25', '16:00', 'Rahim', 'Metformin', '500 mg', '2', '1 tablet', 'Taken', '2026-11-25 16:02', '1'], $rows[1]);
    }

    public function test_the_csv_uses_the_same_filters_as_the_page(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'RahimTaken']);
        $this->dose($this->rahim, '2026-11-25 11:00:00', 'missed', ['name' => 'RahimMissed']);
        $this->dose($this->rahima, '2026-11-25 12:00:00', 'missed', ['name' => 'RahimaMissed']);
        $this->dose($this->rahim, '2026-11-01 12:00:00', 'missed', ['name' => 'OldMissed']);

        [, , $rows] = $this->csv('?member='.$this->rahim->id.'&status=missed&from=2026-11-20&to=2026-11-26');
        $this->assertCount(2, $rows);
        $this->assertSame('RahimMissed', $rows[1][3]);
        $this->assertSame('Missed', $rows[1][7]);

        [, , $all] = $this->csv('?from=2026-10-01&to=2026-11-26');
        $this->assertCount(5, $all);
        $this->assertSame('RahimaMissed', $all[1][3], 'newest first');
    }

    public function test_the_csv_never_contains_other_familys_doses(): void
    {
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id, 'name' => 'Stranger']);
        Device::factory()->forMember($stranger)->create();
        $this->dose($stranger, '2026-11-25 10:00:00', 'confirmed', ['name' => 'StrangerMed']);
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'OwnMed']);

        [, $content] = $this->csv();
        $this->assertStringContainsString('OwnMed', $content);
        $this->assertStringNotContainsString('StrangerMed', $content);
        $this->assertStringNotContainsString('Stranger', $content);

        $this->actingAs($this->owner)->get('/history/export?member='.$stranger->id)->assertSessionHasErrors('member');
    }

    public function test_spreadsheet_formulas_in_names_are_made_harmless(): void
    {
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => '=HYPERLINK("http://evil.test")', 'strength' => '@SUM(1)']);
        $evil = Member::factory()->create(['family_id' => $this->family->id, 'name' => '+cmd|calc']);
        Device::factory()->forMember($evil)->create();
        $this->dose($evil, '2026-11-25 11:00:00', 'confirmed', ['name' => 'Plain']);

        [, , $rows] = $this->csv();

        $this->assertTrue(collect($rows)->skip(1)->contains(fn ($row) => $row[3] === "'=HYPERLINK(\"http://evil.test\")" && $row[4] === "'@SUM(1)"));
        $this->assertTrue(collect($rows)->skip(1)->contains(fn ($row) => $row[2] === "'+cmd|calc"));
    }

    public function test_a_relative_can_download_too(): void
    {
        $relative = User::factory()->familyUser($this->family)->create();
        $this->dose($this->rahim, '2026-11-25 10:00:00', 'confirmed', ['name' => 'OwnMed']);

        $this->actingAs($relative)->get('/history/export')->assertOk();
    }

    public function test_the_page_links_to_the_csv_with_the_current_filters(): void
    {
        $this->actingAs($this->owner)->get('/history?member='.$this->rahim->id.'&status=missed&from=2026-11-20&to=2026-11-25')
            ->assertSee('history/export?member='.$this->rahim->id.'&amp;from=2026-11-20&amp;to=2026-11-25&amp;status=missed', false);
    }
}
