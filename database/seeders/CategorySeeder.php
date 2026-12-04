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
            'Men' => 'Tailored shirts, trousers and essentials for men.',
            'Women' => 'Elegant dresses, tops and everyday pieces for women.',
            'Casual Wear' => 'Relaxed, comfortable styles for every day.',
            'Accessories' => 'Finishing touches: bags, belts, scarves and more.',
        ];

        foreach ($categories as $name => $description) {
            Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
            ]);
        }
    }
}