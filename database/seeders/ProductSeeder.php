<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the application with sample products.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Wireless Mouse',
                'description' => 'Ergonomic wireless mouse with 2.4GHz connectivity and long battery life.',
                'price' => 599.00,
                'stock' => 100,
            ],
            [
                'name' => 'Mechanical Keyboard',
                'description' => 'RGB mechanical keyboard with Cherry MX switches.',
                'price' => 2499.00,
                'stock' => 50,
            ],
            [
                'name' => 'USB-C Hub',
                'description' => '7-in-1 USB-C hub with HDMI, USB 3.0, and SD card reader.',
                'price' => 1299.00,
                'stock' => 75,
            ],
            [
                'name' => 'Laptop Stand',
                'description' => 'Adjustable aluminum laptop stand for better ergonomics.',
                'price' => 899.00,
                'stock' => 120,
            ],
            [
                'name' => 'Webcam HD',
                'description' => '1080p HD webcam with built-in microphone and auto-focus.',
                'price' => 1799.00,
                'stock' => 40,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
