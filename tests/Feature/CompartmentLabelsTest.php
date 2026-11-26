<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompartmentLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_boxes_get_default_names_by_time_of_day(): void
    {
        $this->assertSame([1 => 'Morning', 2 => 'Noon', 3 => 'Night'], Device::factory()->make(['slot_count' => 3])->slotLabels());
        $this->assertSame([1 => 'Morning', 2 => 'Noon', 3 => 'Evening', 4 => 'Night'], Device::factory()->make(['slot_count' => 4])->slotLabels());
    }

    public function test_saved_names_win_and_empty_ones_fall_back_to_the_default(): void
    {
        $device = Device::factory()->make(['slot_count' => 3, 'slot_labels' => ['Sokal', '', 'Rat']]);

        $this->assertSame([1 => 'Sokal', 2 => 'Noon', 3 => 'Rat'], $device->slotLabels());
        $this->assertSame('Rat', $device->slotLabel(3));
    }

    public function test_the_family_renames_the_compartments_on_the_box_page(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->owner($family)->create();
        $device = Device::factory()->create(['family_id' => $family->id, 'slot_count' => 3]);

        $this->actingAs($owner)->get("/boxes/{$device->id}/edit")->assertOk()->assertSee('Compartment 1')->assertSee('Morning');

        // Same settings as now, only the names change.
        $same = [
            'tz_offset_min' => $device->tz_offset_min, 'snooze_minutes' => $device->snooze_minutes, 'missed_after_minutes' => $device->missed_after_minutes,
            'sync_interval_sec' => $device->sync_interval_sec, 'temp_min' => $device->temp_min, 'temp_max' => $device->temp_max,
            'buzzer_enabled' => $device->buzzer_enabled ? 1 : 0, 'temp_monitor' => $device->temp_monitor ? 1 : 0,
        ];
        $version = $device->fresh()->schedule_version;

        $this->put("/boxes/{$device->id}", $same + ['slot_labels' => [1 => 'Sokal', 2 => '', 3 => 'Rat']])->assertSessionHasNoErrors();

        $this->assertSame([1 => 'Sokal', 2 => 'Noon', 3 => 'Rat'], $device->fresh()->slotLabels());
        $this->assertSame($version, $device->fresh()->schedule_version, 'names are only for people, the box does not need them');

        $this->put("/boxes/{$device->id}", $same + ['slot_labels' => [1 => str_repeat('x', 21)]])->assertSessionHasErrors('slot_labels.1');
    }

    public function test_the_picker_shows_the_names_and_what_each_compartment_holds(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->owner($family)->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        Device::factory()->forMember($member)->create(['slot_count' => 3]);
        Medicine::factory()->create(['member_id' => $member->id, 'name' => 'Metformin', 'slot' => 1]);
        Medicine::factory()->create(['member_id' => $member->id, 'name' => 'Aspirin', 'slot' => 1]);

        $this->actingAs($owner)->get('/medicines/create')
            ->assertOk()
            ->assertSee('Morning')
            ->assertSee('Night')
            ->assertSee('2 medicines')
            ->assertSee('Empty');
    }
}
