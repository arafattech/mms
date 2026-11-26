<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoxesPageTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'BOXES_TEST_TOKEN_0123456789_abcdefghijklmnop';

    private Family $family;

    private User $owner;

    private User $relative;

    private Member $member;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->relative = User::factory()->familyUser($this->family)->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahim', 'color' => '#e11d48']);
        $this->device = Device::factory()->forMember($this->member)->withToken(self::TOKEN)->online()->create([
            'serial' => 'SMMS-0001', 'slot_count' => 4, 'fw_version' => '2.1.0', 'last_rssi' => -58, 'last_temp_c' => 5.2, 'time_valid' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(array $overrides = []): array
    {
        return $overrides + [
            'tz_offset_min' => 360,
            'snooze_minutes' => 10,
            'missed_after_minutes' => 45,
            'sync_interval_sec' => 30,
            'buzzer_enabled' => '1',
            'temp_monitor' => '1',
            'temp_min' => 2,
            'temp_max' => 8,
        ];
    }

    // ---- the page -------------------------------------------------------------------------

    public function test_it_lists_only_the_familys_boxes_with_live_status(): void
    {
        Device::factory()->create(['serial' => 'SMMS-9999']);                                                        // company stock
        Device::factory()->create(['serial' => 'SMMS-8888', 'family_id' => Family::factory()->create()->id]);        // other family

        $this->actingAs($this->relative)->get('/boxes')
            ->assertOk()
            ->assertSee('SMMS-0001')
            ->assertSee("Rahim's box", false)
            ->assertSee('4 compartments')
            ->assertSee('Online')
            ->assertSee('2.1.0')
            ->assertSee('Strong (-58 dBm)')
            ->assertSee('Correct')
            ->assertSee('5.2 °C')
            ->assertSee('In range')
            ->assertSee('safe: 2.0 to 30.0 °C')
            ->assertSee('Settings')
            ->assertSee('Test box')
            ->assertDontSee('SMMS-9999')
            ->assertDontSee('SMMS-8888');
    }

    public function test_temperature_and_connection_states_are_explained(): void
    {
        $this->device->update(['last_temp_c' => 41.0]);
        $this->actingAs($this->owner)->get('/boxes')->assertSee('Out of range');

        $this->device->update(['temp_alarm' => true]);
        $this->get('/boxes')->assertSee('Alarm');

        $this->device->update(['temp_alarm' => false, 'temp_monitor' => false]);
        $this->get('/boxes')->assertSee('Not watched');

        $this->device->update(['last_temp_c' => null, 'temp_monitor' => true]);
        $this->get('/boxes')->assertSee('No reading yet');

        $this->device->update(['last_seen_at' => now()->subHours(3), 'time_valid' => false, 'last_rssi' => -90]);
        $this->get('/boxes')->assertSee('Offline - last seen 3 hours ago')->assertSee('Not set yet')->assertSee('Very weak (-90 dBm)');
    }

    public function test_the_guides_show_the_start_steps_buttons_and_lights(): void
    {
        $this->actingAs($this->owner)->get('/boxes')
            ->assertSee('Start your box at home')
            ->assertSee('We already put your home Wi-Fi in it')
            ->assertSee('The two buttons')
            ->assertSee('Hold both buttons for 15 seconds')
            ->assertSee('What the lights mean')
            ->assertSee('Red, double blink')
            ->assertSee('Yellow, blinking fast');
    }

    public function test_the_connect_guide_is_open_while_a_box_has_never_connected(): void
    {
        $html = $this->actingAs($this->owner)->get('/boxes')->getContent();
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*open[^>]*>\s*<summary[^>]*>\s*<span>📶/u', $html);

        Device::factory()->create(['family_id' => $this->family->id, 'serial' => 'SMMS-0002']);

        $html = $this->get('/boxes')->getContent();
        $this->assertMatchesRegularExpression('/<details[^>]*open[^>]*>\s*<summary[^>]*>\s*<span>📶/u', $html);
    }

    public function test_the_token_is_never_shown(): void
    {
        $this->actingAs($this->owner)->get('/boxes')->assertDontSee(self::TOKEN)->assertDontSee($this->device->token_hash);
        $this->get("/boxes/{$this->device->id}/edit")->assertDontSee(self::TOKEN)->assertDontSee($this->device->token_hash);
    }

    public function test_a_family_without_boxes_is_told_who_to_call(): void
    {
        $empty = User::factory()->owner(Family::factory()->create())->create();

        $this->actingAs($empty)->get('/boxes')->assertOk()->assertSee('No boxes yet')->assertSee(config('smartmms.support_phone'));
    }

    // ---- settings -------------------------------------------------------------------------

    public function test_the_settings_form_shows_the_saved_values(): void
    {
        $this->device->update(['tz_offset_min' => 330, 'snooze_minutes' => 7, 'missed_after_minutes' => 50, 'sync_interval_sec' => 90, 'buzzer_enabled' => false, 'temp_min' => 3.5, 'temp_max' => 9.0]);

        $this->actingAs($this->relative)->get("/boxes/{$this->device->id}/edit")
            ->assertOk()
            ->assertSee('UTC+05:30 · India, Sri Lanka')
            ->assertSee('value="7"', false)
            ->assertSee('value="50"', false)
            ->assertSee('value="90"', false)
            ->assertSee('value="3.5"', false)
            ->assertSee('value="9.0"', false)
            ->assertSee('Check the label of your medicine');

        $html = $this->get("/boxes/{$this->device->id}/edit")->getContent();
        $this->assertDoesNotMatchRegularExpression('/name="buzzer_enabled"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/name="temp_monitor"[^>]*checked/', $html);
    }

    public function test_saving_settings_changes_the_box_and_raises_its_schedule_version(): void
    {
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->relative)->put("/boxes/{$this->device->id}", $this->settings([
            'tz_offset_min' => 330, 'snooze_minutes' => 7, 'buzzer_enabled' => null, 'temp_min' => 2.5, 'temp_max' => 9,
        ]))->assertRedirect('/boxes')->assertSessionHas('success', 'Settings saved. SMMS-0001 will use them within 30 seconds.');

        $device = $this->device->fresh();
        $this->assertSame(330, $device->tz_offset_min);
        $this->assertSame(7, $device->snooze_minutes);
        $this->assertSame(45, $device->missed_after_minutes);
        $this->assertSame(30, $device->sync_interval_sec);
        $this->assertFalse($device->buzzer_enabled);
        $this->assertTrue($device->temp_monitor);
        $this->assertSame(2.5, $device->temp_min);
        $this->assertSame(9.0, $device->temp_max);
        $this->assertGreaterThan($version, $device->schedule_version);
    }

    public function test_the_box_receives_the_new_settings_with_its_next_sync(): void
    {
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->owner)->put("/boxes/{$this->device->id}", $this->settings([
            'tz_offset_min' => 300, 'snooze_minutes' => 12, 'buzzer_enabled' => null, 'temp_monitor' => null, 'temp_min' => 3, 'temp_max' => 7.5,
        ]));

        $response = $this->postJson('/api/device/sync', ['schedule_version' => $version], ['X-Device-Token' => self::TOKEN])->assertOk();

        $config = $response->json('config');
        $this->assertSame(300, $config['tz_offset_min']);
        $this->assertSame(12, $config['snooze_minutes']);
        $this->assertSame(45, $config['missed_after_minutes']);
        $this->assertSame(30, $config['sync_interval_sec']);
        $this->assertFalse($config['buzzer_enabled']);
        $this->assertFalse($config['temp_monitor']);
        $this->assertSame(3.0, $config['temp_min']);
        $this->assertSame(7.5, $config['temp_max']);
        $this->assertGreaterThan($version, $response->json('schedule_version'));
    }

    public function test_an_unchanged_save_does_not_raise_the_version(): void
    {
        $this->actingAs($this->owner)->put("/boxes/{$this->device->id}", $this->settings(['snooze_minutes' => 10]));
        $version = $this->device->fresh()->schedule_version;

        $this->put("/boxes/{$this->device->id}", $this->settings(['snooze_minutes' => 10]))->assertRedirect('/boxes');

        $this->assertSame($version, $this->device->fresh()->schedule_version);
    }

    public function test_settings_are_validated_with_friendly_messages(): void
    {
        $url = "/boxes/{$this->device->id}";

        $this->actingAs($this->owner)->put($url, $this->settings(['tz_offset_min' => 999]))->assertSessionHasErrors(['tz_offset_min' => 'Please choose a timezone from the list.']);
        $this->put($url, $this->settings(['snooze_minutes' => 0]))->assertSessionHasErrors(['snooze_minutes' => 'Snooze can be 1 to 30 minutes.']);
        $this->put($url, $this->settings(['snooze_minutes' => 31]))->assertSessionHasErrors('snooze_minutes');
        $this->put($url, $this->settings(['missed_after_minutes' => 2]))->assertSessionHasErrors('missed_after_minutes');
        $this->put($url, $this->settings(['snooze_minutes' => 20, 'missed_after_minutes' => 20]))
            ->assertSessionHasErrors(['missed_after_minutes' => 'The "missed after" time must be longer than the snooze time.']);
        $this->put($url, $this->settings(['sync_interval_sec' => 5]))->assertSessionHasErrors(['sync_interval_sec' => 'The box can check in every 15 to 600 seconds.']);
        $this->put($url, $this->settings(['temp_min' => 8, 'temp_max' => 8]))->assertSessionHasErrors(['temp_max' => 'The highest temperature must be more than the lowest.']);
        $this->put($url, $this->settings(['temp_min' => -50]))->assertSessionHasErrors('temp_min');
        $this->put($url, $this->settings(['temp_max' => 99]))->assertSessionHasErrors('temp_max');
        $this->put($url, [])->assertSessionHasErrors(['tz_offset_min', 'snooze_minutes', 'missed_after_minutes', 'sync_interval_sec', 'temp_min', 'temp_max']);

        $this->assertSame(5, $this->device->fresh()->snooze_minutes, 'nothing was saved');
    }

    public function test_a_timezone_set_by_the_company_that_is_not_in_the_list_is_kept(): void
    {
        $this->device->update(['tz_offset_min' => 195]);

        $this->actingAs($this->owner)->get("/boxes/{$this->device->id}/edit")->assertSee('UTC+03:15');
        $this->put("/boxes/{$this->device->id}", $this->settings(['tz_offset_min' => 195]))->assertSessionHasNoErrors();
        $this->assertSame(195, $this->device->fresh()->tz_offset_min);
    }

    // ---- give and take --------------------------------------------------------------------

    public function test_a_box_without_a_member_can_be_given_to_a_member_who_has_none(): void
    {
        $free = Device::factory()->create(['family_id' => $this->family->id, 'serial' => 'SMMS-0002']);
        $second = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);

        $this->actingAs($this->relative)->get('/boxes')->assertSee('Give this box to')->assertSee('Rahima');

        $this->patch("/boxes/{$free->id}/assign", ['member_id' => $second->id])
            ->assertSessionHas('success', 'SMMS-0002 now belongs to Rahima.');

        $this->assertSame($second->id, $free->fresh()->member_id);
        $this->assertTrue(ActivityLog::where('action', 'device.assigned')->exists());
    }

    public function test_a_member_who_already_has_a_box_or_belongs_to_another_family_is_refused(): void
    {
        $free = Device::factory()->create(['family_id' => $this->family->id, 'serial' => 'SMMS-0002']);
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id]);

        $this->actingAs($this->owner)->patch("/boxes/{$free->id}/assign", ['member_id' => $this->member->id])
            ->assertSessionHas('error', 'Rahim already has a box.');
        $this->patch("/boxes/{$free->id}/assign", ['member_id' => $stranger->id])
            ->assertSessionHasErrors(['member_id' => 'Please choose one of your family members.']);
        $this->patch("/boxes/{$free->id}/assign", [])->assertSessionHasErrors(['member_id' => 'Please choose who gets this box.']);

        $this->assertNull($free->fresh()->member_id);
    }

    public function test_only_the_owner_can_take_a_box_away(): void
    {
        $version = $this->device->fresh()->schedule_version;

        $this->actingAs($this->relative)->get('/boxes')->assertDontSee('Take away from');
        $this->patch("/boxes/{$this->device->id}/unassign")->assertForbidden();
        $this->assertSame($this->member->id, $this->device->fresh()->member_id);

        $this->actingAs($this->owner)->get('/boxes')->assertSee('Take away from Rahim');
        $this->patch("/boxes/{$this->device->id}/unassign")->assertSessionHas('success', "SMMS-0001 is no longer Rahim's box. You can give it to someone else.");

        $device = $this->device->fresh();
        $this->assertNull($device->member_id);
        $this->assertSame($this->family->id, $device->family_id);
        $this->assertGreaterThan($version, $device->schedule_version);
    }

    public function test_test_box_from_the_boxes_page(): void
    {
        $this->actingAs($this->relative)->post("/boxes/{$this->device->id}/test")->assertSessionHas('success');

        $this->get('/boxes')->assertSee('Test is waiting for the box');
        $this->assertSame('test', $this->device->fresh()->pending_command);
    }

    // ---- other families and the company ---------------------------------------------------

    public function test_another_familys_box_gives_a_403_for_every_action(): void
    {
        $foreign = Device::factory()->create(['family_id' => Family::factory()->create()->id, 'snooze_minutes' => 5]);
        $stock = Device::factory()->create();

        foreach ([$foreign, $stock] as $box) {
            $this->actingAs($this->owner)->get("/boxes/{$box->id}/edit")->assertForbidden();
            $this->put("/boxes/{$box->id}", $this->settings())->assertForbidden();
            $this->patch("/boxes/{$box->id}/assign", ['member_id' => $this->member->id])->assertForbidden();
            $this->patch("/boxes/{$box->id}/unassign")->assertForbidden();
            $this->post("/boxes/{$box->id}/test")->assertForbidden();
        }

        $this->assertSame(5, $foreign->fresh()->snooze_minutes);
    }

    public function test_guests_and_the_company_cannot_open_the_boxes_pages(): void
    {
        $this->get('/boxes')->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/boxes')->assertForbidden();
        $this->get("/boxes/{$this->device->id}/edit")->assertForbidden();
        $this->put("/boxes/{$this->device->id}", $this->settings())->assertForbidden();
    }

    public function test_the_menu_item_appears(): void
    {
        $this->actingAs($this->owner)->get('/dashboard')->assertSee(route('boxes.index'), false)->assertSee('Boxes');
    }
}
