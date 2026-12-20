<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Product;
use App\Models\StoreSetting;

/**
 * The single place where prices and shipping are calculated.
 * It knows nothing about sessions or login, so the website and the
 * future Flutter API can both use it.
 *
 * It does NOT cache between calls. Every call reads the database, so a change
 * made by the admin is visible immediately. (The tiny cost is fine for this project.)
 */
class PricingService
{
    /**
     * The one discount that applies to a product, or null.
     * Priority (discounts never stack): product > category > storewide.
     * On the same level, the highest percent wins.
     */
    public function discountFor(Product $product): ?Discount
    {
        $active = Discount::currentlyActive()
            ->where(function ($q) use ($product) {
                $q->where(fn($x) => $x->where('type', Discount::TYPE_PRODUCT)->where('product_id', $product->id))
                    ->orWhere(fn($x) => $x->where('type', Discount::TYPE_CATEGORY)->where('category_id', $product->category_id))
                    ->orWhere('type', Discount::TYPE_STORE);
            })
            ->get();

        foreach ([Discount::TYPE_PRODUCT, Discount::TYPE_CATEGORY, Discount::TYPE_STORE] as $type) {
            $level = $active->where('type', $type);

            if ($level->isNotEmpty()) {
                return $level->sortBy([['percent', 'desc'], ['id', 'desc']])->first();
            }
        }

        return null;
    }

    /** Final unit price in taka. 100% discount gives 0. */
    /** Final unit price in taka. 100% discount gives 0. */
    public function finalPrice(Product $product): float
    {
        return $this->priceAfter($product, $this->discountFor($product));
    }

    /** Same calculation when the applicable discount is already known (saves a query). */
    public function priceAfter(Product $product, ?Discount $discount): float
    {
        $price = (float) $product->price;

        if (!$discount) {
            return $price;
        }

        return (float) round($price * (100 - $discount->percent) / 100);
    }

    /** Biggest active discount, for the "Up to X% OFF" banner (null if none). */
    public function maxDiscountPercent(): ?int
    {
        return Discount::currentlyActive()->max('percent');
    }
    /** The running discount with the highest percent (newest wins a tie). Used by the promo banner. */
    public function topDiscount(): ?Discount
    {
        return Discount::currentlyActive()->orderByDesc('percent')->orderByDesc('id')->first();
    }
    /** Shipping rules, read from the database. */
    public function shippingRules(): array
    {
        return [
            'charge' => (float) StoreSetting::get('shipping_charge'),
            'free_enabled' => StoreSetting::get('free_shipping_enabled') === '1',
            'free_min' => (float) StoreSetting::get('free_shipping_min_amount'),
        ];
    }

    /** Shipping for a DISCOUNTED subtotal. */
    public function shippingFor(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        $rules = $this->shippingRules();

        if ($rules['free_enabled'] && $subtotal >= $rules['free_min']) {
            return 0.0;
        }

        return $rules['charge'];
    }

    /** How much more is needed for free shipping, or null if not applicable. */
    public function amountToFreeShipping(float $subtotal): ?float
    {
        $rules = $this->shippingRules();

        if (!$rules['free_enabled'] || $subtotal <= 0 || $subtotal >= $rules['free_min']) {
            return null;
        }

        return $rules['free_min'] - $subtotal;
    }
}