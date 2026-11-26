<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'family_name' => 'Hossain Family',
            'contact_name' => 'Hasan Hossain',
            'email' => 'Hasan@Example.test',
            'phone' => '+880 1722-222222',
            'address' => 'Dhaka',
            'member_count' => 3,
            'message' => 'My father has diabetes.',
        ];
    }

    // ---- pages ----------------------------------------------------------------------------

    public function test_every_public_page_loads_for_guests(): void
    {
        $expect = [
            '/' => 'Never miss a dose',
            '/how-it-works' => 'How SmartMMS works',
            '/why-smartmms' => 'Why a family needs SmartMMS',
            '/support' => 'Real people, real help',
            '/faq' => 'Questions and answers',
            '/request-account' => 'Request an account',
        ];

        foreach ($expect as $url => $text) {
            $this->get($url)->assertOk()->assertSee($text);
        }
    }

    public function test_no_public_page_mentions_the_admin_login(): void
    {
        foreach (['/', '/how-it-works', '/why-smartmms', '/support', '/faq', '/request-account', '/login'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('/login/system/admin')->assertDontSee('Company login');
        }
    }

    public function test_header_links_to_login_and_request_for_guests(): void
    {
        $this->get('/')->assertSee(route('login'), false)->assertSee(route('site.request'), false);
    }

    public function test_header_offers_the_dashboard_to_logged_in_users(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($owner)->get('/')->assertSee('Go to my dashboard')->assertSee(route('dashboard'), false);

        $this->actingAs($admin)->get('/')->assertSee('Go to my dashboard')->assertSee(route('admin.dashboard'), false);
    }

    public function test_how_it_works_explains_setup_buttons_and_lights(): void
    {
        $this->get('/how-it-works')
            ->assertSee('We set up the Wi-Fi for you')
            ->assertSee('Plug in at home')
            ->assertSee('Hold both for 15 seconds')
            ->assertSee('Red double blink')
            ->assertSee('does not calculate or recommend insulin doses');
    }

    public function test_support_and_footer_use_the_configured_contacts(): void
    {
        config([
            'smartmms.support_phone' => '+880 1711-123456',
            'smartmms.support_whatsapp' => '+880 1711-654321',
            'smartmms.support_email' => 'help@example.test',
            'smartmms.support_hours' => 'Every day 10-4',
        ]);

        $this->get('/support')
            ->assertOk()
            ->assertSee('+880 1711-123456')
            ->assertSee('tel:+8801711123456', false)
            ->assertSee('https://wa.me/8801711654321', false)
            ->assertSee('mailto:help@example.test', false)
            ->assertSee('Every day 10-4')
            ->assertSee('Please have ready when you call');

        $this->get('/')->assertSee('help@example.test');
    }

    public function test_public_pages_carry_the_medical_disclaimer(): void
    {
        $this->get('/')->assertSee('not a medical device');
        $this->get('/why-smartmms')->assertSee('not a medical device');
    }

    // ---- request form ---------------------------------------------------------------------

    public function test_request_creates_a_pending_request_and_no_login(): void
    {
        $this->post('/request-account', $this->payload())->assertRedirect('/request-account/thanks');

        $request = RegistrationRequest::query()->sole();

        $this->assertSame('pending', $request->status);
        $this->assertSame('Hossain Family', $request->family_name);
        $this->assertSame('Hasan Hossain', $request->contact_name);
        $this->assertSame('hasan@example.test', $request->email);
        $this->assertSame('+880 1722-222222', $request->phone);
        $this->assertSame(3, $request->member_count);
        $this->assertSame('127.0.0.1', $request->ip);
        $this->assertNull($request->family_id);

        $this->assertSame(0, Family::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_thanks_page_is_shown_once_and_cannot_be_opened_by_hand(): void
    {
        $this->get('/request-account/thanks')->assertRedirect('/request-account');

        $this->post('/request-account', $this->payload());

        $this->get('/request-account/thanks')
            ->assertOk()
            ->assertSee('We received your request')
            ->assertSee('1 working day');

        $this->get('/request-account/thanks')->assertRedirect('/request-account');
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $this->post('/request-account', [
            'family_name' => 'Small Family', 'contact_name' => 'Sam', 'email' => 'sam@example.test', 'phone' => '01711111111',
        ])->assertRedirect('/request-account/thanks');

        $request = RegistrationRequest::query()->sole();
        $this->assertNull($request->address);
        $this->assertNull($request->member_count);
        $this->assertNull($request->message);
    }

    public function test_form_validates_with_friendly_messages(): void
    {
        $this->post('/request-account', [])->assertSessionHasErrors([
            'family_name' => 'Please tell us your family name, for example "Rahman Family".',
            'contact_name' => 'Please type your name.',
            'email' => 'Please type your email address.',
            'phone' => 'Please type a phone number so we can call you.',
        ]);

        $this->post('/request-account', $this->payload(['email' => 'nope', 'phone' => 'call me', 'member_count' => 99]))
            ->assertSessionHasErrors([
                'email' => 'That does not look like an email address.',
                'phone' => 'Please type a phone number with digits only (you may use + and -).',
                'member_count' => 'Please type a number between 1 and 20.',
            ]);

        $this->assertSame(0, RegistrationRequest::query()->count());
    }

    public function test_form_shows_errors_and_keeps_what_was_typed(): void
    {
        $this->from('/request-account')
            ->post('/request-account', $this->payload(['phone' => '']))
            ->assertRedirect('/request-account');

        $this->get('/request-account')
            ->assertSee('Please check the red messages below.')
            ->assertSee('Please type a phone number so we can call you.')
            ->assertSee('value="Hossain Family"', false);
    }

    public function test_a_second_request_from_the_same_email_while_pending_is_refused(): void
    {
        RegistrationRequest::factory()->create(['email' => 'hasan@example.test']);

        $this->post('/request-account', $this->payload(['email' => 'HASAN@example.test']))
            ->assertSessionHasErrors(['email' => 'We already have a request from this email. Our team will contact you soon.']);

        $this->assertSame(1, RegistrationRequest::query()->count());
    }

    public function test_an_email_with_an_account_is_told_to_log_in(): void
    {
        User::factory()->owner()->create(['email' => 'hasan@example.test']);

        $this->post('/request-account', $this->payload())
            ->assertSessionHasErrors(['email' => 'This email already has an account. Please log in.']);

        $this->assertSame(0, RegistrationRequest::query()->count());
    }

    public function test_a_rejected_email_may_ask_again(): void
    {
        RegistrationRequest::factory()->rejected()->create(['email' => 'hasan@example.test']);

        $this->post('/request-account', $this->payload())->assertRedirect('/request-account/thanks');

        $this->assertSame(2, RegistrationRequest::query()->count());
        $this->assertSame(1, RegistrationRequest::query()->where('status', 'pending')->count());
    }

    public function test_the_hidden_honeypot_field_catches_bots_without_telling_them(): void
    {
        $this->post('/request-account', $this->payload(['company_url' => 'http://spam.example']))
            ->assertRedirect('/request-account/thanks');

        $this->assertSame(0, RegistrationRequest::query()->count());

        $this->get('/request-account/thanks')->assertOk();
    }

    public function test_honeypot_hides_the_existing_account_check_from_bots(): void
    {
        User::factory()->owner()->create(['email' => 'hasan@example.test']);

        $this->post('/request-account', $this->payload(['company_url' => 'x']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/request-account/thanks');
    }

    public function test_the_form_has_the_hidden_honeypot_input_and_a_csrf_token(): void
    {
        $this->get('/request-account')
            ->assertSee('name="company_url"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_the_form_is_limited_to_five_sends_per_ten_minutes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/request-account', $this->payload(['email' => "person{$i}@example.test"]))
                ->assertRedirect('/request-account/thanks');
        }

        $this->post('/request-account', $this->payload(['email' => 'person6@example.test']))->assertStatus(429);

        $this->assertSame(5, RegistrationRequest::query()->count());
    }

    // ---- the whole customer journey ---------------------------------------------------------

    public function test_request_then_admin_approval_then_family_login(): void
    {
        // 1. The family asks for an account on the public site.
        $this->post('/request-account', $this->payload())->assertRedirect('/request-account/thanks');
        $request = RegistrationRequest::query()->sole();

        // 2. It waits for the company; the family cannot log in yet.
        $this->post('/login', ['email' => 'hasan@example.test', 'password' => 'anything'])->assertSessionHasErrors('email');

        // 3. The company sees it and approves it.
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/admin')->assertSee('1 new account request waiting');
        $this->get('/admin/requests')->assertSee('Hossain Family');
        $this->get("/admin/requests/{$request->id}/approve")->assertSee('value="hasan@example.test"', false);
        $this->post("/admin/requests/{$request->id}/approve", [
            'family_name' => 'Hossain Family',
            'owner_name' => 'Hasan Hossain',
            'owner_email' => 'hasan@example.test',
            'password' => 'Welcome-2026',
        ])->assertRedirect();

        $this->assertSame('approved', $request->fresh()->status);
        auth()->logout();

        // 4. The family logs in with the temporary password and must choose their own.
        $this->post('/login', ['email' => 'hasan@example.test', 'password' => 'Welcome-2026'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/password/change');
    }

    public function test_a_customer_message_is_shown_as_text_never_as_html(): void
    {
        $this->post('/request-account', $this->payload([
            'family_name' => '<b>Bold</b> Family',
            'message' => '<script>alert("x")</script>',
        ]));
        $request = RegistrationRequest::query()->sole();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get("/admin/requests/{$request->id}")
            ->assertOk()
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false);

        $this->get('/admin/requests')->assertDontSee('<b>Bold</b>', false);
    }
}
