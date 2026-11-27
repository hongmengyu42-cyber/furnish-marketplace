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
            [
                'name' => 'Living Room',
                'slug' => 'living-room',
                'description' => 'Sofas, lounge chairs, and coffee tables crafted for modern living.',
            ],
            [
                'name' => 'Bedroom',
                'slug' => 'bedroom',
                'description' => 'Restful bedside tables, frames, and accent seating.',
            ],
            [
                'name' => 'Office',
                'slug' => 'office',
                'description' => 'Ergonomic chairs and desks built for productive home offices.',
            ],
            [
                'name' => 'Decor',
                'slug' => 'decor',
                'description' => 'Minimalist lighting, wall clocks, and sculptural home accents.',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
