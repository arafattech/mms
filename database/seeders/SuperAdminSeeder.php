<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The company (super admin) login. Safe on a live server: the email and password come from .env
 * (SUPERADMIN_NAME, SUPERADMIN_EMAIL, SUPERADMIN_PASSWORD). Running it again never changes an
 * existing password; use "php artisan smartmms:create-admin <email> --reset" for that.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) config('smartmms.superadmin.email')));
        $password = (string) config('smartmms.superadmin.password');
        $production = app()->environment('production');

        if ($production && $password === '') {
            $this->command?->error('Set SUPERADMIN_PASSWORD in .env before seeding the super admin on a live server.');

            return;
        }

        // Local default only. On a live server the password has to come from .env.
        $password = $password === '' ? 'password' : $password;

        if (strlen($password) < 8) {
            $this->command?->error('SUPERADMIN_PASSWORD needs at least 8 characters.');

            return;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $this->command?->warn($existing->isSuperAdmin()
                ? "Super admin {$email} already exists. Password left unchanged."
                : "{$email} belongs to a family login. Pick another SUPERADMIN_EMAIL.");

            return;
        }

        User::query()->create([
            'name' => (string) config('smartmms.superadmin.name'),
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
            'active' => true,
            'must_change_password' => false,
        ]);

        $this->command?->info("Super admin ready: {$email}  (log in at /login/system/admin)");
    }
}
