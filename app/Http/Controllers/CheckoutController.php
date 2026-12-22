<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;

class CheckoutController extends Controller
{
    public function create(CartService $cart)
    {
        $summary = $cart->summary();

        if ($summary['lines']->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        if (!$summary['can_checkout']) {
            return redirect()->route('cart.index')->with('error', 'Some items need your attention before you can check out.');
        }

        return view('checkout.index', ['cart' => $summary, 'user' => auth()->user()]);
    }

    public function store(CheckoutRequest $request, OrderService $orders)
    {
        try {
            $order = $orders->place($request->user(), $request->details());
        } catch (OrderException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.confirmation', $order);
    }

    public function confirmation(Order $order)
    {
        // A customer can only see their own order (404 hides that other orders exist)
        abort_unless($order->user_id === auth()->id(), 404);

        return view('checkout.confirmation', ['order' => $order->load('items')]);
    }
}