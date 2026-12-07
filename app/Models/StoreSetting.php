<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    /**
     * Starting values. The seeder copies them into the database, and they are used
     * only as a safety net if a row is missing. The Admin Panel edits the database rows.
     */
    public const DEFAULTS = [
        'shipping_charge' => '60',
        'free_shipping_enabled' => '1',
        'free_shipping_min_amount' => '1999',
    ];

    protected $fillable = ['key', 'value'];

    /** Reads one setting straight from the database (no stale cache). */
    public static function get(string $key): ?string
    {
        return static::where('key', $key)->value('value') ?? (static::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, string|int|float|bool $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) (is_bool($value) ? (int) $value : $value)]
        );
    }
}