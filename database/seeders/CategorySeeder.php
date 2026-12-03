<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Fashion' => false,
            'Makanan & Oleh-oleh' => false,
            'Kosmetik & Skincare' => false,
            'Elektronik' => false,
            'Buku & Alat Tulis' => false,
            'Mainan & Hobi' => false,
            'Rumah Tangga' => false,
            'Lainnya' => false,
            // Terlarang — produk di kategori ini tertahan untuk review admin (PRD §5.4).
            'Obat Keras' => true,
            'Senjata' => true,
            'Satwa Dilindungi' => true,
        ];

        foreach ($categories as $name => $restricted) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_restricted' => $restricted],
            );
        }
    }
}
