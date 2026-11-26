<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'medicine_id' => Medicine::factory(),
            'member_id' => fn (array $attributes) => Medicine::query()->findOrFail($attributes['medicine_id'])->member_id,
            'time' => '08:00:00',
            'days_mask' => Schedule::ALL_DAYS_MASK,
            'start_date' => null,
            'end_date' => null,
            'dose_text' => '1 tablet',
            'insulin_units' => null,
            'meal_relation' => Schedule::MEAL_ANY,
            'enabled' => true,
        ];
    }

    public function at(string $time): static
    {
        return $this->state(fn (array $attributes) => [
            'time' => strlen($time) === 5 ? $time.':00' : $time,
        ]);
    }

    public function insulin(float $units = 8.0): static
    {
        return $this->state(fn (array $attributes) => [
            'insulin_units' => $units,
            'dose_text' => rtrim(rtrim(number_format($units, 1), '0'), '.').' units',
        ]);
    }
}
