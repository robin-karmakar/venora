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
    public function getDiscountPercentAttribute(): ?int
    {
        $price = (float) $this->price;
        $compare = (float) $this->compare_price;

        if ($compare <= 0 || $compare <= $price) {
            return null;
        }

        return (int) round((1 - $price / $compare) * 100);
    }
}