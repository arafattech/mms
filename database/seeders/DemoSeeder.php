<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\DoseLog;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\RegistrationRequest;
use App\Models\Schedule;
use App\Models\User;
use App\Services\DoseLogGenerator;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Database\Seeder;

/**
 * Demo data: the company login (via SuperAdminSeeder), the "Rahman Family" with three members and three boxes,
 * medicines and two weeks of history, plus two account requests.
 *
 * DEMO ONLY: the passwords and the father's device token are public. It refuses to run in production.
 */
class DemoSeeder extends Seeder
{
    public const FATHERS_DEVICE_TOKEN = 'DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab';

    private const PASSWORD = 'password';

    /** Dhaka, +06:00 (what the boxes use). */
    private const TZ_OFFSET = 360;

    private CarbonTimeZone $timezone;

    /**
     * @var array<string, string> serial => plain token, printed at the end
     */
    private array $tokens = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder has public passwords and must not run in production.');

            return;
        }

        if (User::query()->where('email', 'owner@smartmms.test')->exists()) {
            $this->command?->warn('Demo data is already there. Run "php artisan migrate:fresh --seed" for a clean start.');

            return;
        }

        $this->timezone = CarbonTimeZone::createFromMinuteOffset(self::TZ_OFFSET);

        // The same history every time the demo is rebuilt.
        mt_srand(20261125);

        $admin = $this->company();
        [$family, $owner] = $this->family();
        [$mother, $father, $child] = $this->members($family);
        $this->boxes($family, $mother, $father, $child);
        $this->medicines($mother, $father, $child);

        // Today's and tomorrow's doses, then what already happened (this week and today).
        app(DoseLogGenerator::class)->generateAll();
        $this->history();
        $this->glucose($father, $owner);
        $this->requests($admin);

        $this->report();
    }

    /**
     * The company login is made by SuperAdminSeeder (the demo only uses it, e.g. as the reviewer of a request).
     */
    private function company(): User
    {
        $this->call(SuperAdminSeeder::class);

        return User::query()
            ->where('email', strtolower(trim((string) config('smartmms.superadmin.email'))))
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->firstOrFail();
    }

    /**
     * @return array{0: Family, 1: User}
     */
    private function family(): array
    {
        $family = Family::query()->create([
            'name' => 'Rahman Family',
            'phone' => '+880 1711-000111',
            'address' => 'House 12, Road 4, Dhanmondi, Dhaka',
            'notes' => 'Demo family.',
            'active' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Rahim Rahman',
            'email' => 'owner@smartmms.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_FAMILY_OWNER,
            'family_id' => $family->id,
            'active' => true,
            'must_change_password' => false,
        ]);

        User::query()->create([
            'name' => 'Salma Rahman',
            'email' => 'relative@smartmms.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_FAMILY_USER,
            'family_id' => $family->id,
            'active' => true,
            'must_change_password' => false,
        ]);

        return [$family, $owner];
    }

    /**
     * @return array{0: Member, 1: Member, 2: Member} mother, father, child
     */
    private function members(Family $family): array
    {
        $mother = Member::query()->create([
            'family_id' => $family->id, 'name' => 'Rahima', 'relation' => 'mother', 'age' => 62,
            'type' => Member::TYPE_GENERAL, 'color' => '#e11d48',
        ]);

        $father = Member::query()->create([
            'family_id' => $family->id, 'name' => 'Karim', 'relation' => 'father', 'age' => 66,
            'type' => Member::TYPE_DIABETIC, 'diabetes_type' => 'type2',
            'glucose_low' => 70, 'glucose_high' => 180, 'color' => '#006699',
            'notes' => 'Type 2 diabetes since 2018.',
        ]);

        $child = Member::query()->create([
            'family_id' => $family->id, 'name' => 'Tanvir', 'relation' => 'child', 'age' => 9,
            'type' => Member::TYPE_GENERAL, 'color' => '#16a34a',
        ]);

        return [$mother, $father, $child];
    }

    private function boxes(Family $family, Member $mother, Member $father, Member $child): void
    {
        $this->box('SMMS-0001', $family, $mother);
        $fathersBox = $this->box('SMMS-0002', $family, $father, self::FATHERS_DEVICE_TOKEN);
        $this->box('SMMS-0003', $family, $child);

        // A box in the company's stock, to try "assign to a family" in the admin area.
        $this->box('SMMS-0004', null, null);

        // The father's box has already talked to the website, so the Diabetes page shows a temperature.
        $fathersBox->update([
            'last_seen_at' => now(), 'last_ip' => '192.168.0.52', 'last_rssi' => -58, 'fw_version' => '2.1.0',
            'mac' => 'A1B2C3D4E5F6', 'last_temp_c' => 5.2, 'time_valid' => true,
        ]);
    }

    private function box(string $serial, ?Family $family, ?Member $member, ?string $plainToken = null): Device
    {
        $device = new Device([
            'serial' => $serial,
            'name' => 'Medicine box',
            'slot_count' => 4,
            'family_id' => $family?->id,
            'member_id' => $member?->id,
            'tz_offset_min' => self::TZ_OFFSET,
        ]);

        if ($plainToken !== null) {
            $device->token_hash = Device::hashToken($plainToken);
        } else {
            $plainToken = $device->issueToken();
        }

        $device->save();
        $this->tokens[$serial] = $plainToken;

        return $device;
    }

    private function medicines(Member $mother, Member $father, Member $child): void
    {
        // Mother
        $this->medicine($mother, ['name' => 'Losartan', 'strength' => '50 mg', 'slot' => 1, 'instructions' => 'For blood pressure'], [
            ['08:00', '1 tablet', null, Schedule::MEAL_AFTER],
        ]);
        $this->medicine($mother, ['name' => 'Vitamin D', 'strength' => '1000 IU', 'slot' => 2], [
            ['21:00', '1 capsule', null, Schedule::MEAL_ANY],
        ]);

        // Father (diabetic)
        $this->medicine($father, ['name' => 'Metformin', 'strength' => '500 mg', 'slot' => 1], [
            ['08:00', '1 tablet', null, Schedule::MEAL_AFTER],
            ['20:00', '1 tablet', null, Schedule::MEAL_AFTER],
        ]);
        $this->medicine($father, ['name' => 'Insulin rapid', 'kind' => Medicine::KIND_INSULIN, 'insulin_type' => 'rapid', 'slot' => 2], [
            ['07:45', '8 units', 8.0, Schedule::MEAL_BEFORE],
            ['13:00', '8 units', 8.0, Schedule::MEAL_BEFORE],
            ['19:45', '8 units', 8.0, Schedule::MEAL_BEFORE],
        ]);
        $this->medicine($father, ['name' => 'Insulin long', 'kind' => Medicine::KIND_INSULIN, 'insulin_type' => 'long', 'slot' => 3], [
            ['22:00', '20 units', 20.0, Schedule::MEAL_ANY],
        ]);

        // Child
        $this->medicine($child, ['name' => 'Vitamin C', 'strength' => '100 mg', 'slot' => 1], [
            ['09:00', '1 tablet', null, Schedule::MEAL_ANY],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array{0: string, 1: string, 2: ?float, 3: string}>  $times  [HH:MM, dose text, insulin units, meal]
     */
    private function medicine(Member $member, array $attributes, array $times): void
    {
        $medicine = Medicine::query()->create($attributes + [
            'member_id' => $member->id, 'kind' => Medicine::KIND_ORAL, 'active' => true,
        ]);

        foreach ($times as [$time, $dose, $units, $meal]) {
            $schedule = new Schedule([
                'member_id' => $member->id,
                'medicine_id' => $medicine->id,
                'time' => $time.':00',
                'days_mask' => Schedule::ALL_DAYS_MASK,
                'dose_text' => $dose,
                'insulin_units' => $units,
                'meal_relation' => $meal,
                'enabled' => true,
            ]);

            // Saved two weeks ago, so every dose time of today counts as due (see DoseLogGenerator).
            $schedule->created_at = now()->subDays(14);
            $schedule->updated_at = now()->subDays(14);
            $schedule->save();
        }
    }

    /**
     * Last 7 days of doses (mostly taken) and the doses of today that already passed.
     */
    private function history(): void
    {
        $today = Carbon::now($this->timezone)->startOfDay();

        foreach (Schedule::query()->with('medicine')->get() as $schedule) {
            for ($back = 7; $back >= 0; $back--) {
                $date = $today->copy()->subDays($back);
                $due = Carbon::parse($date->toDateString().' '.$schedule->timeHm(), $this->timezone)->utc();

                if ($due->gt(now())) {
                    continue; // still to come
                }

                $roll = mt_rand(1, 100);
                $status = $roll <= 86 ? DoseLog::STATUS_CONFIRMED : ($roll <= 94 ? DoseLog::STATUS_MISSED : DoseLog::STATUS_CONFIRMED);
                $snoozes = $status === DoseLog::STATUS_CONFIRMED && $roll > 94 ? 0 : ($roll % 7 === 0 ? 1 : 0);

                // One missed dose today for the child, so the board shows an alert.
                if ($back === 0 && $schedule->medicine->name === 'Vitamin C') {
                    $status = DoseLog::STATUS_MISSED;
                    $snoozes = 0;
                }

                $log = DoseLog::query()->firstOrNew(['schedule_id' => $schedule->id, 'scheduled_for' => $due]);
                $log->member_id = $schedule->member_id;
                $log->status = $status;
                $log->snooze_count = $snoozes;
                $log->confirmed_at = $status === DoseLog::STATUS_CONFIRMED ? $due->copy()->addMinutes(mt_rand(1, 12)) : null;
                $log->save();
            }
        }
    }

    /**
     * Two weeks of readings for the father: fasting, before lunch, after dinner, bedtime.
     */
    private function glucose(Member $father, User $owner): void
    {
        $today = Carbon::now($this->timezone)->startOfDay();

        $slots = [
            ['06:45', 'fasting', 95, 155],
            ['13:00', 'before_meal', 90, 160],
            ['16:30', 'after_meal', 120, 230],
            ['22:15', 'bedtime', 100, 190],
        ];

        $last = null;

        for ($back = 13; $back >= 0; $back--) {
            foreach ($slots as [$time, $context, $min, $max]) {
                $at = Carbon::parse($today->copy()->subDays($back)->toDateString().' '.$time, $this->timezone)->utc();

                if ($at->gt(now()->subHour())) {
                    continue;
                }

                // Mostly in range, now and then a low or a high.
                $value = mt_rand($min, $max);
                $roll = mt_rand(1, 100);
                if ($roll <= 4) {
                    $value = mt_rand(58, 68);
                }

                $last = GlucoseReading::query()->create([
                    'member_id' => $father->id,
                    'value_mgdl' => $value,
                    'measured_at' => $at,
                    'context' => $context,
                    'note' => $roll >= 97 ? 'After a long walk' : null,
                    'entered_by' => $owner->id,
                ]);
            }
        }

        // The newest reading is in range, so the demo board starts calm (the history has lows and highs).
        $last?->update(['value_mgdl' => 128]);
    }

    private function requests(User $admin): void
    {
        RegistrationRequest::query()->create([
            'family_name' => 'Hossain Family',
            'contact_name' => 'Hasan Hossain',
            'email' => 'hasan@example.test',
            'phone' => '+880 1722-222222',
            'address' => 'Agrabad, Chattogram',
            'member_count' => 3,
            'message' => 'We need boxes for my parents and our child. My father has diabetes.',
            'status' => RegistrationRequest::STATUS_PENDING,
            'ip' => '203.0.113.10',
        ]);

        RegistrationRequest::query()->create([
            'family_name' => 'Demo Rejected Family',
            'contact_name' => 'Nadia Karim',
            'email' => 'nadia@example.test',
            'phone' => '+880 1733-333333',
            'address' => 'Sylhet',
            'member_count' => 2,
            'message' => null,
            'status' => RegistrationRequest::STATUS_REJECTED,
            'reject_reason' => 'We do not deliver to this area yet. We will call you when we do.',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subDay(),
            'ip' => '203.0.113.11',
        ]);
    }

    private function report(): void
    {
        if ($this->command === null) {
            return;
        }

        $this->command->newLine();
        $this->command->info('Demo data is ready. Demo only: these passwords and tokens are public.');

        $this->command->table(['Who', 'Log in at', 'Email', 'Password'], [
            ['Company (super admin)', '/login/system/admin', (string) config('smartmms.superadmin.email'), config('smartmms.superadmin.password') ?: self::PASSWORD],
            ['Family owner (Rahim)', '/login', 'owner@smartmms.test', self::PASSWORD],
            ['Relative (Salma)', '/login', 'relative@smartmms.test', self::PASSWORD],
        ]);

        $owners = ['SMMS-0001' => 'Rahima (mother)', 'SMMS-0002' => 'Karim (father, diabetic)', 'SMMS-0003' => 'Tanvir (child)', 'SMMS-0004' => 'in stock, no family'];

        $this->command->table(['Box', 'For', 'Device token (X-Device-Token)'], collect($this->tokens)->map(
            fn (string $token, string $serial) => [$serial, $owners[$serial] ?? '', $token]
        )->values()->all());
    }
}
