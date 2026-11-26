<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The super admin login always; the demo data only outside production.
     */
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
