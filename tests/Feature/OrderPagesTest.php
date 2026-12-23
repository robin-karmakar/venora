<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPagesTest extends TestCase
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
            'stock' => 10,
            'sizes' => ['M'],
            'colors' => ['Black'],
            'is_active' => true,
        ]);
        $this->user = User::factory()->create();
    }

    private function placeOrder(?User $user = null, int $quantity = 2): Order
    {
        $user ??= $this->user;

        app(CartService::class)->forUser($user)->add($this->product, 'M', 'Black', $quantity);

        return app(OrderService::class)->place($user, [
            'customer_name' => 'Rahim',
            'phone' => '+8801700000000',
            'address' => 'House 5, Road 3, Chattogram',
        ]);
    }

    // ------------------------------------------------------------ access

    public function test_guest_is_sent_to_login(): void
    {
        $order = $this->placeOrder();

        $this->get('/orders')->assertRedirect(route('login'));
        $this->get("/orders/{$order->id}")->assertRedirect(route('login'));
        $this->post("/orders/{$order->id}/cancel")->assertRedirect(route('login'));
    }

    // -------------------------------------------------------------- list

    public function test_my_orders_lists_only_my_orders(): void
    {
        $mine = $this->placeOrder();
        $other = $this->placeOrder(User::factory()->create(), 1);

        $this->actingAs($this->user)->get('/orders')
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($other->order_number);
    }

    public function test_empty_state_is_shown_when_there_are_no_orders(): void
    {
        $this->actingAs($this->user)->get('/orders')->assertOk()->assertSee('No orders yet');
    }

    public function test_orders_are_paginated(): void
    {
        $this->product->update(['stock' => 100]);

        for ($i = 0; $i < 12; $i++) {
            $this->placeOrder(null, 1);
        }

        $this->actingAs($this->user)->get('/orders')->assertOk();
        $this->assertCount(10, $this->actingAs($this->user)->get('/orders')->viewData('orders'));
        $this->assertCount(2, $this->get('/orders?page=2')->viewData('orders'));
    }

    // ------------------------------------------------------------ details

    public function test_order_details_show_items_totals_and_status(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->user)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Shirt')
            ->assertSee('Size: M')
            ->assertSee('Pending')
            ->assertSee('Cancel Order');
    }

    public function test_someone_elses_order_is_not_found(): void
    {
        $order = $this->placeOrder();

        $this->actingAs(User::factory()->create())->get("/orders/{$order->id}")->assertNotFound();
    }

    public function test_admin_cannot_use_the_customer_pages_to_open_someone_elses_order(): void
    {
        $order = $this->placeOrder();
        
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get("/orders/{$order->id}")->assertNotFound();
    }

    // ------------------------------------------------------------- cancel

    public function test_customer_can_cancel_a_pending_order_and_stock_returns(): void
    {
        $order = $this->placeOrder(null, 3);
        $this->assertSame(7, $this->product->fresh()->stock);

        $this->actingAs($this->user)->post("/orders/{$order->id}/cancel")
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_stock_returns_only_once_when_cancel_is_sent_twice(): void
    {
        $order = $this->placeOrder(null, 3);

        $this->actingAs($this->user)->post("/orders/{$order->id}/cancel");
        $this->post("/orders/{$order->id}/cancel")->assertSessionHas('error');

        $this->assertSame(10, $this->product->fresh()->stock); // not 13
    }

    public function test_confirmed_order_can_still_be_cancelled(): void
    {
        $order = $this->placeOrder();
        $order->update(['status' => 'confirmed']);

        $this->actingAs($this->user)->post("/orders/{$order->id}/cancel")->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_shipped_and_delivered_orders_cannot_be_cancelled_by_the_customer(): void
    {
        foreach (['shipped', 'delivered'] as $status) {
            $order = $this->placeOrder(null, 1);
            $order->update(['status' => $status]);
            $stock = $this->product->fresh()->stock;

            $this->actingAs($this->user)->post("/orders/{$order->id}/cancel")->assertSessionHas('error');

            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame($stock, $this->product->fresh()->stock);
        }
    }

    public function test_customer_cannot_cancel_someone_elses_order(): void
    {
        $order = $this->placeOrder();
        $stock = $this->product->fresh()->stock;

        $this->actingAs(User::factory()->create())->post("/orders/{$order->id}/cancel")->assertNotFound();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame($stock, $this->product->fresh()->stock);
    }

    public function test_cancel_button_is_hidden_for_cancelled_and_shipped_orders(): void
    {
        $cancelled = $this->placeOrder(null, 1);
        $this->actingAs($this->user)->post("/orders/{$cancelled->id}/cancel");

        $shipped = $this->placeOrder(null, 1);
        $shipped->update(['status' => 'shipped']);

        $this->get("/orders/{$cancelled->id}")->assertOk()->assertDontSee('Cancel Order')->assertSee('Cancelled');
        $this->get("/orders/{$shipped->id}")->assertOk()->assertDontSee('Cancel Order')->assertSee('Shipped');
    }

    public function test_cancelled_order_keeps_its_snapshot_and_totals(): void
    {
        $order = $this->placeOrder(null, 2);
        $this->actingAs($this->user)->post("/orders/{$order->id}/cancel");

        $this->get("/orders/{$order->id}")->assertOk()->assertSee('Shirt')->assertSee('৳2,000');
    }

    // ------------------------------------------------------------- header

    public function test_header_has_a_my_orders_link_for_logged_in_users(): void
    {
        $this->actingAs($this->user)->get(route('home'))->assertOk()->assertSee(route('orders.index'), false);
    }
}