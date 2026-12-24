<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $product;
    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'is_active' => true,
        ]);
    }

    /** An order as it looks AFTER checkout: the stock was already reduced, so tests set it by hand. */
    private function order(string $status = 'pending', array $override = [], int $quantity = 2): Order
    {
        $this->counter++;

        $order = Order::create($override + [
            'order_number' => 'VN-20261224-T' . str_pad((string) $this->counter, 4, '0', STR_PAD_LEFT),
            'customer_name' => 'Rahim Uddin',
            'phone' => '+8801700000000',
            'address' => 'House 5, Road 3, Chattogram',
            'payment_method' => 'cod',
            'status' => $status,
            'subtotal' => 1000 * $quantity,
            'shipping_charge' => 0,
            'total' => 1000 * $quantity,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'product_name' => 'Shirt',
            'price' => 1000,
            'size' => 'M',
            'color' => 'Black',
            'quantity' => $quantity,
        ]);

        return $order;
    }

    // ---------------------------------------------------- authorization

    public function test_guest_is_sent_to_login(): void
    {
        $order = $this->order();

        $this->get('/admin/orders')->assertRedirect(route('login'));
        $this->get("/admin/orders/{$order->id}")->assertRedirect(route('login'));
    }

    public function test_customer_gets_403_and_cannot_change_anything(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/orders')->assertForbidden();
        $this->get("/admin/orders/{$order->id}")->assertForbidden();
        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertForbidden();
        $this->post("/admin/orders/{$order->id}/cancel")->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    // -------------------------------------------------------------- list

    public function test_admin_sees_all_orders(): void
    {
        $a = $this->order('pending', ['customer_name' => 'Alpha Person']);
        $b = $this->order('delivered', ['customer_name' => 'Beta Person']);

        $this->actingAs($this->admin)->get('/admin/orders')
            ->assertOk()
            ->assertSee($a->order_number)
            ->assertSee($b->order_number);
    }

    public function test_search_by_order_number_name_and_phone(): void
    {
        $a = $this->order('pending', ['customer_name' => 'Alpha Person', 'phone' => '+8801711111111']);
        $b = $this->order('pending', ['customer_name' => 'Beta Person', 'phone' => '+8801722222222']);
        $this->actingAs($this->admin);

        $this->get('/admin/orders?q=Alpha')->assertSee($a->order_number)->assertDontSee($b->order_number);
        $this->get('/admin/orders?q=01722222222')->assertSee($b->order_number)->assertDontSee($a->order_number);
        $this->get('/admin/orders?q=' . $a->order_number)->assertSee($a->order_number)->assertDontSee($b->order_number);
    }

    public function test_filter_by_status_ignores_unknown_values(): void
    {
        $pending = $this->order('pending');
        $shipped = $this->order('shipped');
        $this->actingAs($this->admin);

        $this->get('/admin/orders?status=shipped')->assertSee($shipped->order_number)->assertDontSee($pending->order_number);
        $this->get('/admin/orders?status=hacked')->assertOk()->assertSee($pending->order_number)->assertSee($shipped->order_number);
    }

    public function test_empty_list_shows_a_message(): void
    {
        $this->actingAs($this->admin)->get('/admin/orders')->assertOk()->assertSee('No orders found.');
    }

    // ------------------------------------------------------------ details

    public function test_details_show_items_customer_and_totals(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Shirt')
            ->assertSee('Size: M')
            ->assertSee('Rahim Uddin')
            ->assertSee('tel:+8801700000000', false)
            ->assertSee('৳2,000')
            ->assertSee('Mark as Confirmed')
            ->assertSee('Cancel Order');
    }

    public function test_details_still_show_the_snapshot_after_the_product_is_deleted(): void
    {
        $order = $this->order('delivered');
        $this->product->delete();

        $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")->assertOk()->assertSee('Shirt');
    }

    public function test_finished_orders_offer_no_actions(): void
    {
        $delivered = $this->order('delivered');
        $cancelled = $this->order('cancelled');
        $this->actingAs($this->admin);

        $this->get("/admin/orders/{$delivered->id}")->assertDontSee('Cancel Order')->assertSee('No further steps');
        $this->get("/admin/orders/{$cancelled->id}")->assertDontSee('Cancel Order')->assertSee('No further steps');
    }

    // ------------------------------------------------------ status steps

    public function test_status_moves_forward_one_step_at_a_time(): void
    {
        $order = $this->order('pending');
        $this->actingAs($this->admin);

        foreach (['confirmed', 'shipped', 'delivered'] as $status) {
            $this->patch("/admin/orders/{$order->id}/status", ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $order->fresh()->status);
        }

        $this->assertSame(5, $this->product->fresh()->stock); // stock is not touched by normal steps
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $order = $this->order('pending');
        $this->actingAs($this->admin);

        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHas('error');
        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_status_cannot_go_backwards_or_repeat(): void
    {
        $order = $this->order('shipped');
        $this->actingAs($this->admin);

        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertSessionHas('error');
        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHas('error');

        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_delivered_and_cancelled_orders_cannot_be_changed(): void
    {
        $delivered = $this->order('delivered');
        $cancelled = $this->order('cancelled');
        $this->actingAs($this->admin);

        $this->patch("/admin/orders/{$delivered->id}/status", ['status' => 'confirmed'])->assertSessionHas('error');
        $this->patch("/admin/orders/{$cancelled->id}/status", ['status' => 'confirmed'])->assertSessionHas('error');

        $this->assertSame('delivered', $delivered->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_cancelled_cannot_be_set_through_the_status_route(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_unknown_or_missing_status_is_rejected(): void
    {
        $order = $this->order('pending');
        $this->actingAs($this->admin);

        $this->patch("/admin/orders/{$order->id}/status", ['status' => 'nonsense'])->assertSessionHasErrors('status');
        $this->patch("/admin/orders/{$order->id}/status", [])->assertSessionHasErrors('status');
    }

    // ------------------------------------------------------------ cancel

    public function test_admin_can_cancel_pending_confirmed_and_shipped_orders_and_stock_returns(): void
    {
        $this->actingAs($this->admin);
        $expected = 5;

        foreach (['pending', 'confirmed', 'shipped'] as $status) {
            $order = $this->order($status, [], 2);

            $this->post("/admin/orders/{$order->id}/cancel")->assertSessionHas('success');

            $expected += 2;
            $this->assertSame('cancelled', $order->fresh()->status);
            $this->assertSame($expected, $this->product->fresh()->stock);
        }
    }

    public function test_stock_returns_only_once_when_cancel_is_sent_twice(): void
    {
        $order = $this->order('pending', [], 2);
        $this->actingAs($this->admin);

        $this->post("/admin/orders/{$order->id}/cancel")->assertSessionHas('success');
        $this->post("/admin/orders/{$order->id}/cancel")->assertSessionHas('error');

        $this->assertSame(7, $this->product->fresh()->stock); // not 9
    }

    public function test_delivered_order_cannot_be_cancelled(): void
    {
        $order = $this->order('delivered', [], 2);

        $this->actingAs($this->admin)->post("/admin/orders/{$order->id}/cancel")->assertSessionHas('error');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_cancelling_works_after_the_product_was_deleted(): void
    {
        $order = $this->order('pending');
        $this->product->delete();

        $this->actingAs($this->admin)->post("/admin/orders/{$order->id}/cancel")->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_admin_menu_has_the_orders_link(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee(route('admin.orders.index'), false);
    }
}