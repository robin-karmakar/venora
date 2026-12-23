<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
    }

    private function valid(array $override = []): array
    {
        return $override + [
            'category_id' => $this->category->id,
            'name' => 'Linen Shirt',
            'description' => 'A nice shirt.',
            'price' => 1500,
            'stock' => 10,
            'sizes' => 'S, M, L',
            'colors' => 'Black, White',
            'is_active' => 1,
        ];
    }

    private function product(array $override = []): Product
    {
        return Product::create($override + [
            'category_id' => $this->category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'is_active' => true,
        ]);
    }

    private function orderWith(Product $product, string $status): Order
    {
        $order = Order::create([
            'order_number' => 'VN-TEST-' . strtoupper(substr(md5($status . $product->id), 0, 5)),
            'customer_name' => 'A',
            'phone' => '+8801700000000',
            'address' => 'Somewhere 12345',
            'status' => $status,
            'subtotal' => 1000,
            'shipping_charge' => 0,
            'total' => 1000,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 1000,
            'quantity' => 1,
        ]);

        return $order;
    }

    // ---------------------------------------------------- authorization

    public function test_guest_is_sent_to_login_and_customer_gets_403(): void
    {
        $this->get('/admin/products')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get('/admin/products')->assertForbidden();
        $this->post('/admin/products', $this->valid())->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    // ------------------------------------------------------------ create

    public function test_admin_can_create_a_product(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['is_featured' => 1, 'compare_price' => 2000]))
            ->assertRedirect(route('admin.products.index'));

        $product = Product::firstOrFail();
        $this->assertSame('linen-shirt', $product->slug);
        $this->assertSame(['S', 'M', 'L'], $product->sizes);
        $this->assertSame(['Black', 'White'], $product->colors);
        $this->assertTrue($product->is_featured);
        $this->assertTrue($product->is_active);
        $this->assertSame(10, $product->stock);
        $this->assertSame(2000.0, (float) $product->compare_price);
    }

    public function test_empty_sizes_and_colors_are_saved_as_null(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['sizes' => '', 'colors' => ' , ']));

        $product = Product::firstOrFail();
        $this->assertNull($product->sizes);
        $this->assertNull($product->colors);
    }

    public function test_duplicate_sizes_and_extra_spaces_are_cleaned(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['sizes' => ' M ,M, L ,, XL ']));

        $this->assertSame(['M', 'L', 'XL'], Product::firstOrFail()->sizes);
    }

    public function test_unchecked_boxes_are_saved_as_false(): void
    {
        $data = $this->valid();
        unset($data['is_active']);

        $this->actingAs($this->admin)->post('/admin/products', $data);

        $product = Product::firstOrFail();
        $this->assertFalse($product->is_active);
        $this->assertFalse($product->is_featured);
    }

    public function test_typed_slug_is_cleaned_and_must_be_unique(): void
    {
        $this->product(['slug' => 'taken']);
        $this->actingAs($this->admin);

        $this->post('/admin/products', $this->valid(['slug' => 'My Shirt!']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['slug' => 'my-shirt']);

        $this->post('/admin/products', $this->valid(['name' => 'Other', 'slug' => 'taken']))->assertSessionHasErrors('slug');
    }

    // -------------------------------------------------------- validation

    public function test_required_fields_are_checked(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', [])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'stock']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_price_and_stock_must_be_valid_numbers(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/products', $this->valid(['price' => -1]))->assertSessionHasErrors('price');
        $this->post('/admin/products', $this->valid(['price' => 'abc']))->assertSessionHasErrors('price');
        $this->post('/admin/products', $this->valid(['stock' => -3]))->assertSessionHasErrors('stock');
        $this->post('/admin/products', $this->valid(['stock' => 1.5]))->assertSessionHasErrors('stock');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_zero_price_and_zero_stock_are_allowed(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['price' => 0, 'stock' => 0]))
            ->assertSessionHasNoErrors();
    }

    public function test_compare_price_must_be_higher_than_price(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['compare_price' => 1000]))
            ->assertSessionHasErrors('compare_price');
        $this->post('/admin/products', $this->valid(['compare_price' => 500]))->assertSessionHasErrors('compare_price');
    }

    public function test_category_must_exist(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->valid(['category_id' => 999]))
            ->assertSessionHasErrors('category_id');
    }

    // -------------------------------------------------------------- edit

    public function test_admin_can_edit_and_keep_its_own_slug(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin)->put("/admin/products/{$product->slug}", $this->valid([
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1200,
            'stock' => 7,
        ]))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame(1200.0, (float) $product->price);
        $this->assertSame(7, $product->stock);
    }

    public function test_edit_form_shows_sizes_and_colors_as_text(): void
    {
        $product = $this->product(['sizes' => ['S', 'M'], 'colors' => ['Black']]);

        $this->actingAs($this->admin)->get("/admin/products/{$product->slug}/edit")
            ->assertOk()
            ->assertSee('value="S, M"', false)
            ->assertSee('value="Black"', false);
    }

    public function test_inactive_product_can_be_edited(): void
    {
        $product = $this->product(['is_active' => false]);

        $this->actingAs($this->admin)->get("/admin/products/{$product->slug}/edit")->assertOk();
    }

    public function test_form_keeps_typed_sizes_after_a_validation_error(): void
    {
        $this->actingAs($this->admin)->from('/admin/products/create')
            ->post('/admin/products', $this->valid(['price' => -1, 'sizes' => 'S, M']));

        $this->get('/admin/products/create')->assertSee('value="S, M"', false);
    }

    // ------------------------------------------------------------ toggle

    public function test_toggle_hides_the_product_from_the_shop_and_shows_it_again(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin)->patch("/admin/products/{$product->slug}/toggle");
        $this->assertFalse($product->fresh()->is_active);
        $this->get(route('products.show', $product))->assertNotFound();

        $this->patch("/admin/products/{$product->slug}/toggle");
        $this->assertTrue($product->fresh()->is_active);
        $this->get(route('products.show', $product))->assertOk();
    }

    // ------------------------------------------------------------ delete

    public function test_product_with_an_open_order_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin);

        foreach (['pending', 'confirmed', 'shipped'] as $status) {
            $product = $this->product(['slug' => "p-{$status}", 'name' => "P {$status}"]);
            $this->orderWith($product, $status);

            $this->delete("/admin/products/{$product->slug}")->assertSessionHas('error');
            $this->assertDatabaseHas('products', ['id' => $product->id]);
        }
    }

    public function test_product_in_finished_orders_can_be_deleted_and_the_snapshot_stays(): void
    {
        $product = $this->product();
        $order = $this->orderWith($product, 'delivered');

        $this->actingAs($this->admin)->delete("/admin/products/{$product->slug}")->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $item = $order->fresh()->items->first();
        $this->assertSame('Shirt', $item->product_name);
        $this->assertNull($item->product_id);
    }

    public function test_deleting_a_product_removes_its_image_files(): void
    {
        Storage::fake('public');
        $product = $this->product();
        Storage::disk('public')->put('products/shirt-1.png', 'x');
        ProductImage::create(['product_id' => $product->id, 'path' => 'products/shirt-1.png', 'is_primary' => true]);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->slug}");

        Storage::disk('public')->assertMissing('products/shirt-1.png');
        $this->assertDatabaseCount('product_images', 0);
    }

    // ------------------------------------------------------------- list

    public function test_list_search_and_filters(): void
    {
        $this->product(['name' => 'Blue Shirt', 'slug' => 'blue-shirt']);
        $this->product(['name' => 'Red Hat', 'slug' => 'red-hat', 'is_active' => false, 'stock' => 2]);
        $this->actingAs($this->admin);

        $this->get('/admin/products?q=Blue')->assertSee('Blue Shirt')->assertDontSee('Red Hat');
        $this->get('/admin/products?status=inactive')->assertSee('Red Hat')->assertDontSee('Blue Shirt');
        $this->get('/admin/products?status=low')->assertSee('Red Hat');
        $this->get('/admin/products?category=' . $this->category->id)->assertSee('Blue Shirt');
    }

    public function test_admin_menu_has_the_products_link(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee(route('admin.products.index'), false);
    }
}