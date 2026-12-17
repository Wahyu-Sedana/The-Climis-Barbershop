<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class OperatingHourSeeder extends Seeder
{
    public function run(): void
    {
        Branch::query()->each(fn (Branch $branch) => $branch->createDefaultOperatingHours());
    }
}
