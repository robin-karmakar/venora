<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');
        $clothing = ['S', 'M', 'L', 'XL'];
        $oneSize = ['One Size'];

        // [name, category slug, price, sizes, colors, stock, featured]
        $products = [
            ['Classic Oxford Shirt', 'men', 3200, $clothing, ['White', 'Beige'], 25, true],
            ['Tailored Wool Trousers', 'men', 4800, $clothing, ['Black', 'Charcoal'], 18, false],
            ['Slim Fit Blazer', 'men', 9500, $clothing, ['Black', 'Navy'], 10, true],
            ['Silk Wrap Dress', 'women', 7800, $clothing, ['Beige', 'Black'], 12, true],
            ['Linen Blend Blouse', 'women', 3600, $clothing, ['White', 'Sand'], 30, false],
            ['High Waist Midi Skirt', 'women', 4200, $clothing, ['Black', 'Camel'], 20, true],
            ['Everyday Cotton Tee', 'casual-wear', 1500, $clothing, ['White', 'Black', 'Grey'], 60, false],
            ['Relaxed Fit Hoodie', 'casual-wear', 3900, $clothing, ['Grey', 'Black'], 22, true],
            ['Soft Jogger Pants', 'casual-wear', 2800, $clothing, ['Black', 'Olive'], 35, false],
            ['Leather Belt', 'accessories', 1800, $oneSize, ['Brown', 'Black'], 40, false],
            ['Cashmere Scarf', 'accessories', 5200, $oneSize, ['Beige', 'Grey'], 15, true],
            ['Minimal Tote Bag', 'accessories', 6400, $oneSize, ['Black', 'Tan'], 14, false],
        ];

        foreach ($products as $i => [$name, $cat, $price, $sizes, $colors, $stock, $featured]) {
            $product = new Product([
                'category_id' => $categories[$cat],
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "{$name} from the VÉNORA collection. Crafted from quality fabric with a refined, modern fit designed to last season after season.",
                'price' => $price,
                'stock' => $stock,
                'sizes' => $sizes,
                'colors' => $colors,
                'is_featured' => $featured,
                'is_active' => true,
            ]);
            // Older products get older dates so "New Arrivals" has a real order.
            $product->created_at = now()->subDays($i * 3);
            $product->save();

            // Two local placeholder images per product
            $this->makeImage($product, $name, '#E9E1D5', true, 1);
            $this->makeImage($product, $name, '#D9CFBF', false, 2);
        }
    }

    private function makeImage(Product $product, string $name, string $bg, bool $primary, int $n): void
    {
        $label = htmlspecialchars($name, ENT_QUOTES);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000" viewBox="0 0 800 1000">
  <rect width="800" height="1000" fill="{$bg}"/>
  <rect x="40" y="40" width="720" height="920" fill="none" stroke="#B49A70" stroke-width="2"/>
  <text x="400" y="480" text-anchor="middle" font-family="Georgia, serif" font-size="40" fill="#171717">{$label}</text>
  <text x="400" y="540" text-anchor="middle" font-family="Arial, sans-serif" font-size="20" letter-spacing="8" fill="#B49A70">VÉNORA</text>
</svg>
SVG;

        $path = "products/{$product->slug}-{$n}.svg";
        Storage::disk('public')->put($path, $svg);

        $product->images()->create(['path' => $path, 'is_primary' => $primary]);
    }
}