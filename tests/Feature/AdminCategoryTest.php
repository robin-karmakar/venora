<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/categories')->assertRedirect(route('login'));
    }

    public function test_customer_gets_403_everywhere(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/categories/create')->assertForbidden();
        $this->post('/admin/categories', ['name' => 'Hats'])->assertForbidden();

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_admin_sees_the_list_with_product_counts(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        Product::create(['category_id' => $category->id, 'name' => 'Shirt', 'slug' => 'shirt', 'price' => 100, 'stock' => 1]);

        $this->actingAs($this->admin)->get('/admin/categories')->assertOk()->assertSee('Men');
    }

    public function test_admin_can_create_a_category_and_slug_is_made_from_the_name(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Winter Wear'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Winter Wear', 'slug' => 'winter-wear']);
    }

    public function test_typed_slug_is_cleaned(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Bags', 'slug' => 'My Bags!!']);

        $this->assertDatabaseHas('categories', ['slug' => 'my-bags']);
    }

    public function test_name_with_no_usable_letters_needs_a_typed_slug(): void
    {
        // Only symbols: nothing can be turned into a slug
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => '!!!'])
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('categories', 0);

        $this->actingAs($this->admin)->post('/admin/categories', ['name' => '!!!', 'slug' => 'special'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'special']);
    }

    public function test_bengali_name_still_gets_a_slug(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'পোশাক'])
            ->assertSessionHasNoErrors();

        $category = Category::firstOrFail();

        $this->assertSame('পোশাক', $category->name);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $category->slug);
    }

    public function test_duplicate_name_and_slug_are_rejected(): void
    {
        Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->actingAs($this->admin);

        $this->post('/admin/categories', ['name' => 'Men'])->assertSessionHasErrors('name');
        $this->post('/admin/categories', ['name' => 'Gents', 'slug' => 'men'])->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_admin_can_edit_and_keep_its_own_name_and_slug(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);

        $this->actingAs($this->admin)
            ->put("/admin/categories/{$category->id}", ['name' => 'Men', 'slug' => 'men', 'description' => 'New text'])
            ->assertSessionHasNoErrors();

        $this->assertSame('New text', $category->fresh()->description);
    }

    public function test_admin_can_rename_a_category(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);

        $this->actingAs($this->admin)->put("/admin/categories/{$category->id}", ['name' => 'Gents', 'slug' => 'gents']);

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Gents', 'slug' => 'gents']);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::create(['name' => 'Hats', 'slug' => 'hats']);

        $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}")->assertSessionHas('success');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Shirt', 'slug' => 'shirt', 'price' => 100, 'stock' => 1]);
        Discount::create(['name' => 'Men sale', 'type' => 'category', 'category_id' => $category->id, 'percent' => 10, 'is_active' => true]);

        $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}")->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseCount('discounts', 1); // the category discount is untouched
    }

    public function test_deleting_an_empty_category_removes_only_its_own_discounts(): void
    {
        $hats = Category::create(['name' => 'Hats', 'slug' => 'hats']);
        $bags = Category::create(['name' => 'Bags', 'slug' => 'bags']);
        Discount::create(['name' => 'Hat sale', 'type' => 'category', 'category_id' => $hats->id, 'percent' => 10, 'is_active' => true]);
        Discount::create(['name' => 'Bag sale', 'type' => 'category', 'category_id' => $bags->id, 'percent' => 20, 'is_active' => true]);
        Discount::create(['name' => 'Store sale', 'type' => 'store', 'percent' => 5, 'is_active' => true]);

        $this->actingAs($this->admin)->delete("/admin/categories/{$hats->id}")->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $hats->id]);
        $this->assertDatabaseMissing('discounts', ['name' => 'Hat sale']);
        $this->assertDatabaseHas('discounts', ['name' => 'Bag sale']);
        $this->assertDatabaseHas('discounts', ['name' => 'Store sale']);
    }

    public function test_admin_menu_has_the_categories_link(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee(route('admin.categories.index'), false);
    }
    public function test_edit_form_warns_about_the_slug_and_image(): void
    {
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);

        $this->actingAs($this->admin)->get("/admin/categories/{$category->id}/edit")
            ->assertOk()
            ->assertSee('Slug change:')
            ->assertSee('public/images/men.png')
            ->assertSee('homepage image name changes too');
    }

    public function test_new_category_form_has_no_slug_warning(): void
    {
        $this->actingAs($this->admin)->get('/admin/categories/create')
            ->assertOk()
            ->assertDontSee('Slug change:');
    }

}