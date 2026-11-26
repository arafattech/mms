<?php

namespace Database\Factories;

use App\Models\RegistrationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationRequest>
 */
class RegistrationRequestFactory extends Factory
{
    protected $model = RegistrationRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_name' => fake()->lastName().' Family',
            'contact_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+8801#########'),
            'address' => fake()->address(),
            'member_count' => fake()->numberBetween(1, 6),
            'message' => null,
            'status' => RegistrationRequest::STATUS_PENDING,
            'ip' => '127.0.0.1',
        ];
    }

    public function rejected(string $reason = 'Outside our service area.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RegistrationRequest::STATUS_REJECTED,
            'reject_reason' => $reason,
            'reviewed_at' => now(),
        ]);
    }
}
