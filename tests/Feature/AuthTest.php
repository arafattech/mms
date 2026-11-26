<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $attributes = []): User
    {
        return User::factory()->owner()->create($attributes + ['email' => 'owner@example.test']);
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->superAdmin()->create($attributes + ['email' => 'admin@example.test']);
    }

    public function test_login_pages_are_reachable_for_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/login/system/admin')->assertOk()->assertSee('Company login');
    }

    public function test_public_home_does_not_link_to_the_admin_login(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/login/system/admin')->assertSee(route('login'), false);
    }

    public function test_family_owner_can_log_in_at_login(): void
    {
        $this->owner();

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Family board');
    }

    public function test_email_is_case_insensitive_and_trimmed(): void
    {
        $this->owner();

        $this->post('/login', ['email' => '  Owner@Example.TEST ', 'password' => 'password'])
            ->assertRedirect('/dashboard');
    }

    public function test_family_user_can_log_in_at_login(): void
    {
        $family = Family::factory()->create();
        User::factory()->familyUser($family)->create(['email' => 'relative@example.test']);

        $this->post('/login', ['email' => 'relative@example.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');
    }

    public function test_family_owner_cannot_log_in_at_the_admin_login(): void
    {
        $this->owner();

        $this->from('/login/system/admin')
            ->post('/login/system/admin', ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertRedirect('/login/system/admin')
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);

        $this->assertGuest();
    }

    public function test_super_admin_can_log_in_at_admin_login_only(): void
    {
        $this->admin();

        $this->from('/login')
            ->post('/login', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);
        $this->assertGuest();

        $this->post('/login/system/admin', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/admin')->assertOk()->assertSee('Company admin');
    }

    public function test_wrong_password_and_unknown_email_show_the_same_message(): void
    {
        $this->owner();

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'nope'])
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'nope'])
            ->assertSessionHasErrors(['email' => 'Wrong email or password.']);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_is_throttled_after_five_wrong_tries(): void
    {
        $this->owner();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'owner@example.test', 'password' => 'wrong']);
        }

        $response = $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many tries', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_throttle_buckets_are_separate_for_each_login_page(): void
    {
        $this->owner();
        $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'owner@example.test', 'password' => 'wrong']);
        }

        $this->post('/login/system/admin', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_session_id_changes_after_login(): void
    {
        $this->owner();

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_guests_are_sent_to_the_right_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/login/system/admin');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/password/change')->assertRedirect('/login');
    }

    public function test_roles_cannot_open_the_other_area(): void
    {
        $this->actingAs($this->owner())->get('/admin')->assertForbidden();

        $this->actingAs($this->admin())->get('/dashboard')->assertForbidden();
    }

    public function test_logged_in_users_visiting_a_login_page_go_home(): void
    {
        $this->actingAs($this->owner())->get('/login')->assertRedirect('/dashboard');

        $this->actingAs($this->admin())->get('/login/system/admin')->assertRedirect('/admin');
    }

    public function test_logout_sends_each_role_to_its_own_login_page(): void
    {
        $this->actingAs($this->owner())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($this->admin())->post('/logout')->assertRedirect('/login/system/admin');
        $this->assertGuest();
    }

    public function test_inactive_login_cannot_log_in(): void
    {
        $this->owner(['active' => false]);

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This login is switched off. Please contact support.']);
        $this->assertGuest();
    }

    public function test_inactive_family_cannot_log_in(): void
    {
        $family = Family::factory()->inactive()->create();
        User::factory()->owner($family)->create(['email' => 'owner@example.test']);

        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This family account is switched off. Please contact support.']);
        $this->assertGuest();
    }

    public function test_deactivating_a_family_logs_out_users_who_are_already_in(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get('/dashboard')->assertOk();

        $owner->family->update(['active' => false]);

        $this->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_disabling_a_login_logs_the_user_out(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/dashboard')->assertOk();

        $owner->update(['active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_temporary_password_forces_a_password_change(): void
    {
        $owner = $this->owner(['must_change_password' => true]);

        $this->actingAs($owner)->get('/dashboard')->assertRedirect('/password/change');

        $this->get('/password/change')->assertOk()->assertSee('temporary password');
    }

    public function test_changing_the_password_clears_the_forced_change(): void
    {
        $owner = $this->owner(['must_change_password' => true]);

        $this->actingAs($owner)
            ->put('/password/change', [
                'current_password' => 'password',
                'password' => 'a-new-secret-1',
                'password_confirmation' => 'a-new-secret-1',
            ])
            ->assertRedirect('/dashboard');

        $owner->refresh();
        $this->assertFalse($owner->must_change_password);
        $this->assertTrue(password_verify('a-new-secret-1', $owner->password));
        $this->get('/dashboard')->assertOk();
    }

    public function test_password_change_validates_input(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->put('/password/change', [
            'current_password' => 'wrong',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['current_password', 'password']);

        $this->put('/password/change', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['password' => 'Your new password must be different from the current one.']);
    }

    public function test_super_admin_can_change_password_too(): void
    {
        $admin = $this->admin(['must_change_password' => true]);

        $this->actingAs($admin)->get('/admin')->assertRedirect('/password/change');

        $this->put('/password/change', [
            'current_password' => 'password',
            'password' => 'another-secret-2',
            'password_confirmation' => 'another-secret-2',
        ])->assertRedirect('/admin');
    }

    public function test_error_pages_are_friendly(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('We could not find that page');

        $this->actingAs($this->owner())->get('/admin')
            ->assertForbidden()
            ->assertSee('You cannot open this page');
    }
}
