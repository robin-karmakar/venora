<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountRequest;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;

class DiscountController extends Controller
{
    public function index()
    {
        $discounts = Discount::with(['category', 'product'])->latest()->paginate(15);

        return view('admin.discounts.index', compact('discounts'));
    }

    public function create()
    {
        return view('admin.discounts.form', $this->formData(new Discount(['type' => Discount::TYPE_STORE])));
    }

    public function store(DiscountRequest $request)
    {
        Discount::create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.discounts.index')->with('success', 'Discount created.');
    }

    public function edit(Discount $discount)
    {
        return view('admin.discounts.form', $this->formData($discount));
    }

    public function update(DiscountRequest $request, Discount $discount)
    {
        $discount->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.discounts.index')->with('success', 'Discount updated.');
    }

    public function destroy(Discount $discount)
    {
        $discount->delete();

        return redirect()->route('admin.discounts.index')->with('success', 'Discount deleted.');
    }

    public function toggle(Discount $discount)
    {
        $discount->update(['is_active' => !$discount->is_active]);

        return back()->with('success', $discount->is_active ? 'Discount activated.' : 'Discount deactivated.');
    }

    private function formData(Discount $discount): array
    {
        return [
            'discount' => $discount,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ];
    }
}