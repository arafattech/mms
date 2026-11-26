<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_family_login_sees_and_changes_the_name(): void
    {
        $family = Family::factory()->create(['name' => 'Rahman Family']);
        $user = User::factory()->familyUser($family)->create(['name' => 'Karim', 'email' => 'karim@example.test']);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('value="Karim"', false)
            ->assertSee('karim@example.test')
            ->assertSee('Rahman Family')
            ->assertSee('Relative')
            ->assertSee('Change password')
            ->assertSee(route('password.change'), false)
            ->assertDontSee('name="email"', false);

        $this->put('/profile', ['name' => '  Karim Uddin  '])->assertRedirect('/profile')->assertSessionHas('success', 'Your name was saved.');

        $this->assertSame('Karim Uddin', $user->fresh()->name);
        $this->assertSame('karim@example.test', $user->fresh()->email);
    }

    public function test_the_email_role_and_family_cannot_be_changed_from_the_profile(): void
    {
        $user = User::factory()->familyUser()->create(['email' => 'karim@example.test']);
        $otherFamily = Family::factory()->create();

        $this->actingAs($user)->put('/profile', ['name' => 'Karim', 'email' => 'hacker@example.test', 'role' => 'super_admin', 'family_id' => $otherFamily->id, 'active' => 0]);

        $fresh = $user->fresh();
        $this->assertSame('karim@example.test', $fresh->email);
        $this->assertSame(User::ROLE_FAMILY_USER, $fresh->role);
        $this->assertSame($user->family_id, $fresh->family_id);
        $this->assertTrue($fresh->active);
    }

    public function test_the_name_is_required(): void
    {
        $user = User::factory()->owner()->create(['name' => 'Rahim']);

        $this->actingAs($user)->put('/profile', ['name' => ''])->assertSessionHasErrors(['name' => 'Please type your name.']);
        $this->put('/profile', ['name' => str_repeat('a', 300)])->assertSessionHasErrors('name');

        $this->assertSame('Rahim', $user->fresh()->name);
    }

    public function test_the_company_login_has_a_profile_in_its_own_layout(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Company Admin']);

        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee('Company admin')        // the admin sidebar
            ->assertSee('value="Company Admin"', false);

        $this->put('/profile', ['name' => 'Chief Admin'])->assertRedirect('/profile');
        $this->assertSame('Chief Admin', $admin->fresh()->name);
    }

    public function test_the_menu_links_to_the_profile_for_both_areas(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($owner)->get('/dashboard')->assertSee(route('profile.edit'), false)->assertSee('Profile');
        $this->actingAs($admin)->get('/admin')->assertSee(route('profile.edit'), false)->assertSee('Profile');
    }

    public function test_guests_go_to_the_login_and_a_temporary_password_comes_first(): void
    {
        $this->get('/profile')->assertRedirect('/login');

        $user = User::factory()->owner()->mustChangePassword()->create();
        $this->actingAs($user)->get('/profile')->assertRedirect('/password/change');
    }
}
