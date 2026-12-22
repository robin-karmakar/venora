<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    /**
     * Starting values. The seeder copies them into the database only when a key is
     * missing, and they are the safety net if a row is missing.
     * The Admin Panel edits the database rows.
     */
    public const DEFAULTS = [
        // Shipping
        'shipping_charge' => '60',
        'free_shipping_enabled' => '1',
        'free_shipping_min_amount' => '1999',

        // Brand
        'store_name' => 'VÉNORA',
        'store_tagline' => 'Modern, elegant fashion crafted for everyday confidence.',

        // Contact
        'store_phone' => '',
        'store_email' => 'hello@venora.test',
        'store_address' => 'Chattogram, Bangladesh',

        // Social (empty = icon hidden)
        'social_facebook' => '',
        'social_instagram' => '',
        'social_youtube' => '',
        'social_whatsapp' => '',

        // Policy and money
        'return_days' => '7',
        'currency_symbol' => '৳',
    ];

    protected $fillable = ['key', 'value'];

    /** Reads one setting straight from the database. */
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

    /**
     * Every known setting as a plain array: defaults first, saved values on top.
     * One query. Unknown keys in the table are ignored. The website views and the
     * future Flutter API can both use it.
     *
     * @return array<string, string>
     */
    public static function allSettings(): array
    {
        $saved = static::pluck('value', 'key')->map(fn ($v) => (string) $v)->all();

        return array_replace(static::DEFAULTS, array_intersect_key($saved, static::DEFAULTS));
    }
}