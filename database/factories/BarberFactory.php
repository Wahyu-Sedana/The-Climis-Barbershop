<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barber>
 */
class BarberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => fake()->firstName(),
            'phone' => fake()->numerify('08##########'),
            'specialty' => fake()->randomElement(['Fade', 'Pompadour', 'Undercut', 'Classic Cut']),
            'bio' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
