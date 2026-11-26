<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceEvent>
 */
class DeviceEventFactory extends Factory
{
    protected $model = DeviceEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'uid' => Str::upper(Str::random(4)).'-'.fake()->unique()->numberBetween(1, 999999),
            'type' => DeviceEvent::TYPE_CONFIRMED,
            'schedule_id' => null,
            'scheduled_for' => now()->startOfMinute(),
            'occurred_at' => now(),
        ];
    }
}
