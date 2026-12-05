<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $smartphones = DB::table('categories')
            ->where('name', 'Smartphones')
            ->value('id');

        DB::table('products')->insert([
            [
                'category_id' => $smartphones,
                'name' => 'iPhone 16',
                'brand' => 'Apple',
                'model' => 'iPhone 16',
                'sku' => 'PH-APL-001',
                'price' => 799.00,
                'quantity' => 10,
                'description' => 'Apple iPhone 16',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $smartphones,
                'name' => 'Galaxy S25',
                'brand' => 'Samsung',
                'model' => 'Galaxy S25',
                'sku' => 'PH-SAM-001',
                'price' => 899.00,
                'quantity' => 8,
                'description' => 'Samsung Galaxy S25',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
