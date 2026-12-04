<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'sku' => 'GPU-RTX5070',
                'name' => 'Відеокарта NVIDIA GeForce RTX 5070 12GB',
                'category' => 'Відеокарти',
                'price' => 31999,
                'stock_quantity' => 5,
                'supplier' => 'NVIDIA',
            ],
            [
                'sku' => 'CPU-R7-7800X3D',
                'name' => 'Процесор AMD Ryzen 7 7800X3D',
                'category' => 'Процесори',
                'price' => 18500,
                'stock_quantity' => 12,
                'supplier' => 'AMD',
            ],
            [
                'sku' => 'SSD-990PRO-1TB',
                'name' => 'SSD Samsung 990 PRO 1TB NVMe',
                'category' => 'Накопичувачі',
                'price' => 4650,
                'stock_quantity' => 20,
                'supplier' => 'Samsung',
            ],
        ];

        foreach ($products as $item) {
            $category = Category::firstOrCreate(['name' => $item['category']]);
            $supplier = Supplier::firstOrCreate(['name' => $item['supplier']]);
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'stock_quantity' => $item['stock_quantity'],
                ],
            );
            $product->suppliers()->sync([$supplier->id]);
        }
    }
}
