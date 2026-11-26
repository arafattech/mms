<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDeviceEditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'family_id' => null]);
    }

    public function test_the_list_has_edit_and_delete_for_every_box(): void
    {
        $device = Device::factory()->create(['serial' => 'SMMS-0042']);

        $this->actingAs($this->admin())->get('/admin/devices')
            ->assertOk()
            ->assertSee(route('admin.devices.edit', $device), false)
            ->assertSee(route('admin.devices.destroy', $device), false)
            ->assertSee('Edit')
            ->assertSee('Delete');
    }

    public function test_the_edit_page_opens_with_the_current_values(): void
    {
        $device = Device::factory()->create(['serial' => 'SMMS-0042', 'name' => 'Hall box', 'slot_count' => 3]);

        $this->actingAs($this->admin())->get("/admin/devices/{$device->id}/edit")
            ->assertOk()
            ->assertSee('SMMS-0042')
            ->assertSee('Hall box');
    }

    public function test_saving_changes_the_details_and_the_box_reads_the_new_compartments(): void
    {
        $device = Device::factory()->create(['serial' => 'SMMS-0042', 'name' => 'Old', 'slot_count' => 4]);
        $version = $device->schedule_version;

        $this->actingAs($this->admin())
            ->put("/admin/devices/{$device->id}", ['serial' => ' smms-0043 ', 'name' => 'New name', 'slot_count' => 3])
            ->assertRedirect("/admin/devices/{$device->id}")
            ->assertSessionHas('success', 'Box details saved.');

        $device->refresh();
        $this->assertSame('SMMS-0043', $device->serial);
        $this->assertSame('New name', $device->name);
        $this->assertSame(3, $device->slot_count);
        $this->assertGreaterThan($version, $device->schedule_version);
    }

    public function test_keeping_its_own_serial_is_fine_but_another_boxes_serial_is_refused(): void
    {
        $device = Device::factory()->create(['serial' => 'SMMS-0001']);
        Device::factory()->create(['serial' => 'SMMS-0002']);
        $admin = $this->admin();

        $this->actingAs($admin)->put("/admin/devices/{$device->id}", ['serial' => 'SMMS-0001', 'name' => 'Same', 'slot_count' => 4])->assertSessionHasNoErrors();
        $this->put("/admin/devices/{$device->id}", ['serial' => 'SMMS-0002', 'name' => 'Same', 'slot_count' => 4])->assertSessionHasErrors(['serial' => 'A box with this serial already exists.']);
        $this->put("/admin/devices/{$device->id}", ['serial' => 'bad serial!', 'name' => 'Same', 'slot_count' => 4])->assertSessionHasErrors('serial');
        $this->put("/admin/devices/{$device->id}", ['serial' => 'SMMS-0001', 'name' => '', 'slot_count' => 9])->assertSessionHasErrors(['name', 'slot_count']);
    }

    public function test_a_compartment_that_holds_medicine_cannot_be_taken_away(): void
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $device = Device::factory()->forMember($member)->create(['slot_count' => 4]);
        Medicine::factory()->create(['member_id' => $member->id, 'slot' => 4]);

        $this->actingAs($this->admin())->put("/admin/devices/{$device->id}", ['serial' => $device->serial, 'name' => 'x', 'slot_count' => 3])
            ->assertSessionHasErrors('slot_count');
        $this->assertSame(4, $device->fresh()->slot_count);

        $this->put("/admin/devices/{$device->id}", ['serial' => $device->serial, 'name' => 'x', 'slot_count' => 5])->assertSessionHasNoErrors();
        $this->assertSame(5, $device->fresh()->slot_count);
    }

    public function test_delete_removes_the_box_and_keeps_the_familys_medicines(): void
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $device = Device::factory()->forMember($member)->create();
        $medicine = Medicine::factory()->create(['member_id' => $member->id, 'slot' => 1]);

        $this->actingAs($this->admin())->delete("/admin/devices/{$device->id}")
            ->assertRedirect('/admin/devices')
            ->assertSessionHas('success');

        $this->assertNull(Device::query()->find($device->id));
        $this->assertNotNull($medicine->fresh());
    }

    public function test_a_family_login_cannot_edit_or_delete_boxes(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->owner($family)->create();
        $device = Device::factory()->create(['family_id' => $family->id]);

        $this->actingAs($owner)->get("/admin/devices/{$device->id}/edit")->assertForbidden();
        $this->put("/admin/devices/{$device->id}", ['serial' => 'HACK-1', 'name' => 'x', 'slot_count' => 4])->assertForbidden();
        $this->delete("/admin/devices/{$device->id}")->assertForbidden();
        $this->assertNotNull($device->fresh());
    }
}
