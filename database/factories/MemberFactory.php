<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'name' => fake()->firstName(),
            'relation' => fake()->randomElement(['mother', 'father', 'son', 'daughter', 'grandmother']),
            'age' => fake()->numberBetween(3, 85),
            'type' => Member::TYPE_GENERAL,
            'diabetes_type' => null,
            'glucose_low' => 70,
            'glucose_high' => 180,
            'color' => '#006699',
            'notes' => null,
        ];
    }

    public function diabetic(string $diabetesType = 'type2'): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Member::TYPE_DIABETIC,
            'diabetes_type' => $diabetesType,
        ]);
    }
}
