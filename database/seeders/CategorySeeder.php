<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('categories')->insert([
            [
                'name' => 'Smartphones',
                'description' => 'Mobile smartphones',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Chargers',
                'description' => 'Phone chargers and adapters',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Accessories',
                'description' => 'Phone cases, cables and accessories',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
