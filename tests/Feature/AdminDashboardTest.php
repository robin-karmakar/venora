<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;
    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
    }

    private function order(string $status, float $total, array $override = []): Order
    {
        $this->counter++;

        return Order::create($override + [
            'order_number' => 'VN-20261224-D' . str_pad((string) $this->counter, 4, '0', STR_PAD_LEFT),
            'customer_name' => 'Rahim',
            'phone' => '+8801700000000',
            'address' => 'House 5, Road 3, Chattogram',
            'payment_method' => 'cod',
            'status' => $status,
            'subtotal' => $total,
            'shipping_charge' => 0,
            'total' => $total,
        ]);
    }

    private function product(string $slug, int $stock, bool $active = true): Product
    {
        return Product::create([
            'category_id' => $this->category->id,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'price' => 100,
            'stock' => $stock,
            'is_active' => $active,
        ]);
    }

    private function stats(): array
    {
        return $this->actingAs($this->admin)->get('/admin')->assertOk()->viewData('stats');
    }

    public function test_guest_and_customer_cannot_open_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_empty_store_shows_zeros_and_empty_messages(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(0, $stats['products']);
        $this->assertSame(0, $stats['orders']);
        $this->assertSame(0.0, $stats['revenue']);

        $response->assertSee('No orders yet.')->assertSee('All active products are well stocked.');
    }

    public function test_counts_products_orders_and_customers(): void
    {
        $this->product('a', 10);
        $this->product('b', 10, false); // inactive products are still counted
        User::factory()->count(2)->create(); // customers
        $this->order('pending', 100);
        $this->order('delivered', 100);
        $this->order('cancelled', 100);

        $stats = $this->stats();

        $this->assertSame(2, $stats['products']);
        $this->assertSame(3, $stats['orders']);
        $this->assertSame(2, $stats['customers']); // the admin is not a customer
    }

    public function test_revenue_ignores_cancelled_orders_and_delivered_is_separate(): void
    {
        $this->order('pending', 1000);
        $this->order('shipped', 500);
        $this->order('delivered', 2000);
        $this->order('cancelled', 5000);

        $stats = $this->stats();

        $this->assertSame(3500.0, $stats['revenue']);
        $this->assertSame(2000.0, $stats['delivered_revenue']);
    }

    public function test_pending_count_and_link_are_shown(): void
    {
        $this->order('pending', 100);
        $this->order('pending', 100);
        $this->order('confirmed', 100);

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $this->assertSame(2, $response->viewData('stats')['pending']);
        $response->assertSee('waiting to be confirmed')->assertSee('status=pending', false);
    }

    public function test_pending_notice_is_hidden_when_nothing_is_pending(): void
    {
        $this->order('delivered', 100);

        $this->actingAs($this->admin)->get('/admin')->assertDontSee('waiting to be confirmed');
    }

    public function test_recent_orders_show_the_latest_five_only(): void
    {
        $orders = [];

        for ($i = 1; $i <= 6; $i++) {
            $order = $this->order('pending', 100 * $i);

            Order::whereKey($order->id)->update([
                'created_at' => now()->subMinutes(10 - $i),
            ]);

            $orders[] = $order;
        }

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $this->assertCount(5, $response->viewData('recentOrders'));

        $response->assertSee($orders[5]->order_number)
            ->assertDontSee($orders[0]->order_number);
    }

    public function test_low_stock_lists_only_active_products_at_or_below_five(): void
    {
        $this->product('low-one', 2);
        $this->product('edge', 5);
        $this->product('fine', 6);
        $this->product('hidden-low', 1, false);
        $this->product('empty', 0);

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $names = $response->viewData('lowStock')->pluck('slug')->all();
        $this->assertSame(['empty', 'low-one', 'edge'], $names); // fewest first
        $this->assertSame(3, $response->viewData('lowStockCount'));
        $response->assertSee('Out of stock')->assertSee('2 left')->assertDontSee('Hidden-low')->assertDontSee('Fine');
    }

    public function test_low_stock_shows_five_at_most_but_counts_all(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->product("low-{$i}", $i % 6);
        }

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $this->assertCount(5, $response->viewData('lowStock'));
        $this->assertSame(7, $response->viewData('lowStockCount'));
        $response->assertSee('status=low', false);
    }

    public function test_money_uses_the_store_currency_format(): void
    {
        $this->order('delivered', 2500);

        $this->actingAs($this->admin)->get('/admin')->assertSee('৳2,500');
    }

    public function test_discount_and_shipping_shortcuts_still_work(): void
    {
        Discount::create(['name' => 'Sale', 'type' => 'store', 'percent' => 10, 'is_active' => true]);

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $this->assertSame(1, $response->viewData('runningDiscounts'));
        $response->assertSee('1 running now')->assertSee('standard');
    }
}