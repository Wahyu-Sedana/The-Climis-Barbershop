<?php

namespace Database\Seeders;

use App\Models\Branch;
use Database\Seeders\Concerns\CopiesSampleImages;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    use CopiesSampleImages;

    public function run(): void
    {
        $branches = [
            [
                'slug' => 'merdeka',
                'name' => 'The Climis Merdeka',
                'address' => 'Jl. Merdeka No. 12, Bandung, Jawa Barat',
                'maps_query' => 'Jl. Merdeka No. 12, Bandung',
                'whatsapp' => '6281234567890',
                'instagram' => 'theclimis.barbershop',
                'down_payment_amount' => 20000,
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_name' => 'The Climis Merdeka',
                'image_file' => 'merdeka.jpg',
            ],
            [
                'slug' => 'dago',
                'name' => 'The Climis Dago',
                'address' => 'Jl. Ir. H. Juanda No. 88, Dago, Bandung',
                'maps_query' => 'Jl. Ir. H. Juanda No. 88, Bandung',
                'whatsapp' => '6281234567891',
                'instagram' => 'theclimis.dago',
                'down_payment_amount' => 25000,
                'bank_name' => 'BRI',
                'bank_account_number' => '0987654321',
                'bank_account_name' => 'The Climis Dago',
                'image_file' => 'dago.jpg',
            ],
        ];

        foreach ($branches as $branch) {
            $imageFile = $branch['image_file'];
            unset($branch['image_file']);

            $record = Branch::updateOrCreate(['slug' => $branch['slug']], [...$branch, 'is_active' => true]);

            if (blank($record->image)) {
                $record->update(['image' => $this->copySampleImage('branches', $imageFile)]);
            }
        }
    }
}
