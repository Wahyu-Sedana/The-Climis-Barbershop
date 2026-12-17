<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'barber_id' => Barber::factory(),
            'reservation_date' => today()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'price' => 50000,
            'status' => ReservationStatus::Pending,
        ];
    }

    public function status(ReservationStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }

    /**
     * Book the given services, using their base price and duration.
     */
    public function withServices(Service ...$services): static
    {
        return $this
            ->state(fn (array $attributes) => ['price' => collect($services)->sum('price')])
            ->afterCreating(function (Reservation $reservation) use ($services): void {
                foreach ($services as $service) {
                    $reservation->items()->create([
                        'service_id' => $service->id,
                        'price' => $service->price,
                        'duration_minutes' => $service->duration_minutes,
                    ]);
                }
            });
    }

    public function rated(int $rating, ?string $review = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::Completed,
            'rating' => $rating,
            'review' => $review,
            'reviewed_at' => now(),
        ]);
    }
}
