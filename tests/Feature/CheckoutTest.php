<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        foreach (StoreSetting::DEFAULTS as $key => $value) {
            StoreSetting::put($key, $value);
        }

        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'sizes' => ['M', 'L'],
            'colors' => ['Black'],
            'is_active' => true,
        ]);
        $this->user = User::factory()->create(['password' => 'password123']);
    }

    private function fill(int $quantity = 2): void
    {
        app(CartService::class)->forUser($this->user)->add($this->product, 'M', 'Black', $quantity);
    }

    private function data(array $override = []): array
    {
        return $override + [
            'customer_name' => 'Rahim Uddin',
            'phone' => '+8801700000000',
            'address' => 'House 5, Road 3, Agrabad, Chattogram',
        ];
    }

    // -------------------------------------------------------- access

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->post('/checkout', $this->data())->assertRedirect(route('login'));
    }

    public function test_guest_cart_is_merged_and_user_returns_to_checkout_after_login(): void
    {
        $this->post(route('cart.store'), [
            'product_id' => $this->product->id,
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 2,
        ]);

        $this->get('/checkout')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password123'])
            ->assertRedirect(route('checkout'));

        $this->assertDatabaseHas('carts', ['user_id' => $this->user->id, 'quantity' => 2]);
        $this->get('/checkout')->assertOk();
    }

    public function test_empty_cart_is_sent_back_to_the_cart_page(): void
    {
        $this->actingAs($this->user)->get('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_cart_with_a_problem_cannot_open_checkout(): void
    {
        $this->fill(1);
        $this->product->update(['is_active' => false]);

        $this->actingAs($this->user)->get('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_checkout_page_shows_the_server_calculated_summary(): void
    {
        Discount::create(['name' => 'Sale', 'type' => 'store', 'percent' => 10, 'is_active' => true]);
        $this->fill(1); // 900 + 60 shipping

        $this->actingAs($this->user)->get('/checkout')
            ->assertOk()
            ->assertSee('Shirt')
            ->assertSee('৳900')
            ->assertSee('৳960')
            ->assertSee('Cash on Delivery');
    }

    public function test_cart_page_checkout_button_is_now_a_link(): void
    {
        $this->fill(1);

        $this->actingAs($this->user)->get(route('cart.index'))
            ->assertOk()
            ->assertSee(route('checkout'), false);
    }

    // ------------------------------------------------------ placing

    public function test_customer_can_place_an_order(): void
    {
        $this->fill(2);

        $response = $this->actingAs($this->user)->post('/checkout', $this->data());

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.confirmation', $order));

        $this->assertSame($this->user->id, $order->user_id);
        $this->assertSame('Rahim Uddin', $order->customer_name);
        $this->assertSame('pending', $order->status);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(3, $this->product->fresh()->stock);
        $this->assertDatabaseCount('carts', 0);
    }

    public function test_phone_is_saved_without_spaces_and_dashes(): void
    {
        $this->fill(1);

        $this->actingAs($this->user)->post('/checkout', $this->data(['phone' => '+880 1700-000000']));

        $this->assertSame('+8801700000000', Order::firstOrFail()->phone);
    }

    public function test_browser_supplied_money_status_and_payment_are_ignored(): void
    {
        $this->fill(1);

        $this->actingAs($this->user)->post('/checkout', $this->data([
            'price' => 1,
            'subtotal' => 1,
            'shipping_charge' => 0,
            'total' => 1,
            'status' => 'delivered',
            'payment_method' => 'bkash',
            'user_id' => 999,
        ]));

        $order = Order::firstOrFail();
        $this->assertSame(1000.0, (float) $order->subtotal);
        $this->assertSame(1060.0, (float) $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame($this->user->id, $order->user_id);
    }

    public function test_second_submit_of_the_same_cart_creates_no_duplicate_order(): void
    {
        $this->fill(2);

        $this->actingAs($this->user)->post('/checkout', $this->data());
        $second = $this->post('/checkout', $this->data());

        $second->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(3, $this->product->fresh()->stock);
    }

    public function test_out_of_stock_at_submit_time_blocks_the_order(): void
    {
        $this->fill(3);
        $this->product->update(['stock' => 1]);

        $this->actingAs($this->user)->post('/checkout', $this->data())
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $this->product->fresh()->stock);
        $this->assertDatabaseCount('carts', 1);
    }

    // --------------------------------------------------- validation

    public function test_name_phone_and_address_are_required(): void
    {
        $this->fill(1);

        $this->actingAs($this->user)->post('/checkout', [])
            ->assertSessionHasErrors(['customer_name', 'phone', 'address']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_valid_international_phone_numbers_are_accepted(): void
    {
        $this->actingAs($this->user);

        foreach (['+8801700000000', '01700-000000', '+1 202 555 0147', '+44 20 7946 0958'] as $phone) {
            $this->fill(1);
            $this->post('/checkout', $this->data(['phone' => $phone]))->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('orders', 4);
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $this->fill(1);
        $this->actingAs($this->user);

        foreach (['abc', '123', '+', '++8801700000000', '8801700000000000000', '017(00)000000', '0170 0000 00x', '01700+000000'] as $phone) {
            $this->post('/checkout', $this->data(['phone' => $phone]))->assertSessionHasErrors('phone');
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_address_must_be_complete_but_not_huge(): void
    {
        $this->fill(1);
        $this->actingAs($this->user);

        $this->post('/checkout', $this->data(['address' => 'Dhaka']))->assertSessionHasErrors('address');
        $this->post('/checkout', $this->data(['address' => str_repeat('a', 501)]))->assertSessionHasErrors('address');
    }

    // ------------------------------------------------ confirmation

    public function test_confirmation_page_shows_the_order(): void
    {
        $this->fill(2);
        $this->actingAs($this->user)->post('/checkout', $this->data());
        $order = Order::firstOrFail();

        $this->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee('Order Placed!')
            ->assertSee($order->order_number)
            ->assertSee('Shirt')
            ->assertSee('Rahim Uddin')
            ->assertSee('Cash on Delivery');
    }

    public function test_someone_elses_confirmation_page_is_not_found(): void
    {
        $this->fill(1);
        $this->actingAs($this->user)->post('/checkout', $this->data());
        $order = Order::firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.confirmation', $order))
            ->assertNotFound();
    }

    public function test_guest_cannot_open_a_confirmation_page(): void
    {
        $this->fill(1);
        $this->actingAs($this->user)->post('/checkout', $this->data());
        $order = Order::firstOrFail();

        auth()->logout();

        $this->get(route('orders.confirmation', $order))->assertRedirect(route('login'));
    }
}