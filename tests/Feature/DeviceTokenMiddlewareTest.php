<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Family;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeviceTokenMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'TEST_TOKEN_0123456789_abcdefghijklmnopqr';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'device.token'])
            ->post('/api/_test/ping', fn (Request $request) => response()->json([
                'serial' => $request->attributes->get('device')->serial,
            ]));
    }

    public function test_missing_token_is_rejected(): void
    {
        $this->postJson('/api/_test/ping')
            ->assertStatus(401)
            ->assertExactJson(['error' => 'invalid_token']);
    }

    public function test_wrong_token_is_rejected(): void
    {
        Device::factory()->withToken(self::TOKEN)->create();

        $this->postJson('/api/_test/ping', [], ['X-Device-Token' => 'wrong'])
            ->assertStatus(401)
            ->assertExactJson(['error' => 'invalid_token']);
    }

    public function test_hash_value_cannot_be_used_as_a_token(): void
    {
        Device::factory()->withToken(self::TOKEN)->create();

        $this->postJson('/api/_test/ping', [], ['X-Device-Token' => hash('sha256', self::TOKEN)])
            ->assertStatus(401);
    }

    public function test_valid_token_reaches_the_controller_with_the_device(): void
    {
        Device::factory()->withToken(self::TOKEN)->create(['serial' => 'SMMS-0042']);

        $this->postJson('/api/_test/ping', [], ['X-Device-Token' => self::TOKEN])
            ->assertOk()
            ->assertExactJson(['serial' => 'SMMS-0042']);
    }

    public function test_inactive_family_gets_403(): void
    {
        $family = Family::factory()->inactive()->create();
        Device::factory()->withToken(self::TOKEN)->create(['family_id' => $family->id]);

        $this->postJson('/api/_test/ping', [], ['X-Device-Token' => self::TOKEN])
            ->assertStatus(403)
            ->assertExactJson(['error' => 'family_inactive']);
    }

    public function test_box_without_a_family_is_still_accepted(): void
    {
        Device::factory()->withToken(self::TOKEN)->create();

        $this->postJson('/api/_test/ping', [], ['X-Device-Token' => self::TOKEN])->assertOk();
    }
}
