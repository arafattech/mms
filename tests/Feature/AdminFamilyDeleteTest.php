<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFamilyDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'family_id' => null]);
    }

    public function test_the_list_has_view_edit_and_delete_for_every_family(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);

        $this->actingAs($this->admin())->get('/admin/families')
            ->assertOk()
            ->assertSee(route('admin.families.show', $family), false)
            ->assertSee(route('admin.families.edit', $family), false)
            ->assertSee(route('admin.families.destroy', $family), false)
            ->assertSee('View')
            ->assertSee('Edit')
            ->assertSee('Delete');
    }

    public function test_the_family_page_has_a_delete_section_that_asks_for_the_name(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);

        $this->actingAs($this->admin())->get("/admin/families/{$family->id}")
            ->assertOk()
            ->assertSee('Delete this family')
            ->assertSee('Type the family name to confirm');
    }

    public function test_a_wrong_or_missing_name_deletes_nothing(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);
        $admin = $this->admin();

        $this->actingAs($admin)->delete("/admin/families/{$family->id}")->assertSessionHas('error');
        $this->delete("/admin/families/{$family->id}", ['confirm_name' => 'Rahman'])->assertSessionHas('error');
        $this->delete("/admin/families/{$family->id}", ['confirm_name' => ' '])->assertSessionHas('error');

        $this->assertNotNull($family->fresh());
    }

    public function test_delete_removes_everything_of_the_family_and_returns_the_boxes_to_stock(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);
        $owner = User::factory()->owner($family)->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $device = Device::factory()->forMember($member)->create(['family_id' => $family->id]);
        $medicine = Medicine::factory()->create(['member_id' => $member->id, 'slot' => 1]);
        $schedule = Schedule::factory()->create(['member_id' => $member->id, 'medicine_id' => $medicine->id]);
        DoseLog::factory()->create(['member_id' => $member->id, 'schedule_id' => $schedule->id]);
        GlucoseReading::factory()->create(['member_id' => $member->id]);

        $other = Family::factory()->create();
        $otherMember = Member::factory()->create(['family_id' => $other->id]);

        $version = $device->fresh()->schedule_version;

        $this->actingAs($this->admin())
            ->delete("/admin/families/{$family->id}", ['confirm_name' => '  rahman FAMILY '])
            ->assertRedirect('/admin/families')
            ->assertSessionHas('success');

        $this->assertNull(Family::query()->find($family->id));
        $this->assertNull(User::query()->find($owner->id));
        $this->assertNull(Member::query()->find($member->id));
        $this->assertNull(Medicine::query()->find($medicine->id));
        $this->assertNull(Schedule::query()->find($schedule->id));
        $this->assertSame(0, DoseLog::query()->where('member_id', $member->id)->count());
        $this->assertSame(0, GlucoseReading::query()->where('member_id', $member->id)->count());

        $device->refresh();
        $this->assertNull($device->family_id);
        $this->assertNull($device->member_id);
        $this->assertGreaterThan($version, $device->schedule_version, 'the box is told its schedules are gone');

        $this->assertNotNull(Family::query()->find($other->id));
        $this->assertNotNull(Member::query()->find($otherMember->id));
    }

    public function test_the_activity_log_keeps_only_that_it_happened(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);
        Device::factory()->create(['family_id' => $family->id]);

        $this->actingAs($this->admin())->delete("/admin/families/{$family->id}", ['confirm_name' => 'Rahman Family']);

        $row = ActivityLog::query()->where('action', 'family.deleted')->sole();
        $this->assertNull($row->family_id);
        $this->assertSame('Rahman Family', $row->details['name']);
        $this->assertSame(1, $row->details['boxes_back_in_stock']);
    }

    public function test_a_family_login_cannot_delete_a_family(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);
        $owner = User::factory()->owner($family)->create();

        $this->actingAs($owner)->delete("/admin/families/{$family->id}", ['confirm_name' => 'Rahman Family'])->assertForbidden();
        $this->assertNotNull($family->fresh());
    }
}
