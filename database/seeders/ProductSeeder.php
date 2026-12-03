<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::updateOrCreate(
            ['slug' => 'marvel-business-manager'],
            [
                'name' => 'Marvel Business Manager',
                'tagline' => 'Run your entire business from one place.',
                'summary' => 'Our proprietary business management platform for small and growing businesses.',
                'status' => ProductStatus::InDevelopment,
                'sort_order' => 1,
                'is_featured' => true,
                'is_published' => true,
            ],
        );
    }
}
