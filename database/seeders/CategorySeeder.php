<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Electronics', 'description' => 'Electronic devices and accessories'],
            ['name' => 'Clothing', 'description' => 'Apparel and fashion items'],
            ['name' => 'Food & Beverages', 'description' => 'Food items and drinks'],
            ['name' => 'Books & Stationery', 'description' => 'Books, notebooks, and office supplies'],
            ['name' => 'Home & Garden', 'description' => 'Home improvement and gardening items'],
            ['name' => 'Health & Beauty', 'description' => 'Health and beauty products'],
            ['name' => 'Sports & Outdoors', 'description' => 'Sports equipment and outdoor gear'],
            ['name' => 'Toys & Games', 'description' => 'Toys and gaming products'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
