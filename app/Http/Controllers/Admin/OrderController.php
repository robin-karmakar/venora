<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** The only allowed step from each status. Nothing skips, nothing goes back. */
    public const NEXT = [
        'pending' => 'confirmed',
        'confirmed' => 'shipped',
        'shipped' => 'delivered',
    ];

    public function index(Request $request)
    {
        $query = Order::withCount('items');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn($q) => $q
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"));
        }

        $status = $request->query('status');

        if (in_array($status, Order::STATUSES, true)) {
            $query->where('status', $status);
        }

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(15)->withQueryString(),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'user']),
            'next' => self::NEXT[$order->status] ?? null,
            'canCancel' => in_array($order->status, ['pending', 'confirmed', 'shipped'], true),
        ]);
    }

    public function updateStatus(OrderStatusRequest $request, Order $order)
    {
        $to = $request->validated('status');

        try {
            DB::transaction(function () use ($order, $to) {
                // Lock the row, so a cancel and a status change at the same time cannot both win
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ((self::NEXT[$locked->status] ?? null) !== $to) {
                    throw new OrderException("This order is {$locked->status} and cannot be moved to {$to}.");
                }

                $locked->status = $to;
                $locked->save();
            });
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order status changed to ' . $to . '.');
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        try {
            $orders->cancel($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order cancelled and stock restored.');
    }
}