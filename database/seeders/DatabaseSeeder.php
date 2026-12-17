<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@climis.test'], [
            'name' => 'Admin Climis',
            'phone' => '081234567890',
            'role' => UserRole::Admin,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        User::updateOrCreate(['email' => 'pelanggan@climis.test'], [
            'name' => 'Pelanggan Demo',
            'phone' => '081298765432',
            'role' => UserRole::Customer,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $this->call([
            BranchSeeder::class,
            OperatingHourSeeder::class,
            ServiceSeeder::class,
            BarberSeeder::class,
            TestimonialSeeder::class,
            DemoReservationSeeder::class,
        ]);
    }
}
