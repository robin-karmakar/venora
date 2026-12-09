<?php

namespace App\Services;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Two storage paths, one set of rules:
 *  - Guest (website only): the cart lives in the session.
 *  - Logged-in user (website AND future Flutter API): the cart lives in the `carts` table.
 *    The API calls $cartService->forUser($user).
 *
 * Only product_id, size, color and quantity are stored. Prices are never stored
 * or accepted from the browser: they come from PricingService on every request.
 */
class CartService
{
    private const SESSION_KEY = 'cart';

    private ?User $user = null;
    private bool $userForced = false;

    public function __construct(private PricingService $pricing)
    {
    }

    /** Works on this user's database cart (used by the API, and by the guest-cart merge). */
    public function forUser(?User $user): static
    {
        $copy = clone $this;
        $copy->user = $user;
        $copy->userForced = true;

        return $copy;
    }

    private function currentUser(): ?User
    {
        return $this->userForced ? $this->user : auth()->user();
    }

    /** Same product + size + color always gives the same key, so no duplicate lines. */
    public static function lineKey(int $productId, ?string $size, ?string $color): string
    {
        return substr(md5($productId . '|' . $size . '|' . $color), 0, 12);
    }

    // ------------------------------------------------------------ storage

    /** @return array<string, array{product_id:int, size:?string, color:?string, quantity:int}> */
    private function rawLines(): array
    {
        if ($user = $this->currentUser()) {
            $lines = [];

            foreach (Cart::where('user_id', $user->id)->get() as $row) {
                $lines[self::lineKey($row->product_id, $row->size, $row->color)] = [
                    'product_id' => $row->product_id,
                    'size' => $row->size,
                    'color' => $row->color,
                    'quantity' => $row->quantity,
                ];
            }

            return $lines;
        }

        return session()->get(self::SESSION_KEY, []);
    }

    private function saveLine(string $key, int $productId, ?string $size, ?string $color, int $quantity): void
    {
        if ($user = $this->currentUser()) {
            Cart::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $productId, 'size' => $size, 'color' => $color],
                ['quantity' => $quantity]
            );

            return;
        }

        $cart = session()->get(self::SESSION_KEY, []);
        $cart[$key] = ['product_id' => $productId, 'size' => $size, 'color' => $color, 'quantity' => $quantity];
        session()->put(self::SESSION_KEY, $cart);
    }

    /** Stock is kept per product, so every size/color line of a product shares it. */
    private function quantityOfProduct(array $lines, int $productId): int
    {
        return (int) collect($lines)->where('product_id', $productId)->sum('quantity');
    }

    // ------------------------------------------------------------ rules

    /** Returns a message if the product/size/color can no longer be bought, otherwise null. */
    private function optionIssue(?Product $product, ?string $size, ?string $color): ?string
    {
        if (!$product) {
            return 'This product no longer exists. Please remove it.';
        }

        if (!$product->is_active) {
            return "{$product->name} is no longer available. Please remove it.";
        }

        if ($product->sizes ? !in_array($size, $product->sizes, true) : $size !== null) {
            return "The selected size is no longer available for {$product->name}. Please remove it and choose again.";
        }

        if ($product->colors ? !in_array($color, $product->colors, true) : $color !== null) {
            return "The selected color is no longer available for {$product->name}. Please remove it and choose again.";
        }

        return null;
    }

    private function stockIssue(Product $product, int $wanted): ?string
    {
        if ($product->stock <= 0) {
            return "{$product->name} is out of stock.";
        }

        if ($wanted > $product->stock) {
            return "Only {$product->stock} of {$product->name} available.";
        }

        return null;
    }

    // ------------------------------------------------------------ actions

    public function add(Product $product, ?string $size, ?string $color, int $quantity = 1): void
    {
        if (!$product->is_active) {
            throw new CartException('This product is not available.');
        }

        $size = $size ?: null;
        $color = $color ?: null;

        if ($product->sizes && !$size) {
            throw new CartException('Please choose a size.');
        }

        if ($product->colors && !$color) {
            throw new CartException('Please choose a color.');
        }

        if ($issue = $this->optionIssue($product, $size, $color)) {
            throw new CartException($issue);
        }

        $quantity = max(1, $quantity);
        $lines = $this->rawLines();
        $key = self::lineKey($product->id, $size, $color);
        $total = $this->quantityOfProduct($lines, $product->id) + $quantity;

        if ($issue = $this->stockIssue($product, $total)) {
            throw new CartException($issue);
        }

        $this->saveLine($key, $product->id, $size, $color, ($lines[$key]['quantity'] ?? 0) + $quantity);
    }

    /** Availability, size, color and stock are checked again on every update. */
    public function updateQuantity(string $key, int $quantity): void
    {
        $lines = $this->rawLines();

        if (!isset($lines[$key])) {
            return;
        }

        if ($quantity < 1) {
            $this->remove($key);

            return;
        }

        $line = $lines[$key];
        $product = Product::find($line['product_id']);

        if ($issue = $this->optionIssue($product, $line['size'], $line['color'])) {
            throw new CartException($issue);
        }

        $others = $this->quantityOfProduct($lines, $product->id) - $line['quantity'];

        if ($issue = $this->stockIssue($product, $others + $quantity)) {
            throw new CartException($issue);
        }

        $this->saveLine($key, $product->id, $line['size'], $line['color'], $quantity);
    }

    public function remove(string $key): void
    {
        $lines = $this->rawLines();

        if (!isset($lines[$key])) {
            return;
        }

        $line = $lines[$key];

        if ($user = $this->currentUser()) {
            Cart::where('user_id', $user->id)
                ->where('product_id', $line['product_id'])
                ->where('size', $line['size'])
                ->where('color', $line['color'])
                ->delete();

            return;
        }

        $cart = session()->get(self::SESSION_KEY, []);
        unset($cart[$key]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        if ($user = $this->currentUser()) {
            Cart::where('user_id', $user->id)->delete();

            return;
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * After login/registration: moves the guest (session) cart into the user's database cart.
     * If the stock is not enough, as many items as possible are moved.
     */
    public function mergeGuestCart(User $user): void
    {
        $guestLines = session()->pull(self::SESSION_KEY, []);

        if (!$guestLines) {
            return;
        }

        $userCart = $this->forUser($user);

        foreach ($guestLines as $line) {
            $product = Product::find($line['product_id']);

            if (!$product || !$product->is_active) {
                continue;
            }

            $room = $product->stock - $userCart->quantityOfProduct($userCart->rawLines(), $product->id);
            $quantity = min((int) $line['quantity'], $room);

            if ($quantity < 1) {
                continue;
            }

            try {
                $userCart->add($product, $line['size'], $line['color'], $quantity);
            } catch (CartException) {
                // This line is no longer valid: skip it.
            }
        }
    }

    // ------------------------------------------------------------ reading

    /** Number of items, for the header badge. */
    public function count(): int
    {
        return (int) collect($this->rawLines())->sum('quantity');
    }

    /**
     * Every cart line. Problem lines are NOT removed: they get an 'issue' message.
     */
    public function lines(): Collection
    {
        $raw = $this->rawLines();

        $products = Product::with('images')
            ->whereIn('id', array_column($raw, 'product_id'))
            ->get()
            ->keyBy('id');

        $lines = collect();

        foreach ($raw as $key => $line) {
            $product = $products->get($line['product_id']);

            $issue = $this->optionIssue($product, $line['size'], $line['color']);

            if (!$issue && $product) {
                $issue = $this->stockIssue($product, $this->quantityOfProduct($raw, $product->id));
            }

            $unitPrice = $product ? $this->pricing->finalPrice($product) : 0.0;

            $lines->push([
                'key' => $key,
                'product' => $product,
                'size' => $line['size'],
                'color' => $line['color'],
                'quantity' => $line['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $line['quantity'],
                'issue' => $issue,
            ]);
        }

        return $lines;
    }

    /** Everything the cart page (and later the API) needs. */
    public function summary(): array
    {
        $lines = $this->lines();
        $subtotal = (float) $lines->sum('line_total');
        $shipping = $this->pricing->shippingFor($subtotal);
        $hasIssues = $lines->contains(fn($line) => $line['issue'] !== null);

        return [
            'lines' => $lines,
            'count' => (int) $lines->sum('quantity'),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'amount_to_free_shipping' => $this->pricing->amountToFreeShipping($subtotal),
            'has_issues' => $hasIssues,
            'can_checkout' => $lines->isNotEmpty() && !$hasIssues,
        ];
    }
}