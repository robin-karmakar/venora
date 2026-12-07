<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;
    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (StoreSetting::DEFAULTS as $key => $value) {
            StoreSetting::put($key, $value);
        }

        $this->pricing = new PricingService();
        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 10,
            'is_active' => true,
        ]);
    }

    private function discount(array $attrs = []): Discount
    {
        return Discount::create($attrs + [
            'name' => 'Test',
            'type' => 'store',
            'percent' => 10,
            'is_active' => true,
        ]);
    }

    public function test_no_discount_keeps_the_normal_price(): void
    {
        $this->assertSame(1000.0, $this->pricing->finalPrice($this->product));
    }

    public function test_storewide_discount(): void
    {
        $this->discount(['percent' => 10]);
        $this->assertSame(900.0, $this->pricing->finalPrice($this->product));
    }

    public function test_category_discount(): void
    {
        $this->discount(['type' => 'category', 'category_id' => $this->category->id, 'percent' => 20]);
        $this->assertSame(800.0, $this->pricing->finalPrice($this->product));
    }

    public function test_product_discount(): void
    {
        $this->discount(['type' => 'product', 'product_id' => $this->product->id, 'percent' => 30]);
        $this->assertSame(700.0, $this->pricing->finalPrice($this->product));
    }

    public function test_hundred_percent_discount_makes_it_free(): void
    {
        $this->discount(['percent' => 100]);
        $this->assertSame(0.0, $this->pricing->finalPrice($this->product));
    }

    public function test_discount_above_hundred_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->discount(['percent' => 101]);
    }

    public function test_discount_before_start_date_does_not_apply(): void
    {
        $this->discount(['starts_at' => now()->addDay()]);
        $this->assertSame(1000.0, $this->pricing->finalPrice($this->product));
    }

    public function test_expired_discount_does_not_apply(): void
    {
        $this->discount(['starts_at' => now()->subDays(3), 'ends_at' => now()->subDay()]);
        $this->assertSame(1000.0, $this->pricing->finalPrice($this->product));
    }

    public function test_inactive_discount_does_not_apply(): void
    {
        $this->discount(['is_active' => false]);
        $this->assertSame(1000.0, $this->pricing->finalPrice($this->product));
    }

    public function test_product_discount_beats_category_and_store(): void
    {
        $this->discount(['percent' => 50]); // store
        $this->discount(['type' => 'category', 'category_id' => $this->category->id, 'percent' => 40]);
        $this->discount(['type' => 'product', 'product_id' => $this->product->id, 'percent' => 5]);

        // Most specific wins even though its percent is lower
        $this->assertSame(950.0, $this->pricing->finalPrice($this->product));
    }

    public function test_category_discount_beats_store(): void
    {
        $this->discount(['percent' => 50]);
        $this->discount(['type' => 'category', 'category_id' => $this->category->id, 'percent' => 10]);

        $this->assertSame(900.0, $this->pricing->finalPrice($this->product));
    }

    public function test_same_level_uses_the_highest_percent(): void
    {
        $this->discount(['percent' => 10]);
        $this->discount(['percent' => 25, 'name' => 'Bigger']);

        $this->assertSame(750.0, $this->pricing->finalPrice($this->product));
    }

    public function test_discounts_never_stack(): void
    {
        $this->discount(['percent' => 10]);
        $this->discount(['type' => 'category', 'category_id' => $this->category->id, 'percent' => 10]);

        // Stacked would be 810. Only one applies: 900.
        $this->assertSame(900.0, $this->pricing->finalPrice($this->product));
    }

    public function test_compare_price_does_not_add_a_second_discount(): void
    {
        $this->product->update(['compare_price' => 2000]);
        $this->discount(['percent' => 10]);

        $this->assertSame(900.0, $this->pricing->finalPrice($this->product));
    }

    public function test_standard_shipping_charge(): void
    {
        $this->assertSame(60.0, $this->pricing->shippingFor(1000));
    }

    public function test_free_shipping_at_the_minimum_amount(): void
    {
        $this->assertSame(0.0, $this->pricing->shippingFor(1999));
        $this->assertSame(60.0, $this->pricing->shippingFor(1998));
    }

    public function test_free_shipping_can_be_disabled(): void
    {
        StoreSetting::put('free_shipping_enabled', false);
        $this->assertSame(60.0, $this->pricing->shippingFor(5000));
    }

    public function test_shipping_settings_changes_apply_immediately(): void
    {
        $this->assertSame(60.0, $this->pricing->shippingFor(100));

        StoreSetting::put('shipping_charge', 100);
        StoreSetting::put('free_shipping_min_amount', 500);

        $this->assertSame(100.0, $this->pricing->shippingFor(100));
        $this->assertSame(0.0, $this->pricing->shippingFor(500));
    }

    public function test_discount_changes_apply_immediately(): void
    {
        $discount = $this->discount(['percent' => 10]);
        $this->assertSame(900.0, $this->pricing->finalPrice($this->product));

        $discount->update(['percent' => 20]);
        $this->assertSame(800.0, $this->pricing->finalPrice($this->product));
    }
}