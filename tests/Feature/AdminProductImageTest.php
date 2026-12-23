<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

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

    private function upload(array $files, ?Product $product = null)
    {
        $product ??= $this->product;

        return $this->post("/admin/products/{$product->slug}/images", ['images' => $files]);
    }

    private function image(string $name = 'photo.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 400, 500);
    }

    private function addImage(Product $product, string $name, bool $primary = false): ProductImage
    {
        Storage::disk('public')->put("products/{$name}", 'x');

        return ProductImage::create(['product_id' => $product->id, 'path' => "products/{$name}", 'is_primary' => $primary]);
    }

    // ---------------------------------------------------- authorization

    public function test_guest_and_customer_cannot_upload_or_change_images(): void
    {
        $image = $this->addImage($this->product, 'a.jpg', true);

        $this->upload([$this->image()])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->upload([$this->image()])->assertForbidden();
        $this->patch("/admin/products/{$this->product->slug}/images/{$image->id}/primary")->assertForbidden();
        $this->delete("/admin/products/{$this->product->slug}/images/{$image->id}")->assertForbidden();

        $this->assertDatabaseCount('product_images', 1);
    }

    // ------------------------------------------------------------ upload

    public function test_admin_can_upload_several_images_and_the_first_becomes_main(): void
    {
        $this->actingAs($this->admin);

        $this->upload([$this->image('a.jpg'), $this->image('b.png')])->assertSessionHas('success');

        $images = $this->product->images()->orderBy('id')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_later_uploads_do_not_take_over_the_main_image(): void
    {
        $this->actingAs($this->admin);
        $this->upload([$this->image('a.jpg')]);
        $this->upload([$this->image('b.jpg')]);

        $this->assertSame(1, $this->product->images()->where('is_primary', true)->count());
        $this->assertSame('products/', substr($this->product->images()->orderBy('id')->first()->path, 0, 9));
    }

    public function test_file_name_is_random_and_not_the_uploaded_name(): void
    {
        $this->actingAs($this->admin);
        $this->upload([$this->image('my secret name.jpg')]);

        $path = $this->product->images()->firstOrFail()->path;

        $this->assertStringNotContainsString('secret', $path);
        $this->assertMatchesRegularExpression('#^products/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$#', $path);
    }

    public function test_svg_and_other_file_types_are_rejected(): void
    {
        $this->actingAs($this->admin);

        $this->upload([UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('images.0');
        $this->upload([UploadedFile::fake()->create('doc.pdf', 5, 'application/pdf')])->assertSessionHasErrors('images.0');
        $this->upload([UploadedFile::fake()->create('script.php', 5, 'application/x-php')])->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_file_larger_than_2mb_is_rejected(): void
    {
        $this->actingAs($this->admin);

        $this->upload([UploadedFile::fake()->image('big.jpg', 400, 500)->size(3000)])->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_upload_without_a_file_is_rejected(): void
    {
        $this->actingAs($this->admin)->post("/admin/products/{$this->product->slug}/images", [])
            ->assertSessionHasErrors('images');
    }

    public function test_a_product_cannot_have_more_than_ten_images(): void
    {
        $this->actingAs($this->admin);

        for ($i = 1; $i <= 9; $i++) {
            $this->addImage($this->product, "p{$i}.jpg", $i === 1);
        }

        $this->upload([$this->image('a.jpg'), $this->image('b.jpg')])->assertSessionHas('error');

        $this->assertDatabaseCount('product_images', 9);
        $this->assertCount(9, Storage::disk('public')->allFiles());

        $this->upload([$this->image('c.jpg')])->assertSessionHas('success');
        $this->assertDatabaseCount('product_images', 10);
    }

    // ------------------------------------------------------- main image

    public function test_admin_can_choose_the_main_image(): void
    {
        $first = $this->addImage($this->product, 'a.jpg', true);
        $second = $this->addImage($this->product, 'b.jpg');

        $this->actingAs($this->admin)
            ->patch("/admin/products/{$this->product->slug}/images/{$second->id}/primary")
            ->assertSessionHas('success');

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, $this->product->images()->where('is_primary', true)->count());
    }

    public function test_the_main_image_is_used_on_the_storefront(): void
    {
        $this->addImage($this->product, 'a.jpg', true);
        $second = $this->addImage($this->product, 'b.jpg');

        $this->actingAs($this->admin)->patch("/admin/products/{$this->product->slug}/images/{$second->id}/primary");

        $this->get(route('products.show', $this->product))
            ->assertOk()
            ->assertSee('id="main-image" src="' . asset('storage/products/b.jpg') . '"', false);
    }

    // ------------------------------------------------------------ delete

    public function test_deleting_an_image_removes_the_row_and_the_file(): void
    {
        $image = $this->addImage($this->product, 'a.jpg', true);

        $this->actingAs($this->admin)
            ->delete("/admin/products/{$this->product->slug}/images/{$image->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('public')->assertMissing('products/a.jpg');
    }

    public function test_deleting_the_main_image_promotes_another_one(): void
    {
        $main = $this->addImage($this->product, 'a.jpg', true);
        $other = $this->addImage($this->product, 'b.jpg');

        $this->actingAs($this->admin)->delete("/admin/products/{$this->product->slug}/images/{$main->id}");

        $this->assertTrue($other->fresh()->is_primary);
        Storage::disk('public')->assertExists('products/b.jpg');
    }

    public function test_deleting_a_non_main_image_keeps_the_main_one(): void
    {
        $main = $this->addImage($this->product, 'a.jpg', true);
        $other = $this->addImage($this->product, 'b.jpg');

        $this->actingAs($this->admin)->delete("/admin/products/{$this->product->slug}/images/{$other->id}");

        $this->assertTrue($main->fresh()->is_primary);
    }

    // --------------------------------------------------- wrong product

    public function test_an_image_of_another_product_cannot_be_changed_through_this_product(): void
    {
        $other = Product::create([
            'category_id' => $this->product->category_id,
            'name' => 'Hat',
            'slug' => 'hat',
            'price' => 500,
            'stock' => 3,
            'is_active' => true,
        ]);
        $foreign = $this->addImage($other, 'hat.jpg', true);

        $this->actingAs($this->admin);

        $this->patch("/admin/products/{$this->product->slug}/images/{$foreign->id}/primary")->assertNotFound();
        $this->delete("/admin/products/{$this->product->slug}/images/{$foreign->id}")->assertNotFound();

        $this->assertDatabaseHas('product_images', ['id' => $foreign->id]);
        Storage::disk('public')->assertExists('products/hat.jpg');
    }

    // --------------------------------------------------------- the page

    public function test_edit_page_shows_the_image_section_and_create_page_does_not(): void
    {
        $this->addImage($this->product, 'a.jpg', true);
        $this->addImage($this->product, 'b.jpg', false);

        $this->actingAs($this->admin);

        $this->get("/admin/products/{$this->product->slug}/edit")
            ->assertOk()
            ->assertSee('Upload Images')
            ->assertSee('Make main', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $this->get('/admin/products/create')
            ->assertOk()
            ->assertDontSee('Upload Images')
            ->assertSee('Save the product first');
    }
}