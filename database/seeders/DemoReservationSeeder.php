<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A returning customer with 5 completed (and rated) visits, so the loyalty reward is ready to redeem.
 */
class DemoReservationSeeder extends Seeder
{
    public function run(): void
    {
        $barber = Barber::query()->where('name', 'Rizky')->first();
        $haircut = Service::query()->where('name', 'Haircut Reguler')->first();
        $shaving = Service::query()->where('name', 'Shaving & Beard Trim')->first();

        if (! $barber || ! $haircut || ! $shaving) {
            return;
        }

        $customer = User::updateOrCreate(['email' => 'pelanggan.setia@climis.test'], [
            'name' => 'Pelanggan Setia',
            'phone' => '081311112222',
            'role' => UserRole::Customer,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $visits = [
            [70, [$haircut], 5, 'Potongannya rapi, kapsternya ramah.'],
            [56, [$haircut, $shaving], 5, 'Sekalian cukur jenggot, hasilnya mantap.'],
            [42, [$haircut], 4, null],
            [28, [$haircut], 5, 'Selalu puas cukur di sini.'],
            [14, [$haircut, $shaving], null, null],
        ];

        foreach ($visits as $number => [$daysAgo, $services, $rating, $review]) {
            $date = today()->subDays($daysAgo);
            $duration = collect($services)->sum('duration_minutes');

            $reservation = Reservation::updateOrCreate(['code' => 'CLM-DEMO-'.($number + 1)], [
                'user_id' => $customer->id,
                'branch_id' => $barber->branch_id,
                'barber_id' => $barber->id,
                'reservation_date' => $date->toDateString(),
                'start_time' => '11:00:00',
                'end_time' => $date->setTime(11, 0)->addMinutes($duration)->format('H:i:s'),
                'price' => collect($services)->sum('price'),
                'status' => ReservationStatus::Completed,
                'confirmed_at' => $date->copy()->subDay(),
                'completed_at' => $date->copy()->setTime(12, 0),
                'rating' => $rating,
                'review' => $review,
                'reviewed_at' => $rating ? $date->copy()->setTime(13, 0) : null,
            ]);

            $reservation->items()->delete();

            foreach ($services as $service) {
                $reservation->items()->create([
                    'service_id' => $service->id,
                    'price' => $service->price,
                    'duration_minutes' => $service->duration_minutes,
                ]);
            }
        }
    }
}
