<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates and cancels orders. Everything that changes stock happens inside ONE
 * database transaction with the rows locked (lockForUpdate).
 *
 * Prices, discounts and shipping are always calculated here on the server
 * (PricingService). Nothing price-related is accepted from the browser.
 *
 * Note: lockForUpdate() is a real row lock on MySQL/PostgreSQL. SQLite ignores it,
 * so automated tests on SQLite check the logic, not true concurrency.
 */
class OrderService
{
    public function __construct(private PricingService $pricing)
    {
    }

    /**
     * Places an order from the user's database cart.
     *
     * @param array{customer_name:string, phone:string, address:string} $details
     * @throws OrderException
     */
    public function place(User $user, array $details): Order
    {
        return DB::transaction(function () use ($user, $details) {
            // 1. Lock THIS user's cart rows first. A second checkout of the same cart waits here;
            //    when it gets the lock the first one has already emptied the cart, so it finds nothing.
            $cartRows = Cart::where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get();

            if ($cartRows->isEmpty()) {
                throw new OrderException('Your cart is empty.');
            }

            // 2. Lock every product row in a fixed order (by id), so two checkouts cannot deadlock.
            $productIds = $cartRows->pluck('product_id')->unique()->sort()->values();
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            // 3. Validate every line against the locked, current data.
            $wantedPerProduct = [];

            foreach ($cartRows as $row) {
                $product = $products->get($row->product_id);

                if (!$product || !$product->is_active) {
                    throw new OrderException('Some items in your cart are no longer available. Please review your cart.');
                }

                if ($product->sizes ? !in_array($row->size, $product->sizes, true) : $row->size !== null) {
                    throw new OrderException("The selected size for {$product->name} is no longer available.");
                }

                if ($product->colors ? !in_array($row->color, $product->colors, true) : $row->color !== null) {
                    throw new OrderException("The selected color for {$product->name} is no longer available.");
                }

                $wantedPerProduct[$product->id] = ($wantedPerProduct[$product->id] ?? 0) + (int) $row->quantity;
            }

            foreach ($wantedPerProduct as $productId => $wanted) {
                $product = $products->get($productId);

                if ($product->stock <= 0) {
                    throw new OrderException("{$product->name} is out of stock.");
                }

                if ($wanted > $product->stock) {
                    throw new OrderException("Only {$product->stock} of {$product->name} available.");
                }
            }

            // 4. Server-side money. The discounted unit price comes from PricingService.
            $subtotal = 0.0;
            $orderItems = [];

            foreach ($cartRows as $row) {
                $product = $products->get($row->product_id);
                $unitPrice = $this->pricing->finalPrice($product);
                $subtotal += $unitPrice * (int) $row->quantity;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name, // snapshot
                    'price' => $unitPrice,            // snapshot: discounted unit price
                    'size' => $row->size,
                    'color' => $row->color,
                    'quantity' => (int) $row->quantity,
                ];
            }

            $shipping = $this->pricing->shippingFor($subtotal);

            // 5. Create the order. Only fields we decide are set; nothing comes from the browser except contact details.
            $order = new Order();
            $order->order_number = $this->uniqueOrderNumber();
            $order->user_id = $user->id;
            $order->customer_name = $details['customer_name'];
            $order->phone = $details['phone'];
            $order->address = $details['address'];
            $order->payment_method = 'cod'; // only Cash on Delivery for now
            $order->status = 'pending';
            $order->subtotal = $subtotal;
            $order->shipping_charge = $shipping;
            $order->total = $subtotal + $shipping;
            $order->save();

            $order->items()->createMany($orderItems);

            // 6. Stock goes down in the same transaction.
            foreach ($wantedPerProduct as $productId => $wanted) {
                $products->get($productId)->decrement('stock', $wanted);
            }

            // 7. Empty the cart in the same transaction (by the locked row ids).
            Cart::whereIn('id', $cartRows->pluck('id'))->delete();

            return $order->load('items');
        });
    }

    /**
     * Cancels an order and puts the stock back, exactly once.
     * A user is REQUIRED: customers may cancel only their own order before it is shipped;
     * admins may cancel until it is shipped too. There is no "no user" shortcut.
     *
     * @throws OrderException
     */
    public function cancel(Order $order, User $by): Order
    {
        return DB::transaction(function () use ($order, $by) {
            // Lock the order row: two cancel requests at once cannot both restore stock.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (!$by->isAdmin() && $locked->user_id !== $by->id) {
                throw new OrderException('You cannot cancel this order.');
            }

            if ($locked->status === 'cancelled') {
                throw new OrderException('This order is already cancelled.');
            }

            // Customers: before shipping only. Admins: until it is delivered.
            $allowed = $by->isAdmin() ? ['pending', 'confirmed', 'shipped'] : ['pending', 'confirmed'];

            if (!in_array($locked->status, $allowed, true)) {
                throw new OrderException('This order can no longer be cancelled.');
            }

            // Put the stock back (products locked in id order, like place() does).
            $quantities = $locked->items()->whereNotNull('product_id')->get()
                ->groupBy('product_id')
                ->map(fn($rows) => (int) $rows->sum('quantity'))
                ->sortKeys();

            $products = Product::whereIn('id', $quantities->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)?->increment('stock', $quantity);
            }

            $locked->status = 'cancelled';
            $locked->save();

            return $locked;
        });
    }

    /** VN-20261222-AB12C, checked against the database so it is always unique. */
    private function uniqueOrderNumber(): string
    {
        do {
            $number = Order::generateOrderNumber();
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}