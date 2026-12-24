<?php

namespace Tests\Feature;

use App\Exceptions\CartException;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndAuthTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Shirt',
            'slug' => 'shirt',
            'price' => 1000,
            'stock' => 5,
            'sizes' => ['M', 'L'],
            'colors' => ['Black'],
            'is_active' => true,
        ]);
    }

    private function cartFor(User $user): CartService
    {
        return app(CartService::class)->forUser($user);
    }

    private function addAsGuest(array $override = [])
    {
        return $this->post(route('cart.store'), $override + [
            'product_id' => $this->product->id,
            'size' => 'M',
            'color' => 'Black',
            'quantity' => 2,
        ]);
    }

    // ---------------------------------------------------------- guest cart

    public function test_guest_can_add_to_cart_and_see_it(): void
    {
        $this->addAsGuest()->assertSessionHas('success');

        $this->assertNotEmpty(session('cart'));
        $this->get(route('cart.index'))->assertOk()->assertSee('Shirt');
    }

    public function test_guest_cart_rejects_a_size_the_product_does_not_have(): void
    {
        $this->addAsGuest(['size' => 'XXL'])->assertSessionHas('error');

        $this->assertEmpty(session('cart', []));
    }

    public function test_guest_cart_requires_a_size_when_the_product_has_sizes(): void
    {
        $this->addAsGuest(['size' => ''])->assertSessionHas('error');
    }

    public function test_guest_cart_rejects_more_than_the_stock(): void
    {
        $this->addAsGuest(['quantity' => 6])->assertSessionHas('error');

        $this->assertEmpty(session('cart', []));
    }

    public function test_inactive_product_cannot_be_added(): void
    {
        $this->product->update(['is_active' => false]);

        $this->addAsGuest()->assertSessionHas('error');
    }

    // ----------------------------------------------------- database cart

    public function test_adding_the_same_product_size_and_color_does_not_duplicate_the_line(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user);

        $cart->add($this->product, 'M', 'Black', 1);
        $cart->add($this->product, 'M', 'Black', 2);

        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'quantity' => 3]);
    }

    public function test_different_sizes_make_different_lines(): void
    {
        $cart = $this->cartFor(User::factory()->create());

        $cart->add($this->product, 'M', 'Black', 1);
        $cart->add($this->product, 'L', 'Black', 1);

        $this->assertDatabaseCount('carts', 2);
    }

    public function test_stock_is_shared_by_all_lines_of_a_product(): void
    {
        $cart = $this->cartFor(User::factory()->create());

        $cart->add($this->product, 'M', 'Black', 3);

        $this->expectException(CartException::class);
        $cart->add($this->product, 'L', 'Black', 3); // 6 > stock 5
    }

    public function test_update_quantity_changes_the_line(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $cart->add($this->product, 'M', 'Black', 1);

        $key = CartService::lineKey($this->product->id, 'M', 'Black');
        $cart->updateQuantity($key, 4);

        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'quantity' => 4]);
    }

    public function test_update_quantity_cannot_exceed_the_stock(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 1);

        $this->expectException(CartException::class);
        $cart->updateQuantity(CartService::lineKey($this->product->id, 'M', 'Black'), 6);
    }

    public function test_update_to_zero_and_remove_delete_the_line(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 1);
        $cart->add($this->product, 'L', 'Black', 1);

        $cart->updateQuantity(CartService::lineKey($this->product->id, 'M', 'Black'), 0);
        $cart->remove(CartService::lineKey($this->product->id, 'L', 'Black'));

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_inactive_product_is_marked_unavailable_not_deleted(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $cart->add($this->product, 'M', 'Black', 1);

        $this->product->update(['is_active' => false]);

        $summary = $cart->summary();

        $this->assertDatabaseCount('carts', 1);
        $this->assertNotNull($summary['lines']->first()['issue']);
        $this->assertFalse($summary['can_checkout']);
    }

    public function test_removed_size_is_marked_unavailable_and_blocks_checkout(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 1);

        $this->product->update(['sizes' => ['L']]);

        $summary = $cart->summary();

        $this->assertStringContainsString('size', $summary['lines']->first()['issue']);
        $this->assertFalse($summary['can_checkout']);
    }

    public function test_out_of_stock_line_blocks_checkout(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 2);

        $this->product->update(['stock' => 0]);

        $this->assertFalse($cart->summary()['can_checkout']);
    }

    public function test_update_is_revalidated_when_the_color_was_removed(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 1);

        $this->product->update(['colors' => ['White']]);

        $this->expectException(CartException::class);
        $cart->updateQuantity(CartService::lineKey($this->product->id, 'M', 'Black'), 2);
    }

    public function test_cart_count_for_the_header(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 2);
        $cart->add($this->product, 'L', 'Black', 1);

        $this->assertSame(3, $cart->count());
    }

    // ------------------------------------------------------------ totals

    public function test_totals_use_the_discounted_price_and_shipping_from_settings(): void
    {
        $cart = $this->cartFor(User::factory()->create());
        $cart->add($this->product, 'M', 'Black', 2); // 2 x 1000 = 2000, free shipping (min 1999)

        $this->assertSame(2000.0, $cart->summary()['subtotal']);
        $this->assertSame(0.0, $cart->summary()['shipping']);

        // 10% storewide discount: 1800 is below the free-shipping minimum, so shipping is charged
        Discount::create(['name' => 'Sale', 'type' => 'store', 'percent' => 10, 'is_active' => true]);

        $summary = $cart->summary();
        $this->assertSame(1800.0, $summary['subtotal']);
        $this->assertSame(60.0, $summary['shipping']);
        $this->assertSame(1860.0, $summary['total']);
    }

    // ------------------------------------------------- merge and auth

    public function test_guest_cart_is_merged_into_the_database_cart_on_login(): void
    {
        $this->addAsGuest(['quantity' => 2]);
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('carts', [
            'user_id' => $user->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);
        $this->assertNull(session('cart'));
    }

    public function test_guest_cart_is_merged_on_registration(): void
    {
        $this->addAsGuest(['quantity' => 1]);

        $this->post('/register', [
            'name' => 'Rahim',
            'email' => 'rahim@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'rahim@example.com')->firstOrFail();
        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'quantity' => 1]);
    }

    public function test_merge_adds_to_an_existing_line_without_exceeding_stock(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $this->cartFor($user)->add($this->product, 'M', 'Black', 4);

        $this->addAsGuest(['quantity' => 3]); // 4 + 3 > stock 5

        $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'quantity' => 5]);
    }

    public function test_registration_cannot_create_an_admin(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $this->assertSame('customer', User::where('email', 'sneaky@example.com')->value('role'));
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
    }
    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'password123', 'role' => 'admin']);

        $this->assertSame('customer', $user->fresh()->role);
    }    
}