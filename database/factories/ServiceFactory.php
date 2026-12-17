<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Haircut', 'Shaving', 'Hair Coloring', 'Hair Wash']).' '.fake()->word(),
            'description' => fake()->sentence(),
            'price' => fake()->randomElement([35000, 50000, 75000, 100000]),
            'duration_minutes' => 30,
            'is_active' => true,
        ];
    }

    /**
     * New services are offered at every existing branch, mirroring how new branches offer every active service.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Service $service): void {
            $service->branches()->syncWithoutDetaching(Branch::query()->pluck('id'));
        });
    }

    public function loyaltyReward(): static
    {
        return $this->state(fn (array $attributes) => ['is_loyalty_reward' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
