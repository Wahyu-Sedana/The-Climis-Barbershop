<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Services and their per-branch offering. `branches` maps a branch slug to its price (null = base price);
     * a branch missing from the list does not offer the service.
     */
    public function run(): void
    {
        $services = [
            ['name' => 'Haircut Reguler', 'description' => 'Potong rambut sesuai request, termasuk keramas dan styling.', 'price' => 40000, 'duration_minutes' => 30, 'is_loyalty_reward' => true, 'branches' => ['merdeka' => null, 'dago' => 45000]],
            ['name' => 'Haircut Premium', 'description' => 'Konsultasi gaya, potong rambut, keramas, hot towel, dan styling pomade.', 'price' => 65000, 'duration_minutes' => 45, 'branches' => ['merdeka' => null, 'dago' => 70000]],
            ['name' => 'Shaving & Beard Trim', 'description' => 'Cukur jenggot dan kumis dengan hot towel.', 'price' => 30000, 'duration_minutes' => 30, 'branches' => ['merdeka' => null, 'dago' => null]],
            ['name' => 'Hair Coloring', 'description' => 'Pewarnaan rambut dengan produk berkualitas.', 'price' => 150000, 'duration_minutes' => 90, 'branches' => ['merdeka' => null]],
            ['name' => 'Hair Wash & Massage', 'description' => 'Keramas dan pijat kepala relaksasi.', 'price' => 25000, 'duration_minutes' => 30, 'branches' => ['merdeka' => null, 'dago' => null]],
            ['name' => 'Kids Haircut', 'description' => 'Potong rambut anak usia di bawah 12 tahun.', 'price' => 30000, 'duration_minutes' => 30, 'branches' => ['dago' => null]],
        ];

        $branchIds = Branch::query()->pluck('id', 'slug');

        foreach ($services as $service) {
            $branchPrices = $service['branches'];
            unset($service['branches']);

            $record = Service::updateOrCreate(['name' => $service['name']], $service);

            $record->branches()->sync(
                collect($branchPrices)
                    ->filter(fn (?int $price, string $slug): bool => $branchIds->has($slug))
                    ->mapWithKeys(fn (?int $price, string $slug): array => [$branchIds[$slug] => ['price' => $price]])
                    ->all()
            );
        }
    }
}
