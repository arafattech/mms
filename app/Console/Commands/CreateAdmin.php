<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'smartmms:create-admin
                            {email : Login email of the company administrator}
                            {--name= : Full name (asked if left out)}
                            {--password= : Password (asked, hidden, if left out)}
                            {--reset : Set a new password for an existing administrator}';

    protected $description = 'Create a company (super admin) login, or reset its password. Use this on a live server, where the demo data is never installed.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error('That does not look like an email address.');

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null && ! $existing->isSuperAdmin()) {
            $this->error('This email already belongs to a family login. Use another email for the company login.');

            return self::FAILURE;
        }

        if ($existing !== null && ! $this->option('reset')) {
            $this->error('A company login with this email already exists. Add --reset to set a new password.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->askForPassword();

        if (strlen((string) $password) < 8) {
            $this->error('The password needs at least 8 characters.');

            return self::FAILURE;
        }

        if ($existing !== null) {
            $existing->forceFill(['password' => $password, 'must_change_password' => false, 'active' => true])->save();
            $this->info("New password saved for {$email}.");

            return self::SUCCESS;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Full name', 'Company Admin')));

        User::query()->create([
            'name' => $name === '' ? 'Company Admin' : $name,
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
            'active' => true,
            'must_change_password' => false,
        ]);

        $this->info("Company admin {$email} created. Log in at ".url('/login/system/admin'));

        return self::SUCCESS;
    }

    private function askForPassword(): string
    {
        $password = (string) $this->secret('Password (at least 8 characters)');
        $again = (string) $this->secret('Type the password again');

        if ($password !== $again) {
            $this->error('The two passwords are not the same.');

            return '';
        }

        return $password;
    }
}
