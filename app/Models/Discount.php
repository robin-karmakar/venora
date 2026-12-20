<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Discount extends Model
{
    public const TYPE_STORE = 'store';
    public const TYPE_CATEGORY = 'category';
    public const TYPE_PRODUCT = 'product';
    public const TYPES = [self::TYPE_STORE, self::TYPE_CATEGORY, self::TYPE_PRODUCT];

    /** 100 means "free". The admin may set it on purpose, but never above 100. */
    public const MIN_PERCENT = 1;
    public const MAX_PERCENT = 100;

    protected $fillable = [
        'name',
        'type',
        'category_id',
        'product_id',
        'percent',
        'starts_at',
        'ends_at',
        'is_active',
        'show_name_on_cards',
    ];

    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'show_name_on_cards' => 'boolean',
        ];
    }

    /** Safety net: invalid discounts can never be saved, whoever calls save(). */
    protected static function booted(): void
    {
        static::saving(function (Discount $discount) {
            if (! in_array($discount->type, self::TYPES, true)) {
                throw new InvalidArgumentException('Invalid discount type.');
            }

            if ($discount->percent < self::MIN_PERCENT || $discount->percent > self::MAX_PERCENT) {
                throw new InvalidArgumentException(
                    'Discount percent must be between ' . self::MIN_PERCENT . ' and ' . self::MAX_PERCENT . '.'
                );
            }

            if ($discount->type === self::TYPE_CATEGORY && ! $discount->category_id) {
                throw new InvalidArgumentException('A category discount needs a category.');
            }

            if ($discount->type === self::TYPE_PRODUCT && ! $discount->product_id) {
                throw new InvalidArgumentException('A product discount needs a product.');
            }

            if ($discount->starts_at && $discount->ends_at && $discount->ends_at->lt($discount->starts_at)) {
                throw new InvalidArgumentException('The end date must be after the start date.');
            }

            // Keep only the target that matches the type
            if ($discount->type !== self::TYPE_CATEGORY) {
                $discount->category_id = null;
            }
            if ($discount->type !== self::TYPE_PRODUCT) {
                $discount->product_id = null;
            }
        });
    }

    /** Active and inside its start/end dates (empty dates mean no limit). */
    public function scopeCurrentlyActive($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    /** running | scheduled | expired | inactive, shown as a badge in the admin list. */
    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'expired';
        }

        return 'running';
    }    
}