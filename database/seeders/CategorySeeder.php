<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // slug is also the image file name: public/images/{slug}.jpg
        $categories = [
            ['name' => "Men's Fashion", 'slug' => 'men', 'description' => 'Tailored shirts, tees and essentials for men.'],
            ['name' => "Women's Fashion", 'slug' => 'women', 'description' => 'Elegant dresses, tops and everyday pieces for women.'],
            ['name' => 'Footwear', 'slug' => 'footwear', 'description' => 'Sneakers, loafers and shoes for every occasion.'],
            ['name' => 'Bags', 'slug' => 'bags', 'description' => 'Backpacks, totes and bags built for daily life.'],
            ['name' => 'Accessories', 'slug' => 'accessories', 'description' => 'Finishing touches: belts, scarves and more.'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}