<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function valid(array $override = []): array
    {
        return $override + [
            'store_name' => 'Acme Wear',
            'store_tagline' => 'Dress well.',
            'store_phone' => '+8801700000000',
            'store_email' => 'hello@acme.test',
            'store_address' => 'Dhaka, Bangladesh',
            'social_facebook' => 'https://facebook.com/acme',
            'social_instagram' => 'https://instagram.com/acme',
            'social_youtube' => 'https://youtube.com/@acme',
            'social_whatsapp' => '+8801700000000',
            'return_days' => 10,
            'currency_symbol' => '$',
        ];
    }

    // ------------------------------------------------------ authorization

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/store')->assertRedirect(route('login'));
    }

    public function test_customer_gets_403_and_cannot_save(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/store')->assertForbidden();
        $this->put('/admin/store', $this->valid())->assertForbidden();

        $this->assertNotSame('Acme Wear', StoreSetting::get('store_name'));
    }

    public function test_admin_can_open_the_page_with_current_values(): void
    {
        StoreSetting::put('store_name', 'Current Name');

        $this->actingAs($this->admin)->get('/admin/store')
            ->assertOk()
            ->assertSee('Current Name');
    }

    // ------------------------------------------------------------- saving

    public function test_admin_can_save_all_settings(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid())
            ->assertRedirect(route('admin.store.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Acme Wear', StoreSetting::get('store_name'));
        $this->assertSame('Dhaka, Bangladesh', StoreSetting::get('store_address'));
        $this->assertSame('https://facebook.com/acme', StoreSetting::get('social_facebook'));
        $this->assertSame('10', StoreSetting::get('return_days'));
        $this->assertSame('$', StoreSetting::get('currency_symbol'));
    }

    public function test_empty_optional_fields_are_saved_as_empty_text(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid([
            'store_tagline' => '',
            'store_phone' => '',
            'social_facebook' => '',
            'social_whatsapp' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('', StoreSetting::get('social_facebook'));
        $this->assertSame('', StoreSetting::get('store_phone'));
        $this->assertSame('', StoreSetting::allSettings()['social_whatsapp']);
    }

    public function test_changed_currency_symbol_is_used_for_prices(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid(['currency_symbol' => '₹']));

        $this->app->forgetInstance('store.settings'); // a real request starts fresh

        $this->assertSame('₹1,999', Money::bdt(1999));
    }

    public function test_only_known_settings_can_be_saved(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid([
            'secret_thing' => 'x',
            'shipping_charge' => '9999',
        ]));

        $this->assertNull(StoreSetting::where('key', 'secret_thing')->first());
        $this->assertNotSame('9999', StoreSetting::get('shipping_charge')); // shipping has its own page
    }

    public function test_saving_does_not_touch_shipping_settings(): void
    {
        StoreSetting::put('shipping_charge', '150');

        $this->actingAs($this->admin)->put('/admin/store', $this->valid());

        $this->assertSame('150', StoreSetting::get('shipping_charge'));
    }

    // --------------------------------------------------------- validation

    public function test_store_name_is_required(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid(['store_name' => '']))
            ->assertSessionHasErrors('store_name');
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid(['store_email' => 'not-an-email']))
            ->assertSessionHasErrors('store_email');
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid(['store_phone' => 'call me']))
            ->assertSessionHasErrors('store_phone');
    }

    public function test_social_links_must_be_https(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/store', $this->valid(['social_facebook' => 'http://facebook.com/acme']))
            ->assertSessionHasErrors('social_facebook');
        $this->put('/admin/store', $this->valid(['social_instagram' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('social_instagram');
        $this->put('/admin/store', $this->valid(['social_youtube' => 'youtube.com/acme']))
            ->assertSessionHasErrors('social_youtube');
    }


    public function test_return_days_must_be_between_0_and_365(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/store', $this->valid(['return_days' => -1]))->assertSessionHasErrors('return_days');
        $this->put('/admin/store', $this->valid(['return_days' => 400]))->assertSessionHasErrors('return_days');
        $this->put('/admin/store', $this->valid(['return_days' => 'abc']))->assertSessionHasErrors('return_days');
        $this->put('/admin/store', $this->valid(['return_days' => 0]))->assertSessionHasNoErrors();
    }

    public function test_currency_symbol_is_required_and_short(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/store', $this->valid(['currency_symbol' => '']))->assertSessionHasErrors('currency_symbol');
        $this->put('/admin/store', $this->valid(['currency_symbol' => 'TOOLONG']))->assertSessionHasErrors('currency_symbol');
    }

    public function test_failed_validation_saves_nothing(): void
    {
        $this->actingAs($this->admin)->put('/admin/store', $this->valid(['store_name' => 'Should Not Save', 'return_days' => -5]));

        $this->assertNotSame('Should Not Save', StoreSetting::get('store_name'));
    }

    public function test_admin_menu_has_the_store_link(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee(route('admin.store.edit'));
    }
    public function test_whatsapp_accepts_a_valid_phone_number(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/store', $this->valid(['social_whatsapp' => '+8801700000000']))->assertSessionHasNoErrors();
        $this->put('/admin/store', $this->valid(['social_whatsapp' => '01700 000000']))->assertSessionHasNoErrors();
    }

    public function test_whatsapp_accepts_a_wa_me_link(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/store', $this->valid(['social_whatsapp' => 'https://wa.me/8801700000000']))->assertSessionHasNoErrors();
        $this->put('/admin/store', $this->valid(['social_whatsapp' => 'https://wa.me/8801700000000?text=Hello']))->assertSessionHasNoErrors();
        $this->assertSame('https://wa.me/8801700000000?text=Hello', StoreSetting::get('social_whatsapp'));
    }

    public function test_whatsapp_rejects_other_websites_and_bad_values(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            'https://example.com',                    // other https site
            'https://evil.com/wa.me/8801700000000',   // wa.me only in the path
            'https://wa.me.evil.com/8801700000000',   // look-alike domain
            'https://wa.me@evil.com/8801700000000',   // credentials trick
            'https://wa.me/',                         // no number
            'https://wa.me/abc',                      // not a number
            'http://wa.me/8801700000000',             // not https
            'javascript:alert(1)',
            'hello',
        ] as $bad) {
            $this->put('/admin/store', $this->valid(['social_whatsapp' => $bad]))
                ->assertSessionHasErrors('social_whatsapp');
        }
    }
}