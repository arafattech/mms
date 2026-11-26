<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\RegistrationRequest;
use App\Models\Schedule;
use App\Models\User;
use App\Services\FamilyProvisioner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAreaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create(['email' => 'admin@example.test']);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    /**
     * @return array<string, mixed>
     */
    private function familyPayload(array $overrides = []): array
    {
        return $overrides + [
            'family_name' => 'Rahman Family',
            'phone' => '01711111111',
            'address' => 'Dhaka',
            'notes' => 'Called on Sunday',
            'owner_name' => 'Rahim Rahman',
            'owner_email' => 'Rahim@Example.test',
            'password' => 'Temp-Pass-123',
        ];
    }

    // ---- access ---------------------------------------------------------------------------

    public function test_only_the_super_admin_can_open_admin_pages(): void
    {
        $owner = User::factory()->owner()->create();
        $family = Family::factory()->create();
        $device = Device::factory()->create();
        $request = RegistrationRequest::factory()->create();

        $urls = [
            '/admin', '/admin/families', '/admin/families/create', "/admin/families/{$family->id}",
            '/admin/devices', '/admin/devices/create', "/admin/devices/{$device->id}", "/admin/devices/{$device->id}/setup-sheet",
            '/admin/requests', "/admin/requests/{$request->id}", '/admin/activity',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login/system/admin');
            $this->actingAs($owner)->get($url)->assertForbidden();
            auth()->logout();
            $this->asAdmin()->get($url)->assertOk();
            auth()->logout();
        }
    }

    public function test_family_logins_cannot_post_to_admin_actions(): void
    {
        $owner = User::factory()->owner()->create();
        $family = Family::factory()->create();

        $this->actingAs($owner)->post('/admin/families', $this->familyPayload())->assertForbidden();
        $this->actingAs($owner)->patch("/admin/families/{$family->id}/active")->assertForbidden();
        $this->assertTrue($family->fresh()->active);
        $this->assertSame(0, Family::query()->where('name', 'Rahman Family')->count());
    }

    // ---- dashboard ------------------------------------------------------------------------

    public function test_dashboard_shows_totals_pending_requests_and_offline_boxes(): void
    {
        $family = Family::factory()->create(['name' => 'Karim Family']);
        $member = Member::factory()->create(['family_id' => $family->id]);
        Device::factory()->forMember($member)->online()->create(['serial' => 'SMMS-0001']);
        Device::factory()->create(['serial' => 'SMMS-0002', 'family_id' => $family->id, 'last_seen_at' => now()->subHour()]);
        Device::factory()->create(['serial' => 'SMMS-0003']); // in stock
        RegistrationRequest::factory()->count(2)->create();

        $this->asAdmin()->get('/admin')
            ->assertOk()
            ->assertSee('2 new account requests waiting')
            ->assertSee('SMMS-0002')
            ->assertDontSee('SMMS-0003')
            ->assertSee('Karim Family');
    }

    public function test_dose_counts_on_the_dashboard_have_no_medicine_details(): void
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id]);
        $medicine = Medicine::factory()->create(['member_id' => $member->id, 'name' => 'SecretMedicineName']);
        $schedule = Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $member->id]);
        DoseLog::factory()->create(['schedule_id' => $schedule->id, 'scheduled_for' => now()->subHours(2), 'status' => 'confirmed']);
        DoseLog::factory()->create(['schedule_id' => $schedule->id, 'scheduled_for' => now()->subHours(3), 'status' => 'missed']);

        foreach (['/admin', "/admin/families/{$family->id}", '/admin/activity'] as $url) {
            $this->asAdmin()->get($url)->assertOk()->assertDontSee('SecretMedicineName')->assertDontSee($member->name);
        }
    }

    // ---- families -------------------------------------------------------------------------

    public function test_creating_a_family_creates_the_owner_with_a_temporary_password(): void
    {
        $response = $this->asAdmin()->post('/admin/families', $this->familyPayload());

        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();
        $response->assertRedirect("/admin/families/{$family->id}");

        $owner = $family->owner;
        $this->assertSame('rahim@example.test', $owner->email);
        $this->assertSame(User::ROLE_FAMILY_OWNER, $owner->role);
        $this->assertTrue($owner->must_change_password);
        $this->assertTrue($owner->active);
        $this->assertTrue($family->active);
        $this->assertNotSame('Temp-Pass-123', $owner->password);
        $this->assertTrue(Hash::check('Temp-Pass-123', $owner->password));

        $this->assertTrue(ActivityLog::where('action', 'family.created')->where('family_id', $family->id)->exists());
        $this->assertTrue(ActivityLog::where('action', 'login.created')->where('family_id', $family->id)->exists());
    }

    public function test_temporary_password_is_shown_once(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();

        $this->get("/admin/families/{$family->id}")
            ->assertOk()
            ->assertSee('Login details - shown only once')
            ->assertSee('Temp-Pass-123')
            ->assertSee(route('login'), false);

        $this->get("/admin/families/{$family->id}")
            ->assertOk()
            ->assertDontSee('Temp-Pass-123')
            ->assertDontSee('shown only once');
    }

    public function test_a_password_is_made_when_the_field_is_left_empty(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload(['password' => '']));

        $plain = session('credentials.password');
        $owner = User::query()->where('email', 'rahim@example.test')->firstOrFail();

        $this->assertSame(10, strlen($plain));
        $this->assertTrue(Hash::check($plain, $owner->password));
    }

    public function test_family_form_validates_with_friendly_messages(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->asAdmin()->post('/admin/families', ['owner_email' => 'taken@example.test', 'password' => 'short'])
            ->assertSessionHasErrors([
                'family_name' => 'Please type the family name, for example "Rahman Family".',
                'owner_name' => 'Please type the name of the person who will manage the account.',
                'owner_email' => 'A login with this email already exists. Use a different email.',
                'password' => 'The temporary password needs at least 8 characters (or leave it empty to make one).',
            ]);

        $this->assertSame(0, Family::query()->count());
    }

    public function test_new_owner_must_change_the_password_at_first_login(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        auth()->logout();

        $this->post('/login', ['email' => 'rahim@example.test', 'password' => 'Temp-Pass-123'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/password/change');
    }

    public function test_family_list_search_finds_by_name_phone_and_owner_email(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        Family::factory()->create(['name' => 'Other Family', 'phone' => '01999999999']);

        $this->get('/admin/families?q=Rahman')->assertSee('Rahman Family')->assertDontSee('Other Family');
        $this->get('/admin/families?q=01999')->assertSee('Other Family')->assertDontSee('Rahman Family');
        $this->get('/admin/families?q=rahim@example')->assertSee('Rahman Family')->assertDontSee('Other Family');
        $this->get('/admin/families')->assertSee('Rahman Family')->assertSee('Other Family');
    }

    public function test_editing_a_family_updates_family_and_owner(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();

        $this->put("/admin/families/{$family->id}", [
            'family_name' => 'Rahman & Sons',
            'phone' => '01800000000',
            'owner_name' => 'Rahim R.',
            'owner_email' => 'rahim.new@example.test',
        ])->assertRedirect("/admin/families/{$family->id}");

        $this->assertSame('Rahman & Sons', $family->fresh()->name);
        $this->assertSame('rahim.new@example.test', $family->owner->fresh()->email);
        $this->assertSame('Rahim R.', $family->owner->fresh()->name);
    }

    public function test_owner_email_can_stay_the_same_but_not_clash_with_another_user(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();
        User::factory()->create(['email' => 'someone@example.test']);

        $base = ['family_name' => 'Rahman Family', 'owner_name' => 'Rahim'];

        $this->put("/admin/families/{$family->id}", $base + ['owner_email' => 'rahim@example.test'])->assertSessionHasNoErrors();
        $this->put("/admin/families/{$family->id}", $base + ['owner_email' => 'someone@example.test'])->assertSessionHasErrors('owner_email');
    }

    public function test_switching_a_family_off_blocks_logins_and_boxes_and_back_on_restores_them(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();
        $device = Device::factory()->withToken('TOKEN_FOR_TOGGLE_TEST_0123456789abcdef')->create(['family_id' => $family->id]);

        $this->patch("/admin/families/{$family->id}/active")->assertSessionHas('success');
        $this->assertFalse($family->fresh()->active);
        $this->assertTrue(ActivityLog::where('action', 'family.deactivated')->exists());
        auth()->logout();

        $this->post('/login', ['email' => 'rahim@example.test', 'password' => 'Temp-Pass-123'])->assertSessionHasErrors('email');
        $this->postJson('/api/device/sync', [], ['X-Device-Token' => 'TOKEN_FOR_TOGGLE_TEST_0123456789abcdef'])
            ->assertStatus(403)->assertExactJson(['error' => 'family_inactive']);

        $this->asAdmin()->patch("/admin/families/{$family->id}/active");
        $this->assertTrue($family->fresh()->active);
        $this->assertTrue(ActivityLog::where('action', 'family.activated')->exists());
        $this->postJson('/api/device/sync', [], ['X-Device-Token' => 'TOKEN_FOR_TOGGLE_TEST_0123456789abcdef'])->assertOk();
        $this->assertNotNull($device->fresh()->last_seen_at);
    }

    public function test_resetting_the_owner_password_makes_a_new_one(): void
    {
        $this->asAdmin()->post('/admin/families', $this->familyPayload());
        $family = Family::query()->where('name', 'Rahman Family')->firstOrFail();
        $owner = $family->owner;
        $owner->update(['must_change_password' => false]);

        $this->post("/admin/families/{$family->id}/reset-password")->assertRedirect("/admin/families/{$family->id}");

        $new = session('credentials.password');
        $owner->refresh();

        $this->assertNotNull($new);
        $this->assertNotSame('Temp-Pass-123', $new);
        $this->assertTrue(Hash::check($new, $owner->password));
        $this->assertFalse(Hash::check('Temp-Pass-123', $owner->password));
        $this->assertTrue($owner->must_change_password);
        $this->assertTrue(ActivityLog::where('action', 'family.owner_password_reset')->exists());

        $this->get("/admin/families/{$family->id}")->assertSee($new)->assertSee('shown only once');
        $this->get("/admin/families/{$family->id}")->assertDontSee($new);
    }

    public function test_forgetting_sessions_only_removes_that_users_sessions(): void
    {
        $owner = User::factory()->owner()->create();

        config(['session.driver' => 'database']);
        foreach ([['owner-1', $owner->id], ['owner-2', $owner->id], ['admin-1', $this->admin->id]] as [$id, $userId]) {
            DB::table('sessions')->insert([
                'id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1',
                'user_agent' => 'test', 'payload' => 'x', 'last_activity' => time(),
            ]);
        }

        app(FamilyProvisioner::class)->forgetSessions($owner);

        $this->assertSame(0, DB::table('sessions')->where('user_id', $owner->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->admin->id)->count());
    }

    // ---- boxes (inventory) ----------------------------------------------------------------

    public function test_create_form_suggests_the_next_serial(): void
    {
        Device::factory()->create(['serial' => 'SMMS-0007']);

        $this->asAdmin()->get('/admin/devices/create')->assertOk()->assertSee('value="SMMS-0008"', false);
    }

    public function test_creating_a_box_stores_only_the_token_hash_and_shows_the_token_once(): void
    {
        $this->asAdmin()->post('/admin/devices', [
            'serial' => 'smms-0001', 'name' => 'Medicine box', 'slot_count' => 4, 'family_id' => '',
        ])->assertRedirect();

        $device = Device::query()->where('serial', 'SMMS-0001')->firstOrFail();
        $token = session('device_token');

        $this->assertSame(40, strlen($token));
        $this->assertSame(hash('sha256', $token), $device->token_hash);
        $this->assertNull($device->family_id);
        $this->assertSame(4, $device->slot_count);
        $this->assertNotContains($token, $device->getAttributes());

        $this->get("/admin/devices/{$device->id}")->assertOk()->assertSee($token)->assertSee('shown only once');
        $this->get("/admin/devices/{$device->id}")->assertOk()->assertDontSee($token);
    }

    public function test_setup_sheet_has_everything_and_shows_the_token_only_right_after_creation(): void
    {
        config(['smartmms.website_address' => 'http://192.168.0.10:8000']);
        $family = Family::factory()->create(['name' => 'Rahman Family']);

        $this->asAdmin()->post('/admin/devices', [
            'serial' => 'SMMS-0001', 'name' => 'Box', 'slot_count' => 6, 'family_id' => $family->id,
        ]);
        $device = Device::query()->where('serial', 'SMMS-0001')->firstOrFail();
        $token = session('device_token');

        // the show page keeps the token for exactly one more page: the sheet
        $this->get("/admin/devices/{$device->id}")->assertSee($token);

        $this->get("/admin/devices/{$device->id}/setup-sheet")
            ->assertOk()
            ->assertSee('Device setup sheet')
            ->assertSee('Rahman Family')
            ->assertSee('SMMS-0001')
            ->assertSee($token)
            ->assertSee('http://192.168.0.10:8000')
            ->assertSee('Before you send this box')
            ->assertSee('Start your box in 2 steps');

        $this->get("/admin/devices/{$device->id}/setup-sheet")
            ->assertOk()
            ->assertDontSee($token)
            ->assertSee('cannot be shown again');
    }

    public function test_box_form_validates(): void
    {
        Device::factory()->create(['serial' => 'SMMS-0001']);

        $this->asAdmin()->post('/admin/devices', ['serial' => 'SMMS-0001', 'name' => '', 'slot_count' => 7])
            ->assertSessionHasErrors(['serial' => 'A box with this serial already exists.', 'name', 'slot_count']);

        $this->post('/admin/devices', ['serial' => 'bad serial!', 'name' => 'x', 'slot_count' => 0])
            ->assertSessionHasErrors(['serial', 'slot_count']);

        $this->post('/admin/devices', ['serial' => 'SMMS-0002', 'name' => 'x', 'slot_count' => 2, 'family_id' => 9999])
            ->assertSessionHasErrors('family_id');
    }

    public function test_assigning_and_moving_a_box_between_families(): void
    {
        $first = Family::factory()->create();
        $second = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $first->id]);
        $device = Device::factory()->forMember($member)->create();
        $version = $device->fresh()->schedule_version;

        $this->asAdmin()->patch("/admin/devices/{$device->id}/assign", ['family_id' => $second->id])->assertSessionHas('success');

        $device->refresh();
        $this->assertSame($second->id, $device->family_id);
        $this->assertNull($device->member_id, 'moving to another family removes the member');
        $this->assertGreaterThan($version, $device->schedule_version);

        $this->patch("/admin/devices/{$device->id}/assign", ['family_id' => ''])->assertSessionHas('success');
        $this->assertNull($device->fresh()->family_id);
        $this->assertTrue(ActivityLog::where('action', 'device.assigned')->exists());
    }

    public function test_regenerating_the_token_kills_the_old_one(): void
    {
        $device = Device::factory()->withToken('OLD_TOKEN_0123456789_abcdefghijklmnopqrstu')->create();

        $this->postJson('/api/device/sync', [], ['X-Device-Token' => 'OLD_TOKEN_0123456789_abcdefghijklmnopqrstu'])->assertOk();

        $this->asAdmin()->post("/admin/devices/{$device->id}/regenerate-token")->assertRedirect("/admin/devices/{$device->id}");
        $new = session('device_token');

        auth()->logout();
        $this->postJson('/api/device/sync', [], ['X-Device-Token' => 'OLD_TOKEN_0123456789_abcdefghijklmnopqrstu'])->assertStatus(401);
        $this->postJson('/api/device/sync', [], ['X-Device-Token' => $new])->assertOk();
        $this->assertTrue(ActivityLog::where('action', 'device.token_regenerated')->exists());
    }

    public function test_test_box_button_queues_the_test_command_for_the_next_sync(): void
    {
        $device = Device::factory()->withToken('TEST_CMD_TOKEN_0123456789_abcdefghijklmnop')->create(['sync_interval_sec' => 30]);

        $this->asAdmin()->post("/admin/devices/{$device->id}/test")
            ->assertSessionHas('success', 'Test sent. The box will beep and chase its lights within 30 seconds.');

        $this->assertSame('test', $device->fresh()->pending_command);

        $this->postJson('/api/device/sync', [], ['X-Device-Token' => 'TEST_CMD_TOKEN_0123456789_abcdefghijklmnop'])
            ->assertOk()->assertJsonPath('commands', ['test']);
    }

    public function test_deleting_a_box(): void
    {
        $device = Device::factory()->create(['serial' => 'SMMS-0009']);

        $this->asAdmin()->delete("/admin/devices/{$device->id}")->assertRedirect('/admin/devices');

        $this->assertNull(Device::query()->find($device->id));
        $this->assertTrue(ActivityLog::where('action', 'device.deleted')->exists());
    }

    public function test_inventory_list_filters(): void
    {
        $family = Family::factory()->create(['name' => 'Karim Family']);
        Device::factory()->create(['serial' => 'SMMS-1001']); // stock
        Device::factory()->create(['serial' => 'SMMS-1002', 'family_id' => $family->id, 'last_seen_at' => now()]); // online
        Device::factory()->create(['serial' => 'SMMS-1003', 'family_id' => $family->id, 'last_seen_at' => now()->subDay()]); // offline

        $this->asAdmin()->get('/admin/devices?status=stock')->assertSee('SMMS-1001')->assertDontSee('SMMS-1002')->assertDontSee('SMMS-1003');
        $this->get('/admin/devices?status=assigned')->assertDontSee('SMMS-1001')->assertSee('SMMS-1002')->assertSee('SMMS-1003');
        $this->get('/admin/devices?status=online')->assertDontSee('SMMS-1001')->assertSee('SMMS-1002')->assertDontSee('SMMS-1003');
        $this->get('/admin/devices?status=offline')->assertDontSee('SMMS-1001')->assertDontSee('SMMS-1002')->assertSee('SMMS-1003');
        $this->get('/admin/devices?q=Karim')->assertDontSee('SMMS-1001')->assertSee('SMMS-1002');
        $this->get('/admin/devices?q=1001')->assertSee('SMMS-1001')->assertDontSee('SMMS-1002');
    }

    public function test_inventory_never_shows_member_names_or_token_hashes(): void
    {
        $family = Family::factory()->create();
        $member = Member::factory()->create(['family_id' => $family->id, 'name' => 'PrivateMemberName']);
        $device = Device::factory()->forMember($member)->create();

        $this->asAdmin()->get('/admin/devices')->assertDontSee('PrivateMemberName')->assertDontSee($device->token_hash);
        $this->get("/admin/devices/{$device->id}")->assertDontSee('PrivateMemberName')->assertDontSee($device->token_hash);
    }

    // ---- account requests -----------------------------------------------------------------

    public function test_request_list_filters_by_status_and_search(): void
    {
        RegistrationRequest::factory()->create(['family_name' => 'Waiting Family']);
        RegistrationRequest::factory()->rejected()->create(['family_name' => 'Rejected Family']);
        RegistrationRequest::factory()->create(['family_name' => 'Hossain Family', 'status' => 'approved']);

        $this->asAdmin()->get('/admin/requests')->assertSee('Waiting Family')->assertDontSee('Rejected Family');
        $this->get('/admin/requests?status=rejected')->assertSee('Rejected Family')->assertDontSee('Waiting Family');
        $this->get('/admin/requests?status=approved&q=Hossain')->assertSee('Hossain Family');
        $this->get('/admin/requests?q=nomatch')->assertDontSee('Waiting Family');
    }

    public function test_approve_form_is_prefilled_from_the_request(): void
    {
        $request = RegistrationRequest::factory()->create([
            'family_name' => 'Hossain Family', 'contact_name' => 'Hasan Hossain',
            'email' => 'hasan@example.test', 'phone' => '01722222222',
        ]);

        $this->asAdmin()->get("/admin/requests/{$request->id}/approve")
            ->assertOk()
            ->assertSee('value="Hossain Family"', false)
            ->assertSee('value="Hasan Hossain"', false)
            ->assertSee('value="hasan@example.test"', false)
            ->assertSee('value="01722222222"', false);
    }

    public function test_approving_creates_the_family_and_owner_and_links_the_request(): void
    {
        $request = RegistrationRequest::factory()->create(['email' => 'hasan@example.test']);

        $this->asAdmin()->post("/admin/requests/{$request->id}/approve", $this->familyPayload([
            'family_name' => 'Hossain Family', 'owner_name' => 'Hasan Hossain', 'owner_email' => 'hasan@example.test', 'password' => '',
        ]))->assertRedirect();

        $family = Family::query()->where('name', 'Hossain Family')->firstOrFail();
        $request->refresh();

        $this->assertSame('approved', $request->status);
        $this->assertSame($family->id, $request->family_id);
        $this->assertSame($this->admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);
        $this->assertTrue($family->owner->must_change_password);
        $this->assertTrue(Hash::check(session('credentials.password'), $family->owner->password));
        $this->assertTrue(ActivityLog::where('action', 'request.approved')->exists());
    }

    public function test_a_request_cannot_be_approved_twice(): void
    {
        $request = RegistrationRequest::factory()->create();
        $payload = $this->familyPayload(['owner_email' => 'one@example.test']);

        $this->asAdmin()->post("/admin/requests/{$request->id}/approve", $payload)->assertSessionHas('success');
        $this->post("/admin/requests/{$request->id}/approve", $payload)->assertSessionHas('error', 'This request was already handled.');
        $this->get("/admin/requests/{$request->id}/approve")->assertRedirect("/admin/requests/{$request->id}");

        $this->assertSame(1, Family::query()->count());
    }

    public function test_approving_with_an_existing_email_shows_a_friendly_error(): void
    {
        User::factory()->create(['email' => 'hasan@example.test']);
        $request = RegistrationRequest::factory()->create();

        $this->asAdmin()->post("/admin/requests/{$request->id}/approve", $this->familyPayload(['owner_email' => 'hasan@example.test']))
            ->assertSessionHasErrors(['owner_email' => 'A login with this email already exists. Use a different email.']);

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(0, Family::query()->count());
    }

    public function test_rejecting_needs_a_reason_and_shows_a_message_for_the_customer(): void
    {
        $request = RegistrationRequest::factory()->create(['contact_name' => 'Hasan Hossain']);

        $this->asAdmin()->post("/admin/requests/{$request->id}/reject", [])
            ->assertSessionHasErrors(['reject_reason' => 'Please write a short reason. You can share it with the customer.']);
        $this->assertSame('pending', $request->fresh()->status);

        $this->post("/admin/requests/{$request->id}/reject", ['reject_reason' => 'We do not deliver there yet.'])
            ->assertRedirect("/admin/requests/{$request->id}");

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('We do not deliver there yet.', $request->reject_reason);
        $this->assertSame($this->admin->id, $request->reviewed_by);
        $this->assertTrue(ActivityLog::where('action', 'request.rejected')->exists());

        $this->get("/admin/requests/{$request->id}")
            ->assertSee('We do not deliver there yet.')
            ->assertSee('Hello Hasan Hossain');
    }

    public function test_a_handled_request_cannot_be_rejected_again(): void
    {
        $request = RegistrationRequest::factory()->create(['status' => 'approved']);

        $this->asAdmin()->post("/admin/requests/{$request->id}/reject", ['reject_reason' => 'x'])
            ->assertSessionHas('error');

        $this->assertSame('approved', $request->fresh()->status);
    }

    public function test_the_menu_shows_the_number_of_waiting_requests(): void
    {
        RegistrationRequest::factory()->count(3)->create();

        $this->asAdmin()->get('/admin/families')->assertSee('Account requests')->assertSee('>3</span>', false);
    }

    // ---- activity log ---------------------------------------------------------------------

    public function test_activity_log_lists_and_filters_and_hides_medical_details(): void
    {
        $family = Family::factory()->create(['name' => 'Karim Family']);
        $member = Member::factory()->create(['family_id' => $family->id]);
        Device::factory()->create(['serial' => 'SMMS-4242', 'family_id' => $family->id]);
        Medicine::factory()->create(['member_id' => $member->id, 'name' => 'HiddenMedicine', 'slot' => 1]);

        $this->asAdmin()->get('/admin/activity')
            ->assertOk()
            ->assertSee('Family account created')
            ->assertSee('Box created')
            ->assertSee('serial: SMMS-4242')
            ->assertSee('Medicine added')
            ->assertDontSee('HiddenMedicine');

        $this->get('/admin/activity?group=device')->assertSee('Box created')->assertDontSee('Medicine added');
        $this->get('/admin/activity?q=Karim')->assertSee('Karim Family');
        $this->get('/admin/activity?q=Nobody')->assertDontSee('Box created');
    }

    public function test_activity_log_is_paginated(): void
    {
        for ($i = 0; $i < 35; $i++) {
            ActivityLog::record('device.created', ['serial' => 'SMMS-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)]);
        }

        $this->asAdmin()->get('/admin/activity')->assertOk()->assertSee('page=2', false);
        $this->get('/admin/activity?page=2')->assertOk();
    }

    public function test_admin_times_are_shown_in_the_company_timezone(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 20:30:00', 'UTC'));
        ActivityLog::record('device.created', ['serial' => 'SMMS-0001']);

        // 20:30 UTC = 26 Nov 02:30 in Dhaka
        $this->asAdmin()->get('/admin/activity')->assertSee('26 Nov 2026, 02:30');
    }
}
