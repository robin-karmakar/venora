<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountPriorityAndBadgeTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        foreach (StoreSetting::DEFAULTS as $key => $value) {
            StoreSetting::put($key, $value);
        }

        $this->category = Category::create([
            'name' => 'Men',
            'slug' => 'men',
        ]);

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
            'show_name_on_cards' => false,
        ]);
    }

    private function fresh(): Product
    {
        return Product::find($this->product->id);
    }

    // ------------------------------------------------ overlap and priority

    public function test_two_storewide_discounts_can_both_run_and_the_higher_percent_prices(): void
    {
        $a = $this->discount([
            'name' => 'gorom offer',
            'percent' => 35,
        ]);

        $b = $this->discount([
            'name' => 'Hot Winter',
            'percent' => 25,
        ]);

        $this->assertSame('running', $a->status);
        $this->assertSame('running', $b->status);
        $this->assertTrue($b->fresh()->is_active);

        $this->assertSame(650.0, $this->fresh()->final_price);
    }

    public function test_product_discount_beats_a_bigger_storewide_discount(): void
    {
        $this->discount([
            'name' => 'gorom offer',
            'percent' => 35,
        ]);

        $this->discount([
            'name' => 'Shirt Deal',
            'type' => 'product',
            'product_id' => $this->product->id,
            'percent' => 5,
        ]);

        $this->assertSame(950.0, $this->fresh()->final_price);
        $this->assertSame('5% OFF', $this->fresh()->badge_label);
    }

    public function test_tie_on_the_same_level_is_won_by_the_newer_discount(): void
    {
        $this->discount([
            'name' => 'Older',
            'percent' => 30,
        ]);

        $this->discount([
            'name' => 'Newer',
            'percent' => 30,
        ]);

        $this->assertSame(700.0, $this->fresh()->final_price);

        $this->assertSame(
            'Newer',
            app(\App\Services\PricingService::class)->topDiscount()->name
        );
    }

    public function test_scheduled_and_expired_discounts_change_neither_price_nor_badge(): void
    {
        $this->discount([
            'starts_at' => now()->addDay(),
            'show_name_on_cards' => true,
        ]);

        $this->discount([
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDay(),
            'show_name_on_cards' => true,
        ]);

        $this->assertSame(1000.0, $this->fresh()->final_price);
        $this->assertNull($this->fresh()->badge_label);
    }

    public function test_inactive_discount_gives_no_badge(): void
    {
        $this->discount([
            'is_active' => false,
            'show_name_on_cards' => true,
        ]);

        $this->assertNull($this->fresh()->badge_label);
    }

    // ------------------------------------------------ badge text

    public function test_badge_shows_the_percent_even_when_the_name_option_is_on(): void
    {
        $this->discount([
            'name' => 'Hot Winter',
            'percent' => 25,
            'show_name_on_cards' => true,
        ]);

        $this->assertSame('25% OFF', $this->fresh()->badge_label);
    }

    public function test_badge_shows_the_percent_when_the_name_option_is_off(): void
    {
        $this->discount([
            'name' => 'Hot Winter',
            'percent' => 25,
            'show_name_on_cards' => false,
        ]);

        $this->assertSame('25% OFF', $this->fresh()->badge_label);
    }

    public function test_no_discount_means_no_badge(): void
    {
        $this->assertNull($this->fresh()->badge_label);
    }

    public function test_the_badge_follows_the_winning_discount_percent(): void
    {
        $this->discount([
            'name' => 'gorom offer',
            'percent' => 35,
        ]);

        $this->discount([
            'name' => 'Hot Winter',
            'percent' => 25,
        ]);

        $this->assertSame('35% OFF', $this->fresh()->badge_label);
    }

    public function test_cards_show_percent_only_and_never_the_name_or_sale(): void
    {
        $this->discount([
            'name' => 'Hot Winter',
            'percent' => 35,
            'show_name_on_cards' => true,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('35% OFF')
            ->assertDontSee('Hot Winter')
            ->assertDontSee('>Sale<', false);

        $this->get(route('products.index', ['category' => 'men']))
            ->assertOk()
            ->assertSee('35% OFF')
            ->assertDontSee('Hot Winter');
    }

    public function test_related_products_show_percent_only(): void
    {
        $other = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Trousers',
            'slug' => 'trousers',
            'price' => 2000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->discount([
            'name' => 'Hot Winter',
            'percent' => 30,
        ]);

        $this->get(route('products.show', $other))
            ->assertOk()
            ->assertSee('30% OFF')
            ->assertDontSee('Hot Winter');
    }

    public function test_banner_shows_the_name_and_percent_when_the_option_is_on(): void
    {
        $this->discount(['name' => 'gorom offer', 'percent' => 35, 'show_name_on_cards' => true]);
        $this->discount(['name' => 'Hot Winter', 'percent' => 25, 'show_name_on_cards' => true]);

        $this->get(route('home'))->assertOk()
            ->assertSee('gorom offer')
            ->assertSee('35% OFF')
            ->assertDontSee('Hot Winter');
    }

    public function test_banner_hides_the_name_when_the_option_is_off(): void
    {
        $this->discount(['name' => 'gorom offer', 'percent' => 35, 'show_name_on_cards' => false]);

        $this->get(route('home'))->assertOk()
            ->assertDontSee('gorom offer')
            ->assertSee('Up to')
            ->assertSee('35% OFF');
    }

    public function test_banner_follows_the_winning_discount_option(): void
    {
        // The 35% winner has the name OFF; the 25% loser has it ON -> no name on the banner
        $this->discount(['name' => 'gorom offer', 'percent' => 35, 'show_name_on_cards' => false]);
        $this->discount(['name' => 'Hot Winter', 'percent' => 25, 'show_name_on_cards' => true]);

        $this->get(route('home'))->assertOk()->assertDontSee('Hot Winter')->assertDontSee('gorom offer');
    }

    public function test_banner_is_hidden_when_no_discount_is_running(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('On Selected Items');
    }

    // ------------------------------------------------ admin form

    public function test_admin_can_save_the_checkbox_and_the_name_is_kept_when_it_is_off(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/discounts', [
            'name' => 'Hot Winter',
            'type' => 'store',
            'percent' => 25,
            'is_active' => 1,
            'show_name_on_cards' => 1,
        ]);

        $discount = Discount::firstOrFail();

        $this->assertTrue($discount->show_name_on_cards);

        $this->put("/admin/discounts/{$discount->id}", [
            'name' => 'Hot Winter',
            'type' => 'store',
            'percent' => 25,
            'is_active' => 1,
        ]);

        $discount->refresh();

        $this->assertFalse($discount->show_name_on_cards);
        $this->assertSame('Hot Winter', $discount->name);
    }

    public function test_new_discount_form_has_the_checkbox_on_by_default(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)
            ->get('/admin/discounts/create')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/name="show_name_on_cards"[^>]*checked/',
            $html
        );
    }

    public function test_edit_form_keeps_the_saved_state(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $discount = $this->discount([
            'show_name_on_cards' => false,
        ]);

        $html = $this->actingAs($admin)
            ->get("/admin/discounts/{$discount->id}/edit")
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/name="show_name_on_cards"[^>]*checked/',
            $html
        );
    }

    public function test_existing_discounts_default_to_the_generic_badge(): void
    {
        $discount = Discount::create([
            'name' => 'Old',
            'type' => 'store',
            'percent' => 10,
            'is_active' => true,
        ]);

        $this->assertFalse($discount->fresh()->show_name_on_cards);
    }
}