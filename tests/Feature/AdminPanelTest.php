<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    private function validDiscount(array $override = []): array
    {
        return $override + ['name' => 'Winter Sale', 'type' => 'store', 'percent' => 20, 'is_active' => 1];
    }

    // ------------------------------------------------------ authorization

    public function test_guest_is_sent_to_login_for_admin_pages(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/discounts')->assertRedirect(route('login'));
        $this->get('/admin/shipping')->assertRedirect(route('login'));
    }

    public function test_customer_gets_403_on_every_admin_page(): void
    {
        $this->actingAs($this->customer);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/discounts')->assertForbidden();
        $this->get('/admin/discounts/create')->assertForbidden();
        $this->get('/admin/shipping')->assertForbidden();
    }

    public function test_customer_cannot_change_anything(): void
    {
        $this->actingAs($this->customer);

        $this->post('/admin/discounts', $this->validDiscount())->assertForbidden();
        $this->put('/admin/shipping', ['shipping_charge' => 1, 'free_shipping_min_amount' => 1])->assertForbidden();

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_admin_can_open_the_admin_pages(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/discounts')->assertOk();
        $this->get('/admin/discounts/create')->assertOk();
        $this->get('/admin/shipping')->assertOk();
    }

    public function test_admin_login_redirects_to_the_admin_panel(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_login_goes_to_the_storefront(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('home'));
    }

    // ---------------------------------------------------------- discounts

    public function test_admin_can_create_a_storewide_discount(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/discounts', $this->validDiscount())
            ->assertRedirect(route('admin.discounts.index'));

        $this->assertDatabaseHas('discounts', ['name' => 'Winter Sale', 'type' => 'store', 'percent' => 20]);
    }

    public function test_admin_can_create_a_hundred_percent_discount(): void
    {
        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount(['percent' => 100]));

        $this->assertDatabaseHas('discounts', ['percent' => 100]);
    }

    public function test_discount_above_hundred_or_below_one_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/discounts', $this->validDiscount(['percent' => 101]))->assertSessionHasErrors('percent');
        $this->post('/admin/discounts', $this->validDiscount(['percent' => 0]))->assertSessionHasErrors('percent');

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_category_discount_needs_a_category(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/discounts', $this->validDiscount(['type' => 'category']))
            ->assertSessionHasErrors('category_id');
    }

    public function test_product_discount_needs_a_product(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/discounts', $this->validDiscount(['type' => 'product']))
            ->assertSessionHasErrors('product_id');
    }

    public function test_end_date_must_be_after_the_start_date(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/discounts', $this->validDiscount([
                'starts_at' => '2026-12-10T10:00',
                'ends_at' => '2026-12-09T10:00',
            ]))
            ->assertSessionHasErrors('ends_at');
    }

    public function test_admin_can_create_a_category_discount(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);

        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount([
            'type' => 'category',
            'category_id' => $category->id,
        ]));

        $this->assertDatabaseHas('discounts', ['type' => 'category', 'category_id' => $category->id]);
    }

    public function test_admin_can_edit_toggle_and_delete_a_discount(): void
    {
        $this->actingAs($this->admin);
        $discount = Discount::create(['name' => 'Old', 'type' => 'store', 'percent' => 10, 'is_active' => true]);

        $this->put("/admin/discounts/{$discount->id}", $this->validDiscount(['name' => 'New', 'percent' => 30]));
        $this->assertDatabaseHas('discounts', ['id' => $discount->id, 'name' => 'New', 'percent' => 30]);

        $this->patch("/admin/discounts/{$discount->id}/toggle");
        $this->assertFalse($discount->fresh()->is_active);

        $this->delete("/admin/discounts/{$discount->id}");
        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_a_discount_made_in_the_admin_changes_the_product_price(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount(['percent' => 25]));

        $this->assertSame(750.0, $product->fresh()->final_price);
    }

    // ----------------------------------------------------------- shipping

    public function test_admin_can_update_shipping_settings(): void
    {
        $this->actingAs($this->admin)->put('/admin/shipping', [
            'shipping_charge' => 120,
            'free_shipping_min_amount' => 3000,
            'free_shipping_enabled' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('120', StoreSetting::get('shipping_charge'));
        $this->assertSame('3000', StoreSetting::get('free_shipping_min_amount'));
        $this->assertSame('1', StoreSetting::get('free_shipping_enabled'));
    }

    public function test_unchecked_free_shipping_is_saved_as_disabled(): void
    {
        $this->actingAs($this->admin)->put('/admin/shipping', [
            'shipping_charge' => 60,
            'free_shipping_min_amount' => 1999,
        ]);

        $this->assertSame('0', StoreSetting::get('free_shipping_enabled'));
    }

    public function test_shipping_settings_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/shipping', ['shipping_charge' => -5, 'free_shipping_min_amount' => 'abc'])
            ->assertSessionHasErrors(['shipping_charge', 'free_shipping_min_amount']);
    }
    public function test_dhaka_input_is_saved_as_utc(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);

        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount([
            'starts_at' => '2026-12-13T12:00',
            'ends_at' => '2026-12-14T12:00',
        ]));

        $discount = Discount::firstOrFail();

        $this->assertSame('2026-12-13 06:00:00', $discount->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-14 06:00:00', $discount->ends_at->format('Y-m-d H:i:s'));
    }

    public function test_edit_form_shows_the_same_local_time_that_was_typed(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount([
            'starts_at' => '2026-12-13T12:00',
        ]));
        $discount = Discount::firstOrFail();

        $this->get("/admin/discounts/{$discount->id}/edit")
            ->assertOk()
            ->assertSee('value="2026-12-13T12:00"', false);
    }

    public function test_list_shows_dhaka_time_not_utc(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        Discount::create([
            'name' => 'Listed',
            'type' => 'store',
            'percent' => 10,
            'is_active' => true,
            'starts_at' => '2026-12-13 06:00:00', // UTC
        ]);

        $this->actingAs($this->admin)->get('/admin/discounts')
            ->assertSee('13 Dec 2026 12:00');
    }

    public function test_discount_that_started_a_minute_ago_in_dhaka_time_is_running(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        $localMinuteAgo = now()->setTimezone('Asia/Dhaka')->subMinute()->format('Y-m-d\TH:i');

        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount([
            'starts_at' => $localMinuteAgo,
        ]));

        $this->assertSame('running', Discount::firstOrFail()->status);
    }

    public function test_discount_starting_in_an_hour_is_scheduled(): void
    {
        config(['app.display_timezone' => 'Asia/Dhaka']);
        $localLater = now()->setTimezone('Asia/Dhaka')->addHour()->format('Y-m-d\TH:i');

        $this->actingAs($this->admin)->post('/admin/discounts', $this->validDiscount([
            'starts_at' => $localLater,
        ]));

        $this->assertSame('scheduled', Discount::firstOrFail()->status);
    }

    public function test_invalid_date_text_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/discounts', $this->validDiscount(['starts_at' => '2026-02-30T10:00']))
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('discounts', 0);
    }    
}