<?php

namespace Database\Factories;

use App\Models\DoseLog;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoseLog>
 */
class DoseLogFactory extends Factory
{
    protected $model = DoseLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'member_id' => fn (array $attributes) => Schedule::query()->findOrFail($attributes['schedule_id'])->member_id,
            'scheduled_for' => now()->startOfMinute(),
            'status' => DoseLog::STATUS_PENDING,
            'snooze_count' => 0,
            'confirmed_at' => null,
        ];
    }
}
