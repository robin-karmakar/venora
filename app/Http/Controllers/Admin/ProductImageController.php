<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProductImageController extends Controller
{
    public const MAX_PER_PRODUCT = 10;

    public function store(ProductImageRequest $request, Product $product)
    {
        $files = $request->file('images');

        if ($product->images()->count() + count($files) > self::MAX_PER_PRODUCT) {
            return back()->with('error', 'A product can have at most ' . self::MAX_PER_PRODUCT . ' images. Delete some first.');
        }

        $needsPrimary = !$product->images()->where('is_primary', true)->exists();
        $stored = [];

        try {
            foreach ($files as $file) {
                // store() makes a random file name, the uploaded name is never used
                $path = $file->store('products', 'public');
                $stored[] = $path;

                $product->images()->create(['path' => $path, 'is_primary' => $needsPrimary]);
                $needsPrimary = false;
            }
        } catch (Throwable $e) {
            // Do not leave files behind that have no database row
            Storage::disk('public')->delete($stored);
            report($e);

            return back()->with('error', 'The images could not be saved. Please try again.');
        }

        return back()->with('success', count($files) . ' ' . str('image')->plural(count($files)) . ' uploaded.');
    }

    public function primary(Product $product, ProductImage $image)
    {
        $this->belongsToProduct($product, $image);

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('success', 'Main image changed.');
    }

    public function destroy(Product $product, ProductImage $image)
    {
        $this->belongsToProduct($product, $image);

        $path = $image->path;

        DB::transaction(function () use ($product, $image) {
            $wasPrimary = $image->is_primary;

            $image->delete();

            if ($wasPrimary) {
                $product->images()->orderBy('id')->first()?->update(['is_primary' => true]);
            }
        });

        // The file goes only after the database change succeeded
        Storage::disk('public')->delete($path);

        return back()->with('success', 'Image deleted.');
    }

    /** An image id from another product must not work here. */
    private function belongsToProduct(Product $product, ProductImage $image): void
    {
        abort_unless($image->product_id === $product->id, 404);
    }
}