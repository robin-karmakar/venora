<?php

namespace Tests\Feature;

use App\Exceptions\OrderException;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product;
    private User $user;
    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (StoreSetting::DEFAULTS as $key => $value) {
            StoreSetting::put($key, $value);
        }

        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Shirt', 'slug' => 'shirt',
            'price' => 1000, 'stock' => 5,
            'sizes' => ['M', 'L'], 'colors' => ['Black'],
            'is_active' => true,
        ]);
        $this->user = User::factory()->create();
        $this->orders = app(OrderService::class);
    }

    private function details(): array
    {
        return ['customer_name' => 'Rahim', 'phone' => '+8801700000000', 'address' => 'House 1, Road 2, Dhaka'];
    }

    private function cart(): CartService
    {
        return app(CartService::class)->forUser($this->user);
    }

    private function fill(int $quantity = 2, string $size = 'M'): void
    {
        $this->cart()->add($this->product, $size, 'Black', $quantity);
    }

    // ------------------------------------------------------------ placing

    public function test_placing_an_order_creates_the_order_and_items(): void
    {
        $this->fill(2);

        $order = $this->orders->place($this->user, $this->details());

        $this->assertSame('pending', $order->status);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame($this->user->id, $order->user_id);
        $this->assertCount(1, $order->items);
        $this->assertMatchesRegularExpression('/^VN-\d{8}-[A-Z0-9]{5}$/', $order->order_number);
    }

    public function test_stock_goes_down_by_the_ordered_quantity(): void
    {
        $this->fill(2);

        $this->orders->place($this->user, $this->details());

        $this->assertSame(3, $this->product->fresh()->stock);
    }

    public function test_cart_is_emptied_after_the_order(): void
    {
        $this->fill(2);

        $this->orders->place($this->user, $this->details());

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_order_item_snapshot_has_name_price_size_color_quantity(): void
    {
        $this->fill(2, 'L');

        $item = $this->orders->place($this->user, $this->details())->items->first();

        $this->assertSame('Shirt', $item->product_name);
        $this->assertSame(1000.0, (float) $item->price);
        $this->assertSame('L', $item->size);
        $this->assertSame('Black', $item->color);
        $this->assertSame(2, $item->quantity);
        $this->assertSame($this->product->id, $item->product_id);
    }

    public function test_snapshot_survives_later_product_changes(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());

        $this->product->update(['name' => 'Renamed', 'price' => 9999]);

        $item = $order->fresh()->items->first();
        $this->assertSame('Shirt', $item->product_name);
        $this->assertSame(1000.0, (float) $item->price);
    }

    public function test_snapshot_survives_product_deletion(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());

        $this->product->delete();

        $item = $order->fresh()->items->first();
        $this->assertSame('Shirt', $item->product_name);
        $this->assertNull($item->product_id);
    }

    // ------------------------------------------------------------- money

    public function test_totals_use_the_discounted_price_and_server_shipping(): void
    {
        Discount::create(['name' => 'Sale', 'type' => 'store', 'percent' => 10, 'is_active' => true]);
        $this->fill(1); // 900, below free-shipping minimum 1999

        $order = $this->orders->place($this->user, $this->details());

        $this->assertSame(900.0, (float) $order->items->first()->price);
        $this->assertSame(900.0, (float) $order->subtotal);
        $this->assertSame(60.0, (float) $order->shipping_charge);
        $this->assertSame(960.0, (float) $order->total);
    }

    public function test_free_shipping_applies_on_the_discounted_subtotal(): void
    {
        $this->fill(2); // 2000, free

        $order = $this->orders->place($this->user, $this->details());

        $this->assertSame(0.0, (float) $order->shipping_charge);
        $this->assertSame(2000.0, (float) $order->total);
    }

    public function test_shipping_comes_from_store_settings(): void
    {
        StoreSetting::put('shipping_charge', '120');
        $this->fill(1);

        $this->assertSame(120.0, (float) $this->orders->place($this->user, $this->details())->shipping_charge);
    }

    public function test_hundred_percent_discount_gives_a_free_item(): void
    {
        Discount::create(['name' => 'Free', 'type' => 'product', 'product_id' => $this->product->id, 'percent' => 100, 'is_active' => true]);
        $this->fill(1);

        $order = $this->orders->place($this->user, $this->details());

        $this->assertSame(0.0, (float) $order->items->first()->price);
        $this->assertSame(0.0, (float) $order->subtotal);
    }

    public function test_browser_supplied_money_fields_are_ignored(): void
    {
        $this->fill(1);

        $order = $this->orders->place($this->user, $this->details() + [
            'price' => 1, 'subtotal' => 1, 'shipping_charge' => 0, 'total' => 1, 'status' => 'delivered',
        ]);

        $this->assertSame(1000.0, (float) $order->subtotal);
        $this->assertSame(1060.0, (float) $order->total);
        $this->assertSame('pending', $order->status);
    }

    // ------------------------------------------------- stock and validity

    public function test_empty_cart_cannot_be_ordered(): void
    {
        $this->expectException(OrderException::class);

        $this->orders->place($this->user, $this->details());
    }

    public function test_not_enough_stock_blocks_the_order_and_changes_nothing(): void
    {
        $this->fill(3);
        $this->product->update(['stock' => 2]); // stock dropped after the item was added

        try {
            $this->orders->place($this->user, $this->details());
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(2, $this->product->fresh()->stock);
        $this->assertDatabaseCount('carts', 1); // cart kept
    }

    public function test_the_last_item_cannot_be_sold_twice(): void
    {
        $this->product->update(['stock' => 1]);
        $other = User::factory()->create();

        $this->fill(1);
        app(CartService::class)->forUser($other)->add($this->product->fresh(), 'M', 'Black', 1);

        $this->orders->place($this->user, $this->details());

        try {
            $this->orders->place($other, $this->details());
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_stock_is_checked_across_sizes_of_the_same_product(): void
    {
        $this->fill(3, 'M');
        $this->fill(2, 'L'); // total 5 = stock, allowed
        $this->product->update(['stock' => 4]);

        $this->expectException(OrderException::class);
        $this->orders->place($this->user, $this->details());
    }

    public function test_inactive_product_blocks_the_order(): void
    {
        $this->fill(1);
        $this->product->update(['is_active' => false]);

        $this->expectException(OrderException::class);
        $this->orders->place($this->user, $this->details());
    }

    public function test_removed_size_blocks_the_order(): void
    {
        $this->fill(1, 'M');
        $this->product->update(['sizes' => ['L']]);

        $this->expectException(OrderException::class);
        $this->orders->place($this->user, $this->details());
    }

    public function test_removed_color_blocks_the_order(): void
    {
        $this->fill(1);
        $this->product->update(['colors' => ['White']]);

        $this->expectException(OrderException::class);
        $this->orders->place($this->user, $this->details());
    }

    public function test_a_failed_order_rolls_everything_back(): void
    {
        $this->fill(1);
        $second = Product::create([
            'category_id' => $this->category->id, 'name' => 'Belt', 'slug' => 'belt',
            'price' => 500, 'stock' => 1, 'is_active' => true,
        ]);
        $this->cart()->add($second, null, null, 1);
        $second->update(['stock' => 0]); // second line now fails

        try {
            $this->orders->place($this->user, $this->details());
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $this->assertSame(5, $this->product->fresh()->stock); // first product untouched
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_numbers_are_unique(): void
    {
        $this->product->update(['stock' => 10]);
        $numbers = [];

        for ($i = 0; $i < 3; $i++) {
            $this->fill(1);
            $numbers[] = $this->orders->place($this->user, $this->details())->order_number;
        }

        $this->assertCount(3, array_unique($numbers));
    }

    // ------------------------------------------------------------ cancel

    public function test_cancelling_restores_the_stock(): void
    {
        $this->fill(2);
        $order = $this->orders->place($this->user, $this->details());
        $this->assertSame(3, $this->product->fresh()->stock);

        $this->orders->cancel($order, $this->user);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_stock_is_restored_only_once(): void
    {
        $this->fill(2);
        $order = $this->orders->place($this->user, $this->details());

        $this->orders->cancel($order, $this->user);

        try {
            $this->orders->cancel($order, $this->user);
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $this->assertSame(5, $this->product->fresh()->stock); // not 7
    }

    public function test_cancelling_with_a_stale_order_object_still_restores_only_once(): void
    {
        $this->fill(2);
        $order = $this->orders->place($this->user, $this->details());
        $stale = Order::find($order->id); // loaded while still pending

        $this->orders->cancel($order, $this->user);

        $this->expectException(OrderException::class);
        $this->orders->cancel($stale, $this->user);
    }

    public function test_customer_cannot_cancel_someone_elses_order(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());

        $this->expectException(OrderException::class);
        $this->orders->cancel($order, User::factory()->create());
    }

    public function test_customer_cannot_cancel_a_shipped_order_but_admin_can(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());
        $order->update(['status' => 'shipped']);

        try {
            $this->orders->cancel($order, $this->user);
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->orders->cancel($order->fresh(), $admin);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_delivered_order_cannot_be_cancelled(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());
        $order->update(['status' => 'delivered']);

        $this->expectException(OrderException::class);
        $this->orders->cancel($order, User::factory()->create(['role' => 'admin']));
    }

    public function test_cancelling_after_a_product_was_deleted_does_not_fail(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());
        $this->product->delete();

        $this->orders->cancel($order, $this->user);

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_status_list_matches_the_agreed_statuses(): void
    {
        $this->assertSame(['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'], Order::STATUSES);
    }
    public function test_a_second_checkout_of_the_same_cart_finds_it_empty_and_creates_no_duplicate(): void
    {
        $this->fill(2);

        $this->orders->place($this->user, $this->details());

        try {
            $this->orders->place($this->user, $this->details()); // same cart, already consumed
            $this->fail('Expected OrderException');
        } catch (OrderException) {
        }

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(3, $this->product->fresh()->stock); // decremented once, not twice
    }

    public function test_cart_is_read_fresh_inside_the_transaction(): void
    {
        $this->fill(1);
        $stale = $this->cart()->summary(); // read before the change below

        $this->cart()->add($this->product, 'M', 'Black', 2); // cart now has 3

        $order = $this->orders->place($this->user, $this->details());

        $this->assertSame(1, $stale['count']);
        $this->assertSame(3, (int) $order->items->sum('quantity'));
    }

    public function test_cancel_requires_a_user(): void
    {
        $method = new \ReflectionMethod(OrderService::class, 'cancel');
        $param = $method->getParameters()[1];

        $this->assertSame('by', $param->getName());
        $this->assertFalse($param->allowsNull());
        $this->assertFalse($param->isOptional());
    }

    public function test_cancel_without_a_user_is_a_type_error(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());

        $this->expectException(\ArgumentCountError::class);
        $this->orders->cancel($order);
    }

    public function test_cancel_by_null_is_a_type_error(): void
    {
        $this->fill(1);
        $order = $this->orders->place($this->user, $this->details());

        $this->expectException(\TypeError::class);
        $this->orders->cancel($order, null);
    }

    public function test_admin_can_cancel_any_pending_order_and_stock_returns_once(): void
    {
        $this->fill(2);
        $order = $this->orders->place($this->user, $this->details());
        $admin = User::factory()->create(['role' => 'admin']);

        $this->orders->cancel($order, $admin);

        $this->assertSame(5, $this->product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
    }
    
}