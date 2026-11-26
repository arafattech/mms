<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'name' => fake()->randomElement(['Metformin', 'Napa', 'Losartan', 'Vitamin D', 'Omeprazole']),
            'strength' => fake()->randomElement(['500 mg', '10 mg', '50 mg', null]),
            'kind' => Medicine::KIND_ORAL,
            'insulin_type' => null,
            'slot' => null,
            'instructions' => null,
            'active' => true,
        ];
    }

    public function insulin(string $type = 'rapid'): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => Medicine::KIND_INSULIN,
            'insulin_type' => $type,
        ]);
    }

    public function inSlot(int $slot): static
    {
        return $this->state(fn (array $attributes) => [
            'slot' => $slot,
        ]);
    }
}
