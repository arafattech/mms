<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FamilyLoginsTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private User $owner;

    private User $relative;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create(['name' => 'Rahim Rahman', 'email' => 'owner@example.test']);
        $this->relative = User::factory()->familyUser($this->family)->create(['name' => 'Karim', 'email' => 'karim@example.test']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + ['name' => 'Salma Rahman', 'email' => 'Salma@Example.test', 'password' => 'Temp-Pass-123'];
    }

    // ---- the page -------------------------------------------------------------------------

    public function test_the_owner_sees_the_family_logins(): void
    {
        User::factory()->owner(Family::factory()->create())->create(['name' => 'Stranger Owner', 'email' => 'stranger@example.test']);

        $this->actingAs($this->owner)->get('/logins')
            ->assertOk()
            ->assertSee('Rahim Rahman')
            ->assertSee('owner@example.test')
            ->assertSee('Owner')
            ->assertSee('You')
            ->assertSee('Karim')
            ->assertSee('Relative')
            ->assertDontSee('Stranger Owner');
    }

    public function test_the_owners_own_login_has_no_buttons_but_relatives_have(): void
    {
        $html = $this->actingAs($this->owner)->get('/logins')->getContent();

        $this->assertSame(1, substr_count($html, 'action="'.route('logins.toggle', $this->relative).'"'));
        $this->assertStringNotContainsString('action="'.route('logins.toggle', $this->owner).'"', $html);
        $this->assertStringNotContainsString('action="'.route('logins.reset', $this->owner).'"', $html);
    }

    public function test_the_menu_item_shows_for_the_owner_only(): void
    {
        $this->actingAs($this->owner)->get('/dashboard')->assertSee(route('logins.index'), false)->assertSee('Family logins');
        $this->actingAs($this->relative)->get('/dashboard')->assertOk()->assertDontSee(route('logins.index'), false);
    }

    public function test_a_relative_cannot_use_any_login_page(): void
    {
        $this->actingAs($this->relative);

        $this->get('/logins')->assertForbidden();
        $this->get('/logins/create')->assertForbidden();
        $this->post('/logins', $this->payload())->assertForbidden();
        $this->patch("/logins/{$this->relative->id}/toggle")->assertForbidden();
        $this->post("/logins/{$this->owner->id}/reset-password")->assertForbidden();

        $this->assertSame(0, User::query()->where('email', 'salma@example.test')->count());
        $this->assertTrue($this->owner->fresh()->active);
    }

    public function test_guests_and_the_company_have_no_access(): void
    {
        $this->get('/logins')->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/logins')->assertForbidden();
        $this->post('/logins', $this->payload())->assertForbidden();
    }

    // ---- create ---------------------------------------------------------------------------

    public function test_the_owner_makes_a_login_for_a_relative(): void
    {
        $this->actingAs($this->owner)->get('/logins/create')->assertOk()->assertSee('Temporary password');

        $this->post('/logins', $this->payload())->assertRedirect('/logins');

        $login = User::query()->where('email', 'salma@example.test')->firstOrFail();
        $this->assertSame('Salma Rahman', $login->name);
        $this->assertSame(User::ROLE_FAMILY_USER, $login->role);
        $this->assertSame($this->family->id, $login->family_id);
        $this->assertTrue($login->active);
        $this->assertTrue($login->must_change_password);
        $this->assertNotSame('Temp-Pass-123', $login->password);
        $this->assertTrue(Hash::check('Temp-Pass-123', $login->password));
        $this->assertTrue(ActivityLog::where('action', 'login.created')->where('family_id', $this->family->id)->where('details->email', 'salma@example.test')->exists());
    }

    public function test_the_role_and_family_cannot_be_chosen_from_the_form(): void
    {
        $other = Family::factory()->create();

        $this->actingAs($this->owner)->post('/logins', $this->payload(['role' => 'family_owner', 'family_id' => $other->id, 'active' => 0]));

        $login = User::query()->where('email', 'salma@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_FAMILY_USER, $login->role);
        $this->assertSame($this->family->id, $login->family_id);
        $this->assertTrue($login->active);
    }

    public function test_the_login_details_are_shown_once_with_a_message_to_send(): void
    {
        $this->actingAs($this->owner)->post('/logins', $this->payload());

        $this->get('/logins')
            ->assertSee('Login details - shown only once')
            ->assertSee('Temp-Pass-123')
            ->assertSee('salma@example.test')
            ->assertSee('Here is your login for the '.$this->family->name.' SmartMMS account.')
            ->assertSee(route('login'), false);

        $this->get('/logins')->assertDontSee('Temp-Pass-123')->assertDontSee('shown only once');
    }

    public function test_an_empty_password_is_made_for_you(): void
    {
        $this->actingAs($this->owner)->post('/logins', $this->payload(['password' => '']));

        $plain = session('credentials.password');
        $login = User::query()->where('email', 'salma@example.test')->firstOrFail();

        $this->assertSame(10, strlen($plain));
        $this->assertTrue(Hash::check($plain, $login->password));
    }

    public function test_the_form_validates_with_friendly_messages(): void
    {
        $this->actingAs($this->owner)->post('/logins', [])->assertSessionHasErrors([
            'name' => 'Please type the name of your relative.',
            'email' => 'Please type the email they will log in with.',
        ]);

        $this->post('/logins', $this->payload(['email' => 'karim@example.test']))
            ->assertSessionHasErrors(['email' => 'A login with this email already exists. Use a different email.']);
        $this->post('/logins', $this->payload(['email' => 'nope']))->assertSessionHasErrors(['email' => 'That does not look like an email address.']);
        $this->post('/logins', $this->payload(['password' => 'short']))->assertSessionHasErrors('password');
    }

    public function test_the_new_relative_logs_in_and_must_choose_a_password(): void
    {
        $this->actingAs($this->owner)->post('/logins', $this->payload());
        auth()->logout();

        $this->post('/login', ['email' => 'salma@example.test', 'password' => 'Temp-Pass-123'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/password/change');
    }

    // ---- switch off and on ----------------------------------------------------------------

    public function test_switching_a_login_off_logs_them_out_and_blocks_them(): void
    {
        $this->actingAs($this->owner)->patch("/logins/{$this->relative->id}/toggle")
            ->assertSessionHas('success', "Karim's login is switched off. They are logged out and cannot log in until you switch it on.");

        $this->assertFalse($this->relative->fresh()->active);
        $this->assertTrue(ActivityLog::where('action', 'login.disabled')->exists());

        auth()->logout();
        $this->post('/login', ['email' => 'karim@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This login is switched off. Please contact support.']);
    }

    public function test_a_switched_off_relative_with_an_open_session_is_thrown_out_on_the_next_click(): void
    {
        $this->actingAs($this->relative)->get('/dashboard')->assertOk();

        $this->relative->update(['active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_switching_a_login_on_again(): void
    {
        $this->relative->update(['active' => false]);

        $this->actingAs($this->owner)->get('/logins')->assertSee('Switched off')->assertSee('Switch on');
        $this->patch("/logins/{$this->relative->id}/toggle")->assertSessionHas('success', 'Karim can log in again.');

        $this->assertTrue($this->relative->fresh()->active);
        $this->assertTrue(ActivityLog::where('action', 'login.enabled')->exists());
    }

    // ---- new password ---------------------------------------------------------------------

    public function test_a_new_temporary_password_replaces_the_old_one(): void
    {
        $this->relative->update(['must_change_password' => false]);

        $this->actingAs($this->owner)->post("/logins/{$this->relative->id}/reset-password")->assertRedirect('/logins');

        $new = session('credentials.password');
        $this->relative->refresh();

        $this->assertNotNull($new);
        $this->assertTrue(Hash::check($new, $this->relative->password));
        $this->assertFalse(Hash::check('password', $this->relative->password));
        $this->assertTrue($this->relative->must_change_password);
        $this->assertTrue(ActivityLog::where('action', 'login.password_reset')->exists());

        $this->get('/logins')->assertSee($new)->assertSee('Karim');
        $this->get('/logins')->assertDontSee($new);
    }

    // ---- who can be managed ---------------------------------------------------------------

    public function test_the_owner_cannot_switch_off_or_reset_their_own_login_or_another_owner(): void
    {
        $otherFamilyOwner = User::factory()->owner(Family::factory()->create())->create();
        $otherRelative = User::factory()->familyUser($otherFamilyOwner->family)->create();

        $this->actingAs($this->owner);

        foreach ([$this->owner, $otherFamilyOwner, $otherRelative] as $target) {
            $this->patch("/logins/{$target->id}/toggle")->assertForbidden();
            $this->post("/logins/{$target->id}/reset-password")->assertForbidden();
        }

        $this->assertTrue($this->owner->fresh()->active);
        $this->assertTrue($otherRelative->fresh()->active);
    }

    public function test_a_relative_is_a_relative_everywhere_else_too(): void
    {
        // can use the family area ...
        $this->actingAs($this->relative)->get('/members')->assertOk();
        $this->get('/medicines')->assertRedirect('/members/create');
        // ... but not the company area
        $this->get('/admin')->assertForbidden();
    }
}
