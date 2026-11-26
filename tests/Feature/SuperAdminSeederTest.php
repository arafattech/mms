<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_super_admin_who_can_log_in(): void
    {
        config(['smartmms.superadmin.email' => 'Boss@Example.com', 'smartmms.superadmin.password' => 'long-secret-1']);

        (new SuperAdminSeeder())->run();

        $user = User::query()->where('email', 'boss@example.com')->sole();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertNull($user->family_id);
        $this->assertTrue(Hash::check('long-secret-1', $user->password));

        $this->post('/login/system/admin', ['email' => 'boss@example.com', 'password' => 'long-secret-1'])->assertRedirect('/admin');
    }

    public function test_local_default_password_is_used_when_env_is_empty(): void
    {
        config(['smartmms.superadmin.password' => '']);

        (new SuperAdminSeeder())->run();

        $user = User::query()->where('email', 'superadmin@smartmms.test')->sole();
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_production_without_a_password_creates_nothing(): void
    {
        $this->app['env'] = 'production';
        config(['smartmms.superadmin.password' => '']);

        (new SuperAdminSeeder())->run();

        $this->assertSame(0, User::query()->count());
    }

    public function test_running_again_keeps_the_existing_password(): void
    {
        config(['smartmms.superadmin.password' => 'long-secret-1']);
        (new SuperAdminSeeder())->run();

        config(['smartmms.superadmin.password' => 'another-secret-2']);
        (new SuperAdminSeeder())->run();

        $user = User::query()->sole();
        $this->assertTrue(Hash::check('long-secret-1', $user->password));
    }

    public function test_it_does_not_take_over_a_family_login(): void
    {
        User::factory()->create(['email' => 'superadmin@smartmms.test', 'role' => User::ROLE_FAMILY_USER]);

        (new SuperAdminSeeder())->run();

        $this->assertFalse(User::query()->sole()->isSuperAdmin());
    }
}
