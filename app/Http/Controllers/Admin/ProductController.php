<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'images']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"));
        }

        if ($category = $request->query('category')) {
            $query->where('category_id', $category);
        }

        match ($request->query('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'low' => $query->where('stock', '<=', 5),
            default => null,
        };

        return view('admin.products.index', [
            'products' => $query->latest()->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', $this->formData(new Product(['is_active' => true])));
    }

    public function store(ProductRequest $request)
    {
        Product::create($request->payload());

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $product->update($request->payload());

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => !$product->is_active]);

        return back()->with('success', $product->is_active ? 'Product is now visible in the shop.' : 'Product is hidden from the shop.');
    }

    public function destroy(Product $product)
    {
        $inOpenOrder = OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn($q) => $q->whereIn('status', ['pending', 'confirmed', 'shipped']))
            ->exists();

        if ($inOpenOrder) {
            return back()->with('error', 'This product is in an order that is not finished yet. Deactivate it instead.');
        }

        // Image rows are removed by the database; the files are removed here.
        $paths = $product->images()->pluck('path')->all();

        $product->delete();

        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ];
    }
}