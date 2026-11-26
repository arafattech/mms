<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_company_admin_who_can_log_in(): void
    {
        $this->artisan('smartmms:create-admin', ['email' => 'Boss@Example.test', '--name' => 'The Boss', '--password' => 'a-strong-pass-1'])
            ->expectsOutputToContain('Company admin boss@example.test created')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'boss@example.test')->sole();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->role);
        $this->assertSame('The Boss', $admin->name);
        $this->assertNull($admin->family_id);
        $this->assertTrue($admin->active);
        $this->assertTrue(Hash::check('a-strong-pass-1', $admin->password));
        $this->assertNotSame('a-strong-pass-1', $admin->password);

        $this->post('/login/system/admin', ['email' => 'boss@example.test', 'password' => 'a-strong-pass-1'])->assertRedirect('/admin');
    }

    public function test_it_asks_for_the_missing_details(): void
    {
        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test'])
            ->expectsQuestion('Password (at least 8 characters)', 'typed-secret-1')
            ->expectsQuestion('Type the password again', 'typed-secret-1')
            ->expectsQuestion('Full name', 'Asked Name')
            ->assertSuccessful();

        $this->assertSame('Asked Name', User::query()->where('email', 'boss@example.test')->value('name'));
    }

    public function test_it_refuses_a_short_password_a_mismatch_and_a_bad_email(): void
    {
        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test', '--password' => 'short'])
            ->expectsOutputToContain('at least 8 characters')->assertFailed();

        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test'])
            ->expectsQuestion('Password (at least 8 characters)', 'first-password-1')
            ->expectsQuestion('Type the password again', 'second-password-2')
            ->expectsOutputToContain('not the same')->assertFailed();

        $this->artisan('smartmms:create-admin', ['email' => 'not-an-email', '--password' => 'long-enough-1'])
            ->expectsOutputToContain('does not look like an email')->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_an_existing_admin_is_not_overwritten_unless_reset_is_given(): void
    {
        $admin = User::factory()->superAdmin()->create(['email' => 'boss@example.test']);

        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test', '--password' => 'brand-new-pass-1'])
            ->expectsOutputToContain('--reset')->assertFailed();
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));

        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test', '--password' => 'brand-new-pass-1', '--reset' => true])
            ->expectsOutputToContain('New password saved')->assertSuccessful();
        $this->assertTrue(Hash::check('brand-new-pass-1', $admin->fresh()->password));
        $this->assertSame(1, User::query()->count());
    }

    public function test_reset_also_switches_a_disabled_admin_back_on_and_clears_a_forced_change(): void
    {
        $admin = User::factory()->superAdmin()->mustChangePassword()->create(['email' => 'boss@example.test', 'active' => false]);

        $this->artisan('smartmms:create-admin', ['email' => 'boss@example.test', '--password' => 'brand-new-pass-1', '--reset' => true])->assertSuccessful();

        $admin->refresh();
        $this->assertTrue($admin->active);
        $this->assertFalse($admin->must_change_password);
    }

    public function test_a_family_login_is_never_turned_into_an_admin(): void
    {
        $owner = User::factory()->owner()->create(['email' => 'owner@example.test']);

        $this->artisan('smartmms:create-admin', ['email' => 'owner@example.test', '--password' => 'long-enough-1', '--reset' => true])
            ->expectsOutputToContain('belongs to a family login')->assertFailed();

        $this->assertSame(User::ROLE_FAMILY_OWNER, $owner->fresh()->role);
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));
    }
}
