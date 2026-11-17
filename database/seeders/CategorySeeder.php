<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Jalan Raya' => 'Jalan berlubang, rosak atau tidak rata.',
            'Lampu Jalan' => 'Lampu jalan tidak berfungsi atau rosak.',
            'Sampah dan Kebersihan' => 'Kutipan sampah, pembuangan haram dan kebersihan kawasan.',
            'Longkang dan Parit' => 'Longkang tersumbat, rosak atau melimpah.',
            'Bekalan Air' => 'Gangguan bekalan air atau paip bocor.',
            'Kemudahan Awam' => 'Kerosakan taman permainan, dewan dan kemudahan awam lain.',
            'Lain-lain' => 'Aduan yang tidak tergolong dalam kategori lain.',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
