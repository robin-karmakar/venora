<?php

namespace App\Http\Controllers;

use App\Exceptions\CartException;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cart)
    {
        return view('cart.index', ['cart' => $cart->summary()]);
    }

    public function store(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'size' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        try {
            $cart->add($product, $data['size'] ?? null, $data['color'] ?? null, (int) $data['quantity']);
        } catch (CartException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$product->name} was added to your cart.");
    }

    public function update(Request $request, CartService $cart, string $key)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);

        try {
            $cart->updateQuantity($key, (int) $data['quantity']);
        } catch (CartException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }

    public function destroy(CartService $cart, string $key)
    {
        $cart->remove($key);

        return back();
    }
}