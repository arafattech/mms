<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FamilyWifiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'family_id' => null]);
    }

    /**
     * @return array{0: Family, 1: Device, 2: string}
     */
    private function boxOfFamily(): array
    {
        $family = Family::factory()->create();
        $token = 'TOKEN_'.bin2hex(random_bytes(8));
        $device = Device::factory()->withToken($token)->create(['family_id' => $family->id]);

        return [$family, $device, $token];
    }

    public function test_admin_saves_the_wifi_and_it_is_stored_encrypted(): void
    {
        [$family] = $this->boxOfFamily();

        $this->actingAs($this->admin())
            ->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'Rahman Home', 'wifi_password' => 'sunshine-123'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $family->refresh();
        $this->assertSame('Rahman Home', $family->wifi_ssid);
        $this->assertSame('sunshine-123', $family->wifi_password);
        $this->assertStringNotContainsString('sunshine-123', (string) DB::table('families')->where('id', $family->id)->value('wifi_password'));
        $this->assertArrayNotHasKey('wifi_password', $family->toArray());
    }

    public function test_the_box_gets_the_wifi_with_its_config_and_other_boxes_do_not(): void
    {
        [$family, , $token] = $this->boxOfFamily();
        [, , $otherToken] = $this->boxOfFamily();
        $family->forceFill(['wifi_ssid' => 'Rahman Home', 'wifi_password' => 'sunshine-123'])->save();

        $this->postJson('/api/device/sync', ['schedule_version' => 0], ['X-Device-Token' => $token])
            ->assertOk()
            ->assertJsonPath('config.wifi_ssid', 'Rahman Home')
            ->assertJsonPath('config.wifi_password', 'sunshine-123');

        $this->postJson('/api/device/sync', ['schedule_version' => 0], ['X-Device-Token' => $otherToken])
            ->assertOk()
            ->assertJsonMissingPath('config.wifi_ssid')
            ->assertJsonMissingPath('config.wifi_password');
    }

    public function test_a_family_without_wifi_gets_the_same_config_as_before(): void
    {
        [, , $token] = $this->boxOfFamily();

        $keys = array_keys($this->postJson('/api/device/sync', [], ['X-Device-Token' => $token])->assertOk()->json('config'));

        $this->assertSame(['tz_offset_min', 'slot_count', 'snooze_minutes', 'missed_after_minutes', 'sync_interval_sec', 'buzzer_enabled', 'temp_monitor', 'temp_min', 'temp_max'], $keys);
    }

    public function test_an_empty_name_removes_the_wifi(): void
    {
        [$family] = $this->boxOfFamily();
        $family->forceFill(['wifi_ssid' => 'Rahman Home', 'wifi_password' => 'sunshine-123'])->save();

        $this->actingAs($this->admin())->put(route('admin.families.wifi', $family), ['wifi_ssid' => '', 'wifi_password' => ''])->assertSessionHas('success');

        $family->refresh();
        $this->assertNull($family->wifi_ssid);
        $this->assertNull($family->wifi_password);
    }

    public function test_bad_wifi_values_are_refused(): void
    {
        [$family] = $this->boxOfFamily();
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.families.wifi', $family), ['wifi_ssid' => str_repeat('a', 33), 'wifi_password' => 'sunshine-123'])->assertSessionHasErrors('wifi_ssid');
        $this->actingAs($admin)->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'Home', 'wifi_password' => 'short'])->assertSessionHasErrors('wifi_password');
        $this->actingAs($admin)->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'Home', 'wifi_password' => str_repeat('p', 64)])->assertSessionHasErrors('wifi_password');
        $this->assertNull($family->refresh()->wifi_ssid);
    }

    public function test_an_open_wifi_without_password_is_allowed(): void
    {
        [$family, , $token] = $this->boxOfFamily();

        $this->actingAs($this->admin())->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'Cafe Open', 'wifi_password' => ''])->assertSessionHasNoErrors();

        $this->postJson('/api/device/sync', [], ['X-Device-Token' => $token])->assertJsonPath('config.wifi_password', '');
    }

    public function test_the_activity_log_never_holds_the_name_or_password(): void
    {
        [$family] = $this->boxOfFamily();

        $this->actingAs($this->admin())->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'Rahman Home', 'wifi_password' => 'sunshine-123']);

        $row = ActivityLog::query()->where('action', 'family.wifi_updated')->sole();
        $this->assertStringNotContainsString('sunshine', json_encode($row->details));
        $this->assertStringNotContainsString('Rahman Home', json_encode($row->details));
    }

    public function test_only_the_company_can_set_it_and_the_page_shows_the_form(): void
    {
        [$family] = $this->boxOfFamily();
        $owner = User::factory()->create(['role' => User::ROLE_FAMILY_OWNER, 'family_id' => $family->id]);

        $this->actingAs($owner)->put(route('admin.families.wifi', $family), ['wifi_ssid' => 'X', 'wifi_password' => 'sunshine-123'])->assertForbidden();
        $this->assertNull($family->refresh()->wifi_ssid);

        $this->actingAs($this->admin())->get(route('admin.families.show', $family))->assertOk()->assertSee('Home Wi-Fi for the boxes');
    }
}
