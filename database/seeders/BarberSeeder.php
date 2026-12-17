<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Branch;
use Database\Seeders\Concerns\CopiesSampleImages;
use Illuminate\Database\Seeder;

class BarberSeeder extends Seeder
{
    use CopiesSampleImages;

    public function run(): void
    {
        $barbersByBranch = [
            'merdeka' => [
                ['name' => 'Rizky', 'phone' => '081200000001', 'specialty' => 'Fade & Skin Fade', 'bio' => 'Kapster senior dengan pengalaman 7 tahun.', 'photo_file' => 'rizky.jpg'],
                ['name' => 'Andi', 'phone' => '081200000002', 'specialty' => 'Pompadour & Classic', 'bio' => 'Spesialis gaya klasik dan pomade.', 'photo_file' => 'andi.jpg'],
                ['name' => 'Bima', 'phone' => '081200000003', 'specialty' => 'Coloring & Undercut', 'bio' => 'Ahli pewarnaan rambut dan gaya modern.', 'photo_file' => 'bima.jpg'],
            ],
            'dago' => [
                ['name' => 'Dimas', 'phone' => '081200000004', 'specialty' => 'Textured Crop & Mullet', 'bio' => 'Pecinta gaya rambut modern dan bertekstur.', 'photo_file' => 'dimas.jpg'],
                ['name' => 'Hendra', 'phone' => '081200000005', 'specialty' => 'Classic Cut & Shaving', 'bio' => 'Kapster senior, 15 tahun di dunia barber.', 'photo_file' => 'hendra.jpg'],
            ],
        ];

        foreach ($barbersByBranch as $branchSlug => $barbers) {
            $branch = Branch::query()->where('slug', $branchSlug)->first();

            if (! $branch) {
                continue;
            }

            foreach ($barbers as $barber) {
                $photoFile = $barber['photo_file'];
                unset($barber['photo_file']);

                $record = Barber::updateOrCreate(['name' => $barber['name']], [...$barber, 'branch_id' => $branch->id]);

                if (blank($record->photo)) {
                    $record->update(['photo' => $this->copySampleImage('barbers', $photoFile)]);
                }
            }
        }
    }
}
