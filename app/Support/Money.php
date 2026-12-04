<?php

namespace App\Support;

class Money
{
    /** Format a number as BDT, e.g. ৳3,200 */
    public static function bdt(float|int|string $amount): string
    {
        return '৳' . number_format((float) $amount, 0);
    }
}