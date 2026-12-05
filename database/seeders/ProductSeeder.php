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
        $shoes = ['39', '40', '41', '42', '43'];
        $oneSize = ['One Size'];

        // [name, category slug, price, compare price, sizes, colors, stock, featured]
        // The first 4 are the newest ("New Arrivals"); the 4 featured ones follow.
        $products = [
            ['Classic Oxford Shirt', 'men', 3200, 3900, $clothing, ['White', 'Beige'], 25, false],
            ['Silk Wrap Dress', 'women', 7800, 9800, $clothing, ['Beige', 'Black'], 12, false],
            ['Leather Loafers', 'footwear', 5600, null, $shoes, ['Brown', 'Black'], 14, false],
            ['Minimal Tote Bag', 'bags', 6400, null, $oneSize, ['Black', 'Tan'], 14, false],

            ['Classic Polo T-Shirt', 'men', 999, 1499, $clothing, ['Black', 'Navy', 'Beige'], 40, true],
            ['Premium Hoodie', 'men', 1999, null, $clothing, ['Beige', 'Black'], 22, true],
            ['Stylish Sneakers', 'footwear', 2499, null, $shoes, ['White', 'Black'], 30, true],
            ['Urban Backpack', 'bags', 1799, null, $oneSize, ['Black', 'Grey'], 18, true],

            ['Linen Blend Blouse', 'women', 3600, null, $clothing, ['White', 'Sand'], 30, false],
            ['High Waist Midi Skirt', 'women', 4200, null, $clothing, ['Black', 'Camel'], 20, false],
            ['Leather Belt', 'accessories', 1800, null, $oneSize, ['Brown', 'Black'], 40, false],
            ['Cashmere Scarf', 'accessories', 5200, 6500, $oneSize, ['Beige', 'Grey'], 15, false],
        ];

        foreach ($products as $i => [$name, $cat, $price, $compare, $sizes, $colors, $stock, $featured]) {
            $product = new Product([
                'category_id' => $categories[$cat],
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "{$name} from the VÉNORA collection. Crafted from quality materials with a refined, modern design made to last season after season.",
                'price' => $price,
                'compare_price' => $compare,
                'stock' => $stock,
                'sizes' => $sizes,
                'colors' => $colors,
                'is_featured' => $featured,
                'is_active' => true,
            ]);
            // Lower index = newer product, so "New Arrivals" has a real order.
            $product->created_at = now()->subDays($i * 3);
            $product->save();

            $this->addImage($product, $name, 1);
            $this->addImage($product, $name, 2);
        }
    }

    /**
     * Uses database/seed-images/{slug}-{n}.png when it exists.
     * Otherwise the main image (n = 1) becomes an SVG placeholder,
     * and the optional second image is skipped.
     */
    private function addImage(Product $product, string $name, int $n): void
    {
        $source = database_path("seed-images/{$product->slug}-{$n}.png");
        $primary = $n === 1;

        if (file_exists($source)) {
            $path = "products/{$product->slug}-{$n}.png";
            Storage::disk('public')->put($path, file_get_contents($source));
        } elseif ($primary) {
            $path = "products/{$product->slug}-1.svg";
            Storage::disk('public')->put($path, $this->placeholderSvg($name));
        } else {
            return;
        }

        $product->images()->create(['path' => $path, 'is_primary' => $primary]);
    }

    private function placeholderSvg(string $name): string
    {
        $label = htmlspecialchars($name, ENT_QUOTES);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000" viewBox="0 0 800 1000">
  <rect width="800" height="1000" fill="#E9E1D5"/>
  <rect x="40" y="40" width="720" height="920" fill="none" stroke="#B49A70" stroke-width="2"/>
  <text x="400" y="480" text-anchor="middle" font-family="Georgia, serif" font-size="40" fill="#171717">{$label}</text>
  <text x="400" y="540" text-anchor="middle" font-family="Arial, sans-serif" font-size="20" letter-spacing="8" fill="#B49A70">VÉNORA</text>
</svg>
SVG;
    }
}