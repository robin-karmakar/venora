<?php

namespace App\Support;

class Money
{
    /**
     * Currency symbol from the request-scoped store settings (default ৳).
     * Nothing is stored in a static property, so long-lived workers
     * (Octane, queues) never keep an old symbol.
     */
    public static function symbol(): string
    {
        $settings = app('store.settings');

        return ($settings['currency_symbol'] ?? '') !== '' ? $settings['currency_symbol'] : '৳';
    }

    /** Formats an amount with the store's currency symbol, e.g. ৳3,200 */
    public static function format(float|int|string $amount): string
    {
        return self::symbol() . number_format((float) $amount, 0);
    }

    /** Old name, kept so existing code and views keep working. */
    public static function bdt(float|int|string $amount): string
    {
        return self::format($amount);
    }
}