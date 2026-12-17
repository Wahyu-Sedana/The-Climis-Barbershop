<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'The Climis '.fake()->unique()->city();

        return [
            'name' => $name,
            'address' => fake()->streetAddress().', '.fake()->city(),
            'whatsapp' => fake()->numerify('628##########'),
            'is_active' => true,
        ];
    }

    public function withDownPayment(int $amount = 20000): static
    {
        return $this->state(fn (array $attributes) => [
            'down_payment_amount' => $amount,
            'bank_name' => 'BCA',
            'bank_account_number' => fake()->numerify('##########'),
            'bank_account_name' => 'The Climis Barbershop',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
