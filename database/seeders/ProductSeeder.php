<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Electronics
            [
                'name' => 'Samsung Galaxy Phone',
                'barcode' => '1234567890123',
                'description' => 'Latest Samsung smartphone',
                'category_id' => 1,
                'cost_price' => 400.00,
                'retail_price' => 599.99,
                'wholesale_price' => 550.00,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 25,
                'min_stock_level' => 5,
            ],
            [
                'name' => 'Wireless Headphones',
                'barcode' => '2345678901234',
                'description' => 'Bluetooth wireless headphones',
                'category_id' => 1,
                'cost_price' => 30.00,
                'retail_price' => 59.99,
                'wholesale_price' => 50.00,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 50,
                'min_stock_level' => 10,
            ],

            // Clothing
            [
                'name' => 'Cotton T-Shirt',
                'barcode' => '3456789012345',
                'description' => '100% cotton casual t-shirt',
                'category_id' => 2,
                'cost_price' => 8.00,
                'retail_price' => 19.99,
                'wholesale_price' => 15.00,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 100,
                'min_stock_level' => 20,
            ],
            [
                'name' => 'Denim Jeans',
                'barcode' => '4567890123456',
                'description' => 'Classic blue denim jeans',
                'category_id' => 2,
                'cost_price' => 25.00,
                'retail_price' => 49.99,
                'wholesale_price' => 40.00,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 75,
                'min_stock_level' => 15,
            ],

            // Food & Beverages
            [
                'name' => 'Coca Cola 500ml',
                'barcode' => '5678901234567',
                'description' => 'Coca Cola soft drink 500ml bottle',
                'category_id' => 3,
                'cost_price' => 0.80,
                'retail_price' => 1.50,
                'wholesale_price' => 1.20,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 200,
                'min_stock_level' => 50,
            ],
            [
                'name' => 'Bread Loaf',
                'barcode' => '6789012345678',
                'description' => 'Fresh white bread loaf',
                'category_id' => 3,
                'cost_price' => 1.20,
                'retail_price' => 2.50,
                'wholesale_price' => 2.00,
                'tax_rate' => 0.00, // Food items may be tax-exempt
                'unit' => 'pcs',
                'stock_quantity' => 80,
                'min_stock_level' => 20,
            ],

            // Books & Stationery
            [
                'name' => 'Notebook A4',
                'barcode' => '7890123456789',
                'description' => 'A4 ruled notebook 200 pages',
                'category_id' => 4,
                'cost_price' => 2.50,
                'retail_price' => 5.99,
                'wholesale_price' => 4.50,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 150,
                'min_stock_level' => 30,
            ],
            [
                'name' => 'Ballpoint Pen Pack',
                'barcode' => '8901234567890',
                'description' => 'Pack of 10 blue ballpoint pens',
                'category_id' => 4,
                'cost_price' => 3.00,
                'retail_price' => 7.99,
                'wholesale_price' => 6.00,
                'tax_rate' => 16.00,
                'unit' => 'pack',
                'stock_quantity' => 60,
                'min_stock_level' => 15,
            ],

            // Health & Beauty
            [
                'name' => 'Hand Sanitizer 250ml',
                'barcode' => '9012345678901',
                'description' => 'Antibacterial hand sanitizer 250ml',
                'category_id' => 6,
                'cost_price' => 2.00,
                'retail_price' => 4.99,
                'wholesale_price' => 3.50,
                'tax_rate' => 16.00,
                'unit' => 'pcs',
                'stock_quantity' => 120,
                'min_stock_level' => 25,
            ],
            [
                'name' => 'Face Mask Pack',
                'barcode' => '0123456789012',
                'description' => 'Disposable face masks pack of 50',
                'category_id' => 6,
                'cost_price' => 8.00,
                'retail_price' => 15.99,
                'wholesale_price' => 12.00,
                'tax_rate' => 16.00,
                'unit' => 'pack',
                'stock_quantity' => 40,
                'min_stock_level' => 10,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
