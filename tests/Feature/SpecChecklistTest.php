<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The tests the product specification asks for, one by one and in the spec's own words, so each
 * requirement can be found in a single place. (The same rules are also covered in more detail in
 * DeviceApiTest, FamilyBoardTest, MemberCrudTest, MedicineWizardTest and PolicyTest.)
 */
class SpecChecklistTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'SPEC_CHECKLIST_TOKEN_0123456789_abcdefghijkl';

    private Family $family;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id]);
        $this->device = Device::factory()->forMember($this->member)->withToken(self::TOKEN)->create(['slot_count' => 4]);
    }

    private function sync(array $body = [], ?string $token = self::TOKEN)
    {
        return $this->postJson('/api/device/sync', $body + ['fw' => '2.1.0', 'schedule_version' => 0, 'events' => []], $token === null ? [] : ['X-Device-Token' => $token]);
    }

    private function schedule(): Schedule
    {
        $medicine = Medicine::factory()->create(['member_id' => $this->member->id, 'slot' => 1]);

        return Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $this->member->id]);
    }

    public function test_invalid_token_gets_401(): void
    {
        $this->sync([], 'not-a-real-token')->assertStatus(401)->assertExactJson(['error' => 'invalid_token']);
        $this->sync([], null)->assertStatus(401)->assertExactJson(['error' => 'invalid_token']);
    }

    public function test_inactive_family_gets_403(): void
    {
        $this->family->update(['active' => false]);

        $this->sync()->assertStatus(403)->assertExactJson(['error' => 'family_inactive']);
    }

    public function test_schedules_with_slot_are_returned_when_the_version_differs_and_omitted_when_equal(): void
    {
        $schedule = $this->schedule();
        $version = $this->device->fresh()->schedule_version;

        $different = $this->sync(['schedule_version' => $version - 1])->assertOk();
        $this->assertSame($schedule->id, $different->json('schedules.0.id'));
        $this->assertSame(1, $different->json('schedules.0.slot'));

        $equal = $this->sync(['schedule_version' => $version])->assertOk();
        $this->assertArrayNotHasKey('schedules', $equal->json());
    }

    public function test_config_slot_count_is_present(): void
    {
        $this->sync()->assertOk()->assertJsonPath('config.slot_count', 4);
    }

    public function test_a_duplicate_event_uid_is_accepted_twice_but_stored_once(): void
    {
        $schedule = $this->schedule();
        $event = ['uid' => 'E5F6-12', 'schedule_id' => $schedule->id, 'type' => 'confirmed', 'scheduled_for' => 1764000000, 'occurred_at' => 1764000042];

        $first = $this->sync(['events' => [$event]])->assertOk();
        $second = $this->sync(['events' => [$event]])->assertOk();

        $this->assertSame(['E5F6-12'], $first->json('accepted_uids'));
        $this->assertSame(['E5F6-12'], $second->json('accepted_uids'));
        $this->assertSame(1, DeviceEvent::query()->where('uid', 'E5F6-12')->count());
    }

    public function test_a_confirmed_event_updates_the_dose_log(): void
    {
        $schedule = $this->schedule();

        $this->sync(['events' => [[
            'uid' => 'E5F6-13', 'schedule_id' => $schedule->id, 'type' => 'confirmed', 'scheduled_for' => 1764000000, 'occurred_at' => 1764000042,
        ]]])->assertOk();

        $log = DoseLog::query()->where('schedule_id', $schedule->id)->sole();
        $this->assertSame('confirmed', $log->status);
        $this->assertSame(1764000042, $log->confirmed_at->timestamp);
    }

    public function test_commands_test_is_returned_once_then_cleared(): void
    {
        $this->device->update(['pending_command' => 'test']);

        $this->assertSame(['test'], $this->sync()->json('commands'));
        $this->assertNull($this->device->fresh()->pending_command);
        $this->assertSame([], $this->sync()->json('commands'));
    }

    public function test_a_family_user_cannot_read_another_familys_member(): void
    {
        $user = User::factory()->familyUser($this->family)->create();
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id]);

        $this->actingAs($user)->get("/members/{$stranger->id}/edit")->assertForbidden();
        $this->assertTrue($user->can('view', $this->member));
        $this->assertFalse($user->can('view', $stranger));
    }

    public function test_two_medicines_can_share_a_compartment_because_a_compartment_is_a_time_of_day(): void
    {
        $owner = User::factory()->owner($this->family)->create();
        Medicine::factory()->create(['member_id' => $this->member->id, 'name' => 'Metformin', 'slot' => 2]);

        $this->actingAs($owner)->post('/medicines', [
            'member_id' => $this->member->id, 'name' => 'Aspirin', 'kind' => 'oral', 'slot' => 2,
            'times' => ['08:00'], 'days' => [0, 1, 2, 3, 4, 5, 6], 'dose_text' => '1 tablet',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Medicine::query()->where('member_id', $this->member->id)->where('slot', 2)->count());
    }
}
