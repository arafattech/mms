<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\RegistrationRequest;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-25 12:00 UTC = 18:00 in Dhaka: morning doses are past, evening doses are still to come
        Carbon::setTestNow(Carbon::parse('2026-11-25 12:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function seedDemo(): void
    {
        $this->seed(DemoSeeder::class);
    }

    /**
     * Same as a fresh database for this test (migrate:fresh cannot run inside the test transaction).
     */
    private function emptyEverything(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (['activity_logs', 'dose_logs', 'device_events', 'glucose_readings', 'schedules', 'medicines', 'devices', 'registration_requests', 'members', 'users', 'families'] as $table) {
            DB::table($table)->delete();
        }

        Schema::enableForeignKeyConstraints();
    }

    public function test_the_default_seeder_builds_the_demo_family(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Family::query()->count());
        $this->assertSame('Rahman Family', Family::query()->sole()->name);
        $this->assertSame(3, Member::query()->count());
        $this->assertSame(4, Device::query()->count());
        $this->assertSame(3, User::query()->count());
    }

    public function test_the_logins_work_with_the_documented_passwords(): void
    {
        $this->seedDemo();

        $admin = User::query()->where('email', 'superadmin@smartmms.test')->firstOrFail();
        $owner = User::query()->where('email', 'owner@smartmms.test')->firstOrFail();
        $relative = User::query()->where('email', 'relative@smartmms.test')->firstOrFail();

        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->role);
        $this->assertNull($admin->family_id);
        $this->assertSame(User::ROLE_FAMILY_OWNER, $owner->role);
        $this->assertSame(User::ROLE_FAMILY_USER, $relative->role);
        $this->assertSame($owner->family_id, $relative->family_id);

        foreach ([$admin, $owner, $relative] as $user) {
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertNotSame('password', $user->password);
            $this->assertFalse($user->must_change_password);
            $this->assertTrue($user->active);
        }

        $this->post('/login/system/admin', ['email' => 'superadmin@smartmms.test', 'password' => 'password'])->assertRedirect('/admin');
        auth()->logout();
        $this->post('/login', ['email' => 'owner@smartmms.test', 'password' => 'password'])->assertRedirect('/dashboard');
        auth()->logout();
        $this->post('/login', ['email' => 'relative@smartmms.test', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_three_members_each_with_their_own_box_and_one_is_diabetic(): void
    {
        $this->seedDemo();

        $mother = Member::query()->where('relation', 'mother')->firstOrFail();
        $father = Member::query()->where('relation', 'father')->firstOrFail();
        $child = Member::query()->where('relation', 'child')->firstOrFail();

        $this->assertFalse($mother->isDiabetic());
        $this->assertFalse($child->isDiabetic());
        $this->assertTrue($father->isDiabetic());
        $this->assertSame('type2', $father->diabetes_type);
        $this->assertSame([70, 180], [$father->glucose_low, $father->glucose_high]);

        foreach (['SMMS-0001' => $mother, 'SMMS-0002' => $father, 'SMMS-0003' => $child] as $serial => $member) {
            $box = Device::query()->where('serial', $serial)->firstOrFail();
            $this->assertSame($member->id, $box->member_id);
            $this->assertSame($member->family_id, $box->family_id);
            $this->assertSame(4, $box->slot_count);
            $this->assertSame(360, $box->tz_offset_min);
        }

        $stock = Device::query()->where('serial', 'SMMS-0004')->firstOrFail();
        $this->assertNull($stock->family_id);
        $this->assertNull($stock->member_id);
    }

    public function test_only_token_hashes_are_stored_and_the_fathers_token_works(): void
    {
        $this->seedDemo();

        $box = Device::query()->where('serial', 'SMMS-0002')->firstOrFail();
        $this->assertSame(hash('sha256', DemoSeeder::FATHERS_DEVICE_TOKEN), $box->token_hash);
        $this->assertSame('DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab', DemoSeeder::FATHERS_DEVICE_TOKEN);
        $this->assertSame(0, Device::query()->where('token_hash', 'like', '%DEMO_DEVICE%')->count());
        $this->assertSame(4, Device::query()->distinct()->count('token_hash'), 'every box has its own token');

        $response = $this->postJson('/api/device/sync', ['fw' => '2.1.0', 'schedule_version' => 0, 'events' => []], [
            'X-Device-Token' => 'DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab',
        ])->assertOk();

        $this->assertSame(4, $response->json('config.slot_count'));
        $this->assertSame(
            ['07:45', '08:00', '13:00', '19:45', '20:00', '22:00'],
            collect($response->json('schedules'))->pluck('time')->all()
        );
        $this->assertSame([2, 1, 2, 2, 1, 3], collect($response->json('schedules'))->pluck('slot')->all());
        $this->assertSame(['insulin', 'oral', 'insulin', 'insulin', 'oral', 'insulin'], collect($response->json('schedules'))->pluck('kind')->all());
    }

    public function test_medicines_follow_the_spec_and_the_slot_rule(): void
    {
        $this->seedDemo();

        $father = Member::query()->where('relation', 'father')->firstOrFail();

        $metformin = Medicine::query()->where('member_id', $father->id)->where('name', 'Metformin')->firstOrFail();
        $rapid = Medicine::query()->where('member_id', $father->id)->where('name', 'Insulin rapid')->firstOrFail();
        $long = Medicine::query()->where('member_id', $father->id)->where('name', 'Insulin long')->firstOrFail();

        $this->assertSame([1, 'oral'], [$metformin->slot, $metformin->kind]);
        $this->assertSame([2, 'insulin', 'rapid'], [$rapid->slot, $rapid->kind, $rapid->insulin_type]);
        $this->assertSame([3, 'insulin', 'long'], [$long->slot, $long->kind, $long->insulin_type]);

        $rapidSchedule = Schedule::query()->where('medicine_id', $rapid->id)->orderBy('time')->first();
        $this->assertEquals(8.0, $rapidSchedule->insulin_units);
        $this->assertSame('before_meal', $rapidSchedule->meal_relation);

        $longSchedule = Schedule::query()->where('medicine_id', $long->id)->sole();
        $this->assertSame('22:00', $longSchedule->timeHm());
        $this->assertEquals(20.0, $longSchedule->insulin_units);

        // 1 or 2 oral medicines for the mother and the child
        foreach (['mother', 'child'] as $relation) {
            $member = Member::query()->where('relation', $relation)->firstOrFail();
            $medicines = Medicine::query()->where('member_id', $member->id)->get();
            $this->assertGreaterThanOrEqual(1, $medicines->count());
            $this->assertLessThanOrEqual(2, $medicines->count());
            $this->assertTrue($medicines->every(fn ($medicine) => $medicine->kind === 'oral'));
        }

        // no compartment is used twice by one member, and all fit in the 4-compartment boxes
        foreach (Member::query()->get() as $member) {
            $slots = Medicine::query()->where('member_id', $member->id)->where('active', true)->pluck('slot');
            $this->assertSame($slots->unique()->count(), $slots->count(), "{$member->name} has a duplicate compartment");
            $this->assertTrue($slots->every(fn ($slot) => $slot >= 1 && $slot <= 4));
        }
    }

    public function test_two_weeks_of_glucose_readings_for_the_father_only(): void
    {
        $this->seedDemo();

        $father = Member::query()->where('relation', 'father')->firstOrFail();
        $readings = GlucoseReading::query()->orderBy('measured_at')->get();

        $this->assertTrue($readings->every(fn ($reading) => $reading->member_id === $father->id));
        $this->assertGreaterThan(40, $readings->count());
        $this->assertTrue($readings->every(fn ($reading) => $reading->value_mgdl >= 50 && $reading->value_mgdl <= 260));
        $this->assertTrue($readings->every(fn ($reading) => $reading->measured_at->lte(now())), 'nothing in the future');
        $this->assertGreaterThanOrEqual(13, $readings->first()->measured_at->diffInDays(now()));
        $this->assertSame(128, $readings->last()->value_mgdl, 'the newest reading is in range');
        $this->assertTrue($readings->every(fn ($reading) => $reading->entered_by !== null));

        $contexts = $readings->pluck('context')->unique()->sort()->values()->all();
        $this->assertSame(['after_meal', 'bedtime', 'before_meal', 'fasting'], $contexts);
    }

    public function test_doses_exist_for_today_and_a_week_back_and_nothing_is_wrongly_open_or_in_the_future(): void
    {
        $this->seedDemo();

        $this->assertGreaterThan(50, DoseLog::query()->count());

        // everything that was due before now is decided (taken or missed), never left open
        $this->assertSame(0, DoseLog::query()->whereIn('status', ['pending', 'snoozed'])->where('scheduled_for', '<=', now())->count());

        // later today and tomorrow are still pending, and nothing in the future is already taken or missed
        $this->assertGreaterThan(0, DoseLog::query()->where('status', 'pending')->where('scheduled_for', '>', now())->count());
        $this->assertSame(0, DoseLog::query()->whereIn('status', ['confirmed', 'missed'])->where('scheduled_for', '>', now())->count());

        $this->assertGreaterThan(30, DoseLog::query()->where('status', 'confirmed')->count());
        $this->assertGreaterThan(0, DoseLog::query()->where('status', 'missed')->count());
        $this->assertSame(0, DoseLog::query()->where('status', 'confirmed')->whereNull('confirmed_at')->count());
    }

    public function test_the_sweeper_leaves_the_seeded_doses_alone(): void
    {
        $this->seedDemo();
        $before = DoseLog::query()->orderBy('id')->pluck('status', 'id')->all();

        $this->artisan('doses:sweep')->expectsOutputToContain('Marked 0');

        $this->assertSame($before, DoseLog::query()->orderBy('id')->pluck('status', 'id')->all());
    }

    public function test_the_family_board_shows_the_demo_day_with_one_alert(): void
    {
        $this->seedDemo();
        $owner = User::query()->where('email', 'owner@smartmms.test')->firstOrFail();

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rahima')
            ->assertSee('Karim')
            ->assertSee('Tanvir')
            ->assertSee('Insulin rapid')
            ->assertSee('Slot 3')
            ->assertSee('Tanvir missed 1 dose today.')
            ->assertDontSee('last glucose was');
    }

    public function test_the_demo_data_is_the_same_every_time_it_is_built(): void
    {
        $this->seedDemo();
        $first = GlucoseReading::query()->orderBy('measured_at')->pluck('value_mgdl')->all();
        $firstStatuses = DoseLog::query()->orderBy('scheduled_for')->orderBy('schedule_id')->pluck('status')->all();

        $this->emptyEverything();
        $this->seedDemo();

        $this->assertSame($first, GlucoseReading::query()->orderBy('measured_at')->pluck('value_mgdl')->all());
        $this->assertSame($firstStatuses, DoseLog::query()->orderBy('scheduled_for')->orderBy('schedule_id')->pluck('status')->all());
    }

    public function test_two_account_requests_one_waiting_and_one_rejected(): void
    {
        $this->seedDemo();

        $pending = RegistrationRequest::query()->where('status', 'pending')->sole();
        $this->assertSame('Hossain Family', $pending->family_name);
        $this->assertNull($pending->reviewed_by);

        $rejected = RegistrationRequest::query()->where('status', 'rejected')->sole();
        $this->assertNotNull($rejected->reject_reason);
        $this->assertSame(User::query()->where('email', 'superadmin@smartmms.test')->value('id'), $rejected->reviewed_by);

        $admin = User::query()->where('email', 'superadmin@smartmms.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin')->assertSee('1 new account request waiting');
    }

    public function test_every_page_opens_with_the_demo_data(): void
    {
        $this->seedDemo();
        $admin = User::query()->where('email', 'superadmin@smartmms.test')->firstOrFail();
        $owner = User::query()->where('email', 'owner@smartmms.test')->firstOrFail();
        $father = Member::query()->where('relation', 'father')->firstOrFail();
        $device = Device::query()->where('serial', 'SMMS-0002')->firstOrFail();

        $this->actingAs($owner);
        foreach (['/dashboard', '/members', '/medicines', "/medicines?member={$father->id}", '/medicines/create', '/boxes', "/boxes/{$device->id}/edit", '/history', '/history/export',
            '/diabetes', "/diabetes/{$father->id}", "/diabetes/{$father->id}/glucose", "/diabetes/{$father->id}/insulin", "/diabetes/{$father->id}/glucose/export", '/logins', '/profile'] as $url) {
            $response = $this->get($url);
            $url === '/diabetes' ? $response->assertRedirect() : $response->assertOk();
            if (str_contains($url, 'export')) {
                $response->streamedContent();
            }
        }

        auth()->logout();
        $this->actingAs($admin);
        $familyId = Family::query()->value('id');
        $requestId = RegistrationRequest::query()->value('id');

        foreach (['/admin', '/admin/families', "/admin/families/{$familyId}", '/admin/devices', "/admin/devices/{$device->id}", '/admin/requests', "/admin/requests/{$requestId}", '/admin/activity', '/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->seedDemo();
        $counts = [User::count(), Family::count(), Member::count(), Device::count(), Medicine::count(), Schedule::count(), DoseLog::count(), GlucoseReading::count()];

        $this->seedDemo();

        $this->assertSame($counts, [User::count(), Family::count(), Member::count(), Device::count(), Medicine::count(), Schedule::count(), DoseLog::count(), GlucoseReading::count()]);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Called directly: "db:seed" itself asks for a confirmation in production.
        app(DemoSeeder::class)->run();

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Device::query()->count());
    }
}
