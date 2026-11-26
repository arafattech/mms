<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Laravel 11 no longer gets security fixes and its default "email" rule had a CRLF advisory.
 * SmartMMS sends no mail, but every email field also refuses control characters (line breaks, NUL).
 */
class EmailHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function badEmails(): array
    {
        return ["a@example.test\r\nBcc: evil@example.test", "a@example.test\nX-Header: 1", "a\r@example.test", "a\0b@example.test", "\"a\r\n\"@example.test"];
    }

    public function test_the_public_request_form_refuses_line_breaks_in_the_email(): void
    {
        foreach ($this->badEmails() as $email) {
            $this->post('/request-account', [
                'family_name' => 'X Family', 'contact_name' => 'X', 'email' => $email, 'phone' => '01711111111',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(0, RegistrationRequest::query()->count());
    }

    public function test_login_forms_refuse_them_too(): void
    {
        foreach ($this->badEmails() as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->post('/login/system/admin', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
        }
    }

    public function test_the_admin_and_owner_forms_refuse_them(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $family = Family::factory()->create();
        $owner = User::factory()->owner($family)->create();

        foreach ($this->badEmails() as $email) {
            $this->actingAs($admin)->post('/admin/families', ['family_name' => 'F', 'owner_name' => 'O', 'owner_email' => $email])->assertSessionHasErrors('owner_email');
            $this->put("/admin/families/{$family->id}", ['family_name' => 'F', 'owner_name' => 'O', 'owner_email' => $email])->assertSessionHasErrors('owner_email');
            auth()->logout();
            $this->actingAs($owner)->post('/logins', ['name' => 'R', 'email' => $email])->assertSessionHasErrors('email');
            auth()->logout();
        }

        $this->assertSame(2, User::query()->count());
    }

    public function test_line_breaks_and_nul_at_the_ends_are_trimmed_away_not_stored(): void
    {
        $this->post('/request-account', [
            'family_name' => 'Ok Family', 'contact_name' => 'Ok', 'email' => "  ok@example.test\r\n\0", 'phone' => '01711111111',
        ])->assertSessionHasNoErrors();

        $this->assertSame('ok@example.test', RegistrationRequest::query()->value('email'));
    }

    public function test_normal_addresses_still_work(): void
    {
        $this->post('/request-account', [
            'family_name' => 'Ok Family', 'contact_name' => 'Ok', 'email' => 'first.last+tag@example.co.uk', 'phone' => '01711111111',
        ])->assertSessionHasNoErrors();

        $this->assertSame('first.last+tag@example.co.uk', RegistrationRequest::query()->value('email'));
    }
}
