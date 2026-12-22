<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Services\PricingService;
use App\Support\Money;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSettingsBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Within one test the app instance lives on, so after changing a setting we drop the
     * request-scoped copy. A real request does this automatically.
     */
    private function refreshSettings(): void
    {
        $this->app->forgetInstance('store.settings');
    }

    // ------------------------------------------------------------ defaults

    public function test_defaults_contain_every_required_setting(): void
    {
        foreach ([
            'store_name',
            'store_tagline',
            'store_phone',
            'store_email',
            'store_address',
            'social_facebook',
            'social_instagram',
            'social_youtube',
            'social_whatsapp',
            'return_days',
            'currency_symbol',
            'shipping_charge',
            'free_shipping_enabled',
            'free_shipping_min_amount',
        ] as $key) {
            $this->assertArrayHasKey($key, StoreSetting::DEFAULTS, "Missing default: {$key}");
        }

        $this->assertSame('৳', StoreSetting::DEFAULTS['currency_symbol']);
    }

    public function test_all_settings_falls_back_to_defaults_when_the_table_is_empty(): void
    {
        $settings = StoreSetting::allSettings();

        $this->assertSame('VÉNORA', $settings['store_name']);
        $this->assertSame('৳', $settings['currency_symbol']);
    }

    public function test_saved_values_win_over_defaults_and_empty_text_is_kept(): void
    {
        StoreSetting::put('store_name', 'Acme Wear');
        StoreSetting::put('store_phone', '');

        $settings = StoreSetting::allSettings();

        $this->assertSame('Acme Wear', $settings['store_name']);
        $this->assertSame('', $settings['store_phone']);
    }

    public function test_unknown_keys_in_the_table_are_not_exposed(): void
    {
        StoreSetting::put('secret_thing', 'x');

        $this->assertArrayNotHasKey('secret_thing', StoreSetting::allSettings());
    }

    // -------------------------------------------------------------- seeder

    public function test_seeder_creates_all_missing_settings(): void
    {
        $this->seed(PricingSeeder::class);

        $this->assertSame(count(StoreSetting::DEFAULTS), StoreSetting::count());
    }

    public function test_seeder_does_not_overwrite_existing_values(): void
    {
        StoreSetting::put('shipping_charge', '150');
        StoreSetting::put('store_name', 'Client Store');
        StoreSetting::put('currency_symbol', '$');

        $this->seed(PricingSeeder::class);

        $this->assertSame('150', StoreSetting::get('shipping_charge'));
        $this->assertSame('Client Store', StoreSetting::get('store_name'));
        $this->assertSame('$', StoreSetting::get('currency_symbol'));
    }

    public function test_running_the_seeder_twice_creates_no_duplicates(): void
    {
        $this->seed(PricingSeeder::class);
        $this->seed(PricingSeeder::class);

        $this->assertSame(count(StoreSetting::DEFAULTS), StoreSetting::count());
    }

    // --------------------------------------------------------------- money

    public function test_money_uses_taka_by_default(): void
    {
        $this->assertSame('৳3,200', Money::format(3200));
    }

    public function test_money_uses_the_symbol_from_the_database(): void
    {
        StoreSetting::put('currency_symbol', '$');
        $this->refreshSettings();

        $this->assertSame('$3,200', Money::format(3200));
    }

    public function test_old_bdt_method_still_works_and_follows_the_setting(): void
    {
        $this->assertSame('৳1,999', Money::bdt(1999));

        StoreSetting::put('currency_symbol', '₹');
        $this->refreshSettings();

        $this->assertSame('₹1,999', Money::bdt(1999));
    }

    public function test_empty_currency_symbol_falls_back_to_taka(): void
    {
        StoreSetting::put('currency_symbol', '');
        $this->refreshSettings();

        $this->assertSame('৳500', Money::format(500));
    }

    public function test_money_accepts_strings_and_rounds_to_whole_units(): void
    {
        $this->assertSame('৳1,000', Money::format('999.60'));
        $this->assertSame('৳0', Money::format(0));
    }

    public function test_money_has_no_static_cache(): void
    {
        $this->assertSame([], (new \ReflectionClass(Money::class))->getStaticProperties());
    }

    // ------------------------------------------------------ views and pages

    public function test_store_data_is_shared_with_the_storefront(): void
    {
        StoreSetting::put('store_name', 'Acme Wear');

        $this->assertSame('Acme Wear', $this->get(route('home'))->assertOk()->viewData('store')['store_name']);
    }

    public function test_changed_store_data_shows_on_the_next_request(): void
    {
        $this->get(route('home'));
        StoreSetting::put('store_name', 'Changed Name');
        $this->refreshSettings();

        $this->assertSame('Changed Name', $this->get(route('home'))->viewData('store')['store_name']);
    }

    public function test_store_data_is_shared_with_cart_and_login_pages(): void
    {
        $this->assertNotNull($this->get(route('cart.index'))->assertOk()->viewData('store'));
        $this->assertNotNull($this->get(route('login'))->assertOk()->viewData('store'));
    }

    // ----------------------------------------- existing logic stays intact

    public function test_shipping_rules_still_read_from_the_database(): void
    {
        StoreSetting::put('shipping_charge', '90');
        StoreSetting::put('free_shipping_min_amount', '500');

        $pricing = new PricingService();

        $this->assertSame(90.0, $pricing->shippingFor(100));
        $this->assertSame(0.0, $pricing->shippingFor(500));
    }

    public function test_application_timezone_is_still_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }
}