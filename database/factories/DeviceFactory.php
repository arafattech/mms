<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'serial' => sprintf('SMMS-%04d', fake()->unique()->numberBetween(1, 9999)),
            'family_id' => null,
            'member_id' => null,
            'name' => 'Medicine box',
            'token_hash' => Device::hashToken(Str::random(Device::TOKEN_LENGTH)),
            'slot_count' => Device::DEFAULT_SLOTS,
            'schedule_version' => 1,
            'tz_offset_min' => 360,
            'snooze_minutes' => 5,
            'missed_after_minutes' => 30,
            'sync_interval_sec' => 60,
            'buzzer_enabled' => true,
            'temp_monitor' => true,
            'temp_min' => 2.0,
            'temp_max' => 30.0,
        ];
    }

    /**
     * Set the token to a known plain value (only its hash is stored).
     */
    public function withToken(string $plainToken): static
    {
        return $this->state(fn (array $attributes) => [
            'token_hash' => Device::hashToken($plainToken),
        ]);
    }

    /**
     * Assign the box to a member (and that member's family).
     */
    public function forMember(Member $member): static
    {
        return $this->state(fn (array $attributes) => [
            'family_id' => $member->family_id,
            'member_id' => $member->id,
        ]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_seen_at' => now(),
        ]);
    }
}
