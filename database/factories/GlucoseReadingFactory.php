<?php

namespace Database\Factories;

use App\Models\GlucoseReading;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GlucoseReading>
 */
class GlucoseReadingFactory extends Factory
{
    protected $model = GlucoseReading::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory()->diabetic(),
            'value_mgdl' => fake()->numberBetween(70, 200),
            'measured_at' => now(),
            'context' => fake()->randomElement(GlucoseReading::CONTEXTS),
            'note' => null,
            'entered_by' => null,
        ];
    }
}
