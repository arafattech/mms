<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\WebsiteAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_addresses_a_home_box_cannot_reach_are_flagged(): void
    {
        foreach (['http://localhost:8000', 'http://127.0.0.1', 'http://192.168.0.10:8000', 'http://10.0.0.5', 'http://172.20.1.1', 'http://smartmms.test', 'http://pc.local:8000', 'http://myserver'] as $address) {
            $this->assertNotNull(WebsiteAddress::warning($address), $address);
        }
    }

    public function test_public_http_asks_for_https_and_public_https_is_fine(): void
    {
        $this->assertStringContainsString('https', (string) WebsiteAddress::warning('http://smartmms.example.com'));
        $this->assertNull(WebsiteAddress::warning('https://smartmms.example.com'));
        $this->assertNull(WebsiteAddress::warning('https://203.0.113.9'));
    }

    public function test_admin_pages_show_the_warning_only_when_needed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'family_id' => null]);

        config(['smartmms.website_address' => 'http://192.168.0.10:8000']);
        $this->actingAs($admin)->get('/admin/devices')->assertOk()->assertSee('Check before you give this box to a family');

        config(['smartmms.website_address' => 'https://smartmms.example.com']);
        $this->actingAs($admin)->get('/admin/devices')->assertOk()->assertDontSee('Check before you give this box to a family');
    }
}
