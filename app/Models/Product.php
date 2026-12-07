<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'compare_price',
        'stock', 'sizes', 'colors', 'is_featured', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'sizes' => 'array',
            'colors' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** URLs use the slug (/products/classic-oxford-shirt) instead of the id. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /** Only products visible in the shop. */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** URL of the main image (falls back to the first image). */
    public function getPrimaryImageUrlAttribute(): ?string
    {
        $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

        return $image ? asset('storage/' . $image->path) : null;
    }

    /** Discount percentage, or null when there is no discount. */
    /** Price the customer really pays, after the admin-controlled discount. */
    public function getFinalPriceAttribute(): float
    {
        return app(\App\Services\PricingService::class)->finalPrice($this);
    }

    /**
     * The crossed-out "was" price. compare_price is display-only: it is used only
     * when it is higher than the normal price, and it never causes a second discount.
     */
    public function getReferencePriceAttribute(): float
    {
        $price = (float) $this->price;
        $compare = (float) $this->compare_price;

        return $compare > $price ? $compare : $price;
    }

    /** True when the customer pays less than the crossed-out price. */
    public function getHasDiscountAttribute(): bool
    {
        return $this->final_price < $this->reference_price;
    }

    /** Percent saved compared to the crossed-out price, or null when nothing is saved. */
    public function getDiscountPercentAttribute(): ?int
    {
        if (!$this->has_discount) {
            return null;
        }

        return (int) round((1 - $this->final_price / $this->reference_price) * 100);
    }
}