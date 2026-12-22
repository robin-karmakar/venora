<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontStoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function set(string $key, string $value): void
    {
        StoreSetting::put($key, $value);
        $this->app->forgetInstance('store.settings');
    }

    public function test_store_name_shows_in_title_header_footer_and_hero(): void
    {
        $this->set('store_name', 'Acme Wear');

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('| Acme Wear</title>', $html);
        $this->assertStringContainsString('Quality. Elegance. Acme Wear.', $html);
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'Acme Wear'));
        $this->assertStringNotContainsString('VÉNORA', $html);
    }

    public function test_store_name_shows_on_login_and_admin_pages(): void
    {
        $this->set('store_name', 'Acme Wear');

        $this->get(route('login'))->assertOk()->assertSee('Acme Wear');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Acme Wear');
    }

    public function test_tagline_address_and_email_show_in_the_footer(): void
    {
        $this->set('store_tagline', 'Dress well, always.');
        $this->set('store_address', 'Dhaka, Bangladesh');
        $this->set('store_email', 'hi@acme.test');

        $this->get(route('home'))->assertOk()
            ->assertSee('Dress well, always.')
            ->assertSee('Dhaka, Bangladesh')
            ->assertSee('mailto:hi@acme.test', false);
    }

    public function test_empty_contact_lines_are_hidden(): void
    {
        $this->set('store_address', '');
        $this->set('store_email', '');
        $this->set('store_phone', '');

        $this->get(route('home'))->assertOk()
            ->assertDontSee('mailto:', false)
            ->assertDontSee('tel:', false)
            ->assertDontSee('Chattogram');
    }

    public function test_phone_is_a_clickable_tel_link(): void
    {
        $this->set('store_phone', '+880 1700-000000');

        $this->get(route('home'))->assertOk()
            ->assertSee('href="tel:+8801700000000"', false)
            ->assertSee('+880 1700-000000');
    }

    public function test_empty_social_links_hide_the_icons(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        foreach (['Facebook', 'Instagram', 'YouTube', 'WhatsApp'] as $label) {
            $this->assertStringNotContainsString('aria-label="' . $label . '"', $html);
        }
    }

    public function test_only_filled_social_links_show_icons(): void
    {
        $this->set('social_facebook', 'https://facebook.com/acme');

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Facebook"', $html);
        $this->assertStringContainsString('href="https://facebook.com/acme"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringNotContainsString('aria-label="Instagram"', $html);
        $this->assertStringNotContainsString('aria-label="YouTube"', $html);
    }

    public function test_whatsapp_number_becomes_a_wa_me_link(): void
    {
        $this->set('social_whatsapp', '+880 1700-000000');

        $this->get(route('home'))->assertOk()
            ->assertSee('href="https://wa.me/8801700000000"', false);
    }

    public function test_whatsapp_link_is_used_as_it_is(): void
    {
        $this->set('social_whatsapp', 'https://wa.me/8801711111111');

        $this->get(route('home'))->assertOk()
            ->assertSee('href="https://wa.me/8801711111111"', false);
    }

    public function test_return_days_show_in_footer_and_benefits(): void
    {
        $this->set('return_days', '10');

        $this->get(route('home'))->assertOk()
            ->assertSee('Easy returns within 10 days')
            ->assertSee('Within 10 Days')
            ->assertDontSee('7 days')
            ->assertDontSee('7 Days');
    }

    public function test_one_return_day_uses_the_singular(): void
    {
        $this->set('return_days', '1');

        $this->get(route('home'))->assertOk()->assertSee('Easy returns within 1 day');
    }

    public function test_zero_return_days_hides_the_returns_promise(): void
    {
        $this->set('return_days', '0');

        $this->get(route('home'))->assertOk()
            ->assertDontSee('Easy returns')
            ->assertDontSee('Easy Returns')
            ->assertSee('Quality Assured');
    }

    public function test_return_days_show_on_the_product_shipping_tab(): void
    {
        $this->set('return_days', '14');
        $category = \App\Models\Category::create(['name' => 'Men', 'slug' => 'men']);
        $product = \App\Models\Product::create([
            'category_id' => $category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('Easy returns within 14 days');
    }

    public function test_announcement_bar_left_side_shows_free_shipping(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Free shipping on orders over');
    }

    public function test_admin_shipping_form_uses_the_currency_symbol(): void
    {
        $this->set('currency_symbol', '$');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/shipping')->assertOk()
            ->assertSee('Standard shipping charge ($)')
            ->assertSee('Minimum order for free shipping ($)');
    }
}