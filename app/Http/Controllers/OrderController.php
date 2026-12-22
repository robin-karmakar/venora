<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $this->ownOrFail($order);

        return view('orders.show', ['order' => $order->load('items')]);
    }

    public function cancel(Order $order, OrderService $orders)
    {
        $this->ownOrFail($order);

        try {
            $orders->cancel($order, auth()->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Your order was cancelled.');
    }

    /** A customer can only reach their own orders. 404 hides that other orders exist. */
    private function ownOrFail(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 404);
    }
}